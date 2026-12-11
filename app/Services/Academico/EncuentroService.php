<?php

namespace App\Services\Academico;

use App\Models\Encuentro;
use App\Models\Grupo;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EncuentroService
{
    public function __construct(
        private readonly ConfiguracionAcademicaService $configuracion,
        private readonly AgendaService $agenda
    ) {}


    /*
    |--------------------------------------------------------------------------
    | CONSULTAR ENCUENTROS
    |--------------------------------------------------------------------------
    */

    public function obtener(
        int $encuentroId
    ): Encuentro {

        return Encuentro::query()
            ->with([
                'grupo',
                'disponibilidad',
            ])
            ->findOrFail($encuentroId);
    }


    public function obtenerPorUuid(
        string $uuid
    ): Encuentro {

        return Encuentro::query()
            ->with([
                'grupo',
                'disponibilidad',
            ])
            ->where('uuid', $uuid)
            ->firstOrFail();
    }


    public function obtenerEntreFechas(
        CarbonInterface $inicio,
        CarbonInterface $fin,
        bool $soloProgramados = false
    ): Collection {

        return $this->agenda->obtenerEncuentros(
            $inicio,
            $fin,
            $soloProgramados
        );
    }


    public function obtenerProximos(
        int $limite = 20
    ): Collection {

        $limite = max(1, min($limite, 100));

        return Encuentro::query()
            ->with([
                'grupo',
                'disponibilidad',
            ])
            ->where('estado', 'programado')
            ->where('inicio_at', '>=', now('UTC'))
            ->orderBy('inicio_at')
            ->orderBy('id')
            ->limit($limite)
            ->get();
    }


    public function obtenerPorGrupo(
        int $grupoId,
        bool $soloProgramados = false
    ): Collection {

        Grupo::query()->findOrFail($grupoId);

        $query = Encuentro::query()
            ->where('grupo_id', $grupoId);

        if ($soloProgramados) {

            $query->where('estado', 'programado');
        }

        return $query
            ->orderBy('inicio_at')
            ->orderBy('id')
            ->get();
    }


    /*
    |--------------------------------------------------------------------------
    | CREAR ENCUENTRO INDIVIDUAL
    |--------------------------------------------------------------------------
    */

    public function crearIndividual(
        array $datos
    ): Encuentro {

        return DB::transaction(function () use ($datos) {

            $this->agenda->bloquearAgenda();

            $datos = $this->validarDatos(
                $datos,
                'individual'
            );

            $inicio = $this->normalizarFecha(
                $datos['inicio_at']
            );

            $this->validarFechaFutura($inicio);

            $duracion = $this->configuracion
                ->duracionIndividual();

            $descanso = $this->configuracion
                ->descansoMinutos();

            $fin = $inicio->addMinutes($duracion);

            /*
             * Verificar que el horario corresponda
             * a una disponibilidad individual.
             */

            $disponibilidad = $this->agenda
                ->validarDisponibilidadSemanal(
                    $inicio,
                    $fin,
                    'individual'
                );

            /*
             * Verificar encuentros existentes,
             * compromisos grupales y bloqueos.
             */

            $this->agenda->validarHorarioDisponible(
                $inicio,
                $fin,
                $descanso
            );

            $encuentro = Encuentro::create([

                'grupo_id' => null,

                'disponibilidad_id' =>
                $disponibilidad->id,

                'modalidad' => 'individual',

                'titulo' => $datos['titulo'],

                'descripcion' =>
                $datos['descripcion'],

                'inicio_at' => $inicio,

                'fin_at' => $fin,

                'duracion_minutos' => $duracion,

                'descanso_minutos' => $descanso,

                'estado' => 'programado',

                'origen' => $datos['origen'],

                'enlace_reunion' =>
                $datos['enlace_reunion'],

                'encuentro_anterior_id' => null,

                'cancelado_at' => null,

                'cancelado_por' => null,

                'motivo_cancelacion' => null,

                'realizado_at' => null,

                'observaciones' =>
                $datos['observaciones'],

            ]);

            return $encuentro->refresh();
        }, 3);
    }


    /*
    |--------------------------------------------------------------------------
    | CREAR ENCUENTRO GRUPAL
    |--------------------------------------------------------------------------
    */

    public function crearGrupal(
        int $grupoId,
        string $fecha,
        array $datos = []
    ): Encuentro {

        return DB::transaction(function () use (
            $grupoId,
            $fecha,
            $datos
        ) {

            $this->agenda->bloquearAgenda();

            $grupo = Grupo::query()
                ->lockForUpdate()
                ->findOrFail($grupoId);

            /*
             * Solo los grupos activos pueden
             * generar encuentros.
             */

            if (!$grupo->estaActivo()) {

                throw ValidationException::withMessages([
                    'grupo' =>
                    'Solo pueden generarse encuentros '
                        . 'para grupos activos.',
                ]);
            }

            $fechaLocal = $this->interpretarFechaGrupo(
                $fecha,
                $grupo
            );

            /*
             * La fecha debe corresponder al día
             * semanal establecido para el grupo.
             */

            if (
                $fechaLocal->dayOfWeekIso
                !== (int) $grupo->dia_semana
            ) {

                throw ValidationException::withMessages([
                    'fecha' =>
                    'La fecha no corresponde al día '
                        . 'semanal del grupo.',
                ]);
            }

            /*
             * No generar encuentros anteriores
             * al inicio de actividades del grupo.
             */

            if (
                $grupo->fecha_inicio !== null

                && $fechaLocal->toDateString()
                < $grupo->fecha_inicio->toDateString()
            ) {

                throw ValidationException::withMessages([
                    'fecha' =>
                    'La fecha es anterior al inicio '
                        . 'de actividades del grupo.',
                ]);
            }

            $inicio = $fechaLocal->utc();

            $fin = $this->interpretarFechaGrupo(
                $fecha,
                $grupo,
                true
            )->utc();

            $this->validarIntervalo($inicio, $fin);

            /*
             * Evitar duplicados si el encuentro
             * ya fue generado anteriormente.
             */

            $existente = Encuentro::query()
                ->where('grupo_id', $grupo->id)
                ->ordinarios()
                ->where('inicio_at', $inicio)
                ->where('fin_at', $fin)
                ->where('estado', 'programado')
                ->lockForUpdate()
                ->first();

            if ($existente !== null) {

                return $existente;
            }

            $this->validarFechaFutura($inicio);

            /*
             * Una fecha cancelada, realizada o
             * reprogramada no debe regenerarse
             * automáticamente.
             */

            $encuentroHistorico = Encuentro::query()
                ->where('grupo_id', $grupo->id)
                ->ordinarios()
                ->where('inicio_at', $inicio)
                ->lockForUpdate()
                ->first();

            if ($encuentroHistorico !== null) {

                throw ValidationException::withMessages([
                    'encuentro' =>
                    'Ya existe un encuentro registrado '
                        . 'para el grupo en esta fecha.',
                ]);
            }

            $datos = $this->validarDatos(
                array_merge([
                    'titulo' => $grupo->nombre,
                    'descripcion' => $grupo->descripcion,
                    'origen' => 'automatico',
                    'enlace_reunion' =>
                    $grupo->enlace_reunion,
                    'observaciones' => null,
                ], $datos),
                'grupal'
            );

            /*
             * La duración se obtiene del horario
             * original del grupo y no de la
             * configuración académica actual.
             */

            $duracion = (int) $inicio->diffInMinutes(
                $fin
            );

            $descanso = $this->configuracion
                ->descansoMinutos();

            /*
             * Excluir únicamente el compromiso
             * semanal del propio grupo.
             *
             * Los encuentros concretos y bloqueos
             * continúan siendo considerados.
             */

            $this->agenda->validarHorarioDisponible(
                $inicio,
                $fin,
                $descanso,
                null,
                $grupo->id
            );

            $encuentro = Encuentro::create([

                'grupo_id' => $grupo->id,

                'disponibilidad_id' =>
                $grupo->disponibilidad_id,

                'modalidad' => 'grupal',

                'titulo' => $datos['titulo'],

                'descripcion' =>
                $datos['descripcion'],

                'inicio_at' => $inicio,

                'fin_at' => $fin,

                'duracion_minutos' => $duracion,

                'descanso_minutos' => $descanso,

                'estado' => 'programado',

                'origen' => $datos['origen'],

                'enlace_reunion' =>
                $datos['enlace_reunion'],

                'encuentro_anterior_id' => null,

                'cancelado_at' => null,

                'cancelado_por' => null,

                'motivo_cancelacion' => null,

                'realizado_at' => null,

                'observaciones' =>
                $datos['observaciones'],

            ]);

            return $encuentro->refresh();
        }, 3);
    }


    /*
    |--------------------------------------------------------------------------
    | ACTUALIZAR INFORMACIÓN DEL ENCUENTRO
    |--------------------------------------------------------------------------
    */

    public function actualizarInformacion(
        int $encuentroId,
        array $datos
    ): Encuentro {

        return DB::transaction(function () use (
            $encuentroId,
            $datos
        ) {

            $this->agenda->bloquearAgenda();

            $encuentro = Encuentro::query()
                ->lockForUpdate()
                ->findOrFail($encuentroId);

            if ($encuentro->estado !== 'programado') {

                throw ValidationException::withMessages([
                    'encuentro' =>
                    'Solo pueden modificarse encuentros '
                        . 'programados.',
                ]);
            }

            $camposPermitidos = [
                'titulo',
                'descripcion',
                'enlace_reunion',
                'observaciones',
            ];

            $camposNoPermitidos = array_diff(
                array_keys($datos),
                $camposPermitidos
            );

            if (!empty($camposNoPermitidos)) {

                throw ValidationException::withMessages([
                    'encuentro' =>
                    'Se intentaron modificar campos '
                        . 'no permitidos.',
                ]);
            }

            $datos = array_merge(
                $encuentro->only($camposPermitidos),
                $datos
            );

            $datos = Validator::make($datos, [

                'titulo' => [
                    'required',
                    'string',
                    'max:150',
                ],

                'descripcion' => [
                    'nullable',
                    'string',
                    'max:10000',
                ],

                'enlace_reunion' => [
                    'nullable',
                    'url:http,https',
                    'max:2048',
                ],

                'observaciones' => [
                    'nullable',
                    'string',
                    'max:10000',
                ],

            ])->validate();

            $encuentro->fill($datos);

            if ($encuentro->isDirty()) {

                $encuentro->save();
            }

            return $encuentro->refresh();
        }, 3);
    }


    /*
    |--------------------------------------------------------------------------
    | RESUMEN DEL ENCUENTRO
    |--------------------------------------------------------------------------
    */

    public function resumen(
        int $encuentroId
    ): array {

        $encuentro = $this->obtener(
            $encuentroId
        );

        $zonaHoraria = $encuentro->grupo
            ?->zona_horaria
            ?? $this->configuracion->zonaHoraria();

        $inicioLocal = CarbonImmutable::instance(
            $encuentro->inicio_at
        )->setTimezone($zonaHoraria);

        $finLocal = CarbonImmutable::instance(
            $encuentro->fin_at
        )->setTimezone($zonaHoraria);

        $ahora = CarbonImmutable::now('UTC');

        return [

            'id' => $encuentro->id,

            'uuid' => $encuentro->uuid,

            'grupo_id' => $encuentro->grupo_id,

            'grupo' => $encuentro->grupo?->nombre,

            'modalidad' => $encuentro->modalidad,

            'titulo' => $encuentro->titulo,

            'descripcion' => $encuentro->descripcion,

            'estado' => $encuentro->estado,

            'origen' => $encuentro->origen,

            'inicio_at' => $encuentro->inicio_at,

            'fin_at' => $encuentro->fin_at,

            'fecha_local' =>
            $inicioLocal->toDateString(),

            'hora_inicio_local' =>
            $inicioLocal->format('H:i'),

            'hora_fin_local' =>
            $finLocal->format('H:i'),

            'zona_horaria' => $zonaHoraria,

            'duracion_minutos' =>
            $encuentro->duracion_minutos,

            'descanso_minutos' =>
            $encuentro->descanso_minutos,

            'enlace_reunion' =>
            $encuentro->enlace_reunion,

            'es_futuro' =>
            $encuentro->inicio_at->greaterThan(
                $ahora
            ),

            'esta_en_curso' =>
            $encuentro->estado === 'programado'

                && $encuentro->inicio_at
                ->lessThanOrEqualTo($ahora)

                && $encuentro->fin_at
                ->greaterThan($ahora),

            'horario_finalizado' =>
            $encuentro->fin_at
                ->lessThanOrEqualTo($ahora),

            'observaciones' =>
            $encuentro->observaciones,

        ];
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDAR DATOS GENERALES
    |--------------------------------------------------------------------------
    */

    private function validarDatos(
        array $datos,
        string $modalidad
    ): array {

        $datos = array_merge([

            'descripcion' => null,

            'origen' => 'administracion',

            'enlace_reunion' => null,

            'observaciones' => null,

        ], $datos);

        $origenesPermitidos = $modalidad === 'individual'

            ? [
                'administracion',
                'reserva_estudiante',
            ]

            : [
                'administracion',
                'automatico',
            ];

        $reglas = [

            'titulo' => [
                'required',
                'string',
                'max:150',
            ],

            'descripcion' => [
                'nullable',
                'string',
                'max:10000',
            ],

            'origen' => [
                'required',
                Rule::in($origenesPermitidos),
            ],

            'enlace_reunion' => [
                'nullable',
                'url:http,https',
                'max:2048',
            ],

            'observaciones' => [
                'nullable',
                'string',
                'max:10000',
            ],

        ];

        if ($modalidad === 'individual') {

            $reglas['inicio_at'] = [
                'required',
            ];
        }

        return Validator::make(
            $datos,
            $reglas
        )->validate();
    }


    /*
    |--------------------------------------------------------------------------
    | NORMALIZAR FECHAS
    |--------------------------------------------------------------------------
    */

    private function normalizarFecha(
        mixed $fecha
    ): CarbonImmutable {

        if ($fecha instanceof CarbonInterface) {

            return CarbonImmutable::instance($fecha)
                ->utc()
                ->setMicrosecond(0);
        }

        if (is_string($fecha)) {

            return $this->agenda
                ->interpretarFechaLocal($fecha);
        }

        throw ValidationException::withMessages([
            'inicio_at' =>
            'La fecha de inicio indicada no es válida.',
        ]);
    }


    private function interpretarFechaGrupo(
        string $fecha,
        Grupo $grupo,
        bool $usarHoraFin = false
    ): CarbonImmutable {

        Validator::make(
            ['fecha' => $fecha],
            [
                'fecha' => [
                    'required',
                    'date_format:Y-m-d',
                ],
            ]
        )->validate();

        $hora = $usarHoraFin

            ? $grupo->hora_fin

            : $grupo->hora_inicio;

        $fechaCompleta = $fecha . ' ' . $hora;

        try {

            $resultado = CarbonImmutable::createFromFormat(
                '!Y-m-d H:i:s',
                $fechaCompleta,
                $grupo->zona_horaria
            );

            if (
                !$resultado

                || $resultado->format('Y-m-d H:i:s')
                !== $fechaCompleta
            ) {

                throw new \InvalidArgumentException();
            }
        } catch (\Exception $exception) {

            throw ValidationException::withMessages([
                'fecha' =>
                'No se pudo interpretar la fecha '
                    . 'del encuentro grupal.',
            ]);
        }

        return $resultado;
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDACIONES TEMPORALES
    |--------------------------------------------------------------------------
    */

    private function validarFechaFutura(
        CarbonInterface $inicio
    ): void {

        if (
            $inicio->lessThanOrEqualTo(
                CarbonImmutable::now('UTC')
            )
        ) {

            throw ValidationException::withMessages([
                'inicio_at' =>
                'El encuentro debe programarse '
                    . 'para una fecha y hora futura.',
            ]);
        }
    }


    private function validarIntervalo(
        CarbonInterface $inicio,
        CarbonInterface $fin
    ): void {

        if ($fin->lessThanOrEqualTo($inicio)) {

            throw ValidationException::withMessages([
                'horario' =>
                'La finalización debe ser posterior '
                    . 'al inicio del encuentro.',
            ]);
        }
    }

    /*
|--------------------------------------------------------------------------
| CREAR ENCUENTRO GRUPAL RECUPERATORIO
|--------------------------------------------------------------------------
*/

    public function crearRecuperatorio(
        int $encuentroOriginalId,
        CarbonInterface|string $inicioAt,
        array $datos = []
    ): Encuentro {

        $datos = Validator::make(
            $datos,
            [
                'titulo' => [
                    'sometimes',
                    'required',
                    'string',
                    'max:150',
                ],

                'descripcion' => [
                    'nullable',
                    'string',
                    'max:10000',
                ],

                'enlace_reunion' => [
                    'nullable',
                    'string',
                    'url',
                    'max:2000',
                ],

                'observaciones' => [
                    'nullable',
                    'string',
                    'max:5000',
                ],
            ]
        )->validate();


        return DB::transaction(function () use (
            $encuentroOriginalId,
            $inicioAt,
            $datos
        ) {

            /*
        |--------------------------------------------------------------------------
        | BLOQUEAR AGENDA
        |--------------------------------------------------------------------------
        */

            $this->agenda->bloquearAgenda();


            /*
        |--------------------------------------------------------------------------
        | OBTENER ENCUENTRO ORIGINAL
        |--------------------------------------------------------------------------
        */

            $original = Encuentro::query()
                ->lockForUpdate()
                ->findOrFail($encuentroOriginalId);

            if (
                $original->modalidad !== 'grupal'
                || $original->grupo_id === null
            ) {

                throw ValidationException::withMessages([
                    'encuentro' =>
                    'Solamente pueden recuperarse encuentros grupales.',
                ]);
            }

            if (
                !$original->requiereRecuperacion()
                || !$original->tieneFinalizacionRegistrada()
            ) {

                throw ValidationException::withMessages([
                    'encuentro' =>
                    'El encuentro seleccionado no reúne las condiciones para generar un recuperatorio.',
                ]);
            }


            /*
        |--------------------------------------------------------------------------
        | NORMALIZAR FECHA Y HORA
        |--------------------------------------------------------------------------
        */

            $inicio = $inicioAt instanceof CarbonInterface
                ? CarbonImmutable::instance($inicioAt)->utc()
                : CarbonImmutable::instance(
                    $this->agenda->interpretarFechaLocal(
                        $inicioAt
                    )
                )->utc();

            $inicio = $inicio->setMicrosecond(0);


            /*
        |--------------------------------------------------------------------------
        | CONTROL DE IDEMPOTENCIA
        |--------------------------------------------------------------------------
        */

            $existente = Encuentro::query()
                ->where(
                    'encuentro_recuperado_id',
                    $original->id
                )
                ->lockForUpdate()
                ->first();

            if ($existente !== null) {

                if (
                    $existente->inicio_at->equalTo($inicio)
                    && $existente->estado === 'programado'
                ) {

                    return $existente;
                }

                throw ValidationException::withMessages([
                    'encuentro' =>
                    'El encuentro original ya posee un recuperatorio asociado.',
                ]);
            }


            /*
        |--------------------------------------------------------------------------
        | VALIDAR FECHA FUTURA
        |--------------------------------------------------------------------------
        */

            $ahora = CarbonImmutable::now('UTC')
                ->setMicrosecond(0);

            if ($inicio->lte($ahora)) {

                throw ValidationException::withMessages([
                    'inicio_at' =>
                    'El recuperatorio debe programarse en una fecha y horario futuros.',
                ]);
            }


            /*
        |--------------------------------------------------------------------------
        | CONSERVAR DURACIÓN Y DESCANSO ORIGINALES
        |--------------------------------------------------------------------------
        */

            $duracion = (int) $original->duracion_minutos;

            $descanso = (int) $original->descanso_minutos;

            if ($duracion <= 0 || $descanso < 0) {

                throw ValidationException::withMessages([
                    'encuentro' =>
                    'El encuentro original posee una duración o descanso inválidos.',
                ]);
            }

            $fin = $inicio->addMinutes($duracion);


            /*
        |--------------------------------------------------------------------------
        | VALIDAR CONFLICTOS Y BLOQUEOS DE AGENDA
        |--------------------------------------------------------------------------
        |
        | No se exige disponibilidad semanal.
        |
        | Tampoco se excluye el grupo original de la
        | validación, porque el recuperatorio no debe
        | superponerse con su horario semanal habitual.
        |
        */

            $this->agenda->validarHorarioDisponible(
                $inicio,
                $fin,
                $descanso
            );


            /*
        |--------------------------------------------------------------------------
        | PREPARAR INFORMACIÓN DEL RECUPERATORIO
        |--------------------------------------------------------------------------
        */

            $titulo = $datos['titulo']
                ?? mb_substr(
                    'Recuperatorio - ' . $original->titulo,
                    0,
                    150
                );

            $descripcion = array_key_exists(
                'descripcion',
                $datos
            )
                ? $datos['descripcion']
                : $original->descripcion;


            /*
        |--------------------------------------------------------------------------
        | CREAR ENCUENTRO RECUPERATORIO
        |--------------------------------------------------------------------------
        */

            return Encuentro::create([
                'grupo_id' =>
                $original->grupo_id,

                'disponibilidad_id' =>
                null,

                'modalidad' =>
                'grupal',

                'titulo' =>
                $titulo,

                'descripcion' =>
                $descripcion,

                'inicio_at' =>
                $inicio,

                'fin_at' =>
                $fin,

                'duracion_minutos' =>
                $duracion,

                'descanso_minutos' =>
                $descanso,

                'estado' =>
                'programado',

                'origen' =>
                'administracion',

                'enlace_reunion' =>
                $datos['enlace_reunion'] ?? null,

                'encuentro_anterior_id' =>
                null,

                'encuentro_recuperado_id' =>
                $original->id,

                'cancelado_at' =>
                null,

                'cancelado_por' =>
                null,

                'motivo_cancelacion' =>
                null,

                'realizado_at' =>
                null,

                'motivo_finalizacion' =>
                null,

                'finalizado_at' =>
                null,

                'finalizado_por' =>
                null,

                'observaciones' =>
                $datos['observaciones'] ?? null,
            ]);
        }, 3);
    }
}
