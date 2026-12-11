<?php

namespace App\Services\Academico;

use App\Models\Encuentro;
use App\Models\EncuentroEstudiante;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FinalizacionGrupalService
{
    /*
    |--------------------------------------------------------------------------
    | RESULTADOS DE FINALIZACIÓN
    |--------------------------------------------------------------------------
    */

    public const RESULTADO_REALIZADO =
        'realizado';

    public const RESULTADO_AUSENCIA_TOTAL =
        'ausencia_total_estudiantes';

    public const RESULTADO_AUSENCIA_PROFESORA =
        'ausencia_profesora';


    public function __construct(
        private readonly ConfiguracionAcademicaService $configuracion,
        private readonly AgendaService $agenda,
    ) {
    }


    /*
    |--------------------------------------------------------------------------
    | RESULTADOS PERMITIDOS
    |--------------------------------------------------------------------------
    */

    public function resultadosPermitidos(): array
    {
        return [
            self::RESULTADO_REALIZADO,
            self::RESULTADO_AUSENCIA_TOTAL,
            self::RESULTADO_AUSENCIA_PROFESORA,
        ];
    }


    public function asistenciasPermitidas(): array
    {
        return [
            'presente',
            'ausente',
            'justificado',
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | ENCUENTROS PENDIENTES DE FINALIZACIÓN
    |--------------------------------------------------------------------------
    */

    public function obtenerPendientes(
        int $usuarioId
    ): Collection {

        $this->obtenerAdministrador($usuarioId);

        return Encuentro::query()
            ->where('modalidad', 'grupal')
            ->whereNotNull('grupo_id')
            ->pendientesDeFinalizacion()
            ->with('grupo')
            ->orderBy('fin_at')
            ->orderBy('id')
            ->get();
    }


    /*
    |--------------------------------------------------------------------------
    | ENCUENTROS PENDIENTES DE RECUPERACIÓN
    |--------------------------------------------------------------------------
    */

    public function obtenerPendientesDeRecuperacion(
        int $usuarioId
    ): Collection {

        $this->obtenerAdministrador($usuarioId);

        return Encuentro::query()
            ->where('modalidad', 'grupal')
            ->whereNotNull('grupo_id')
            ->where('estado', 'no_realizado')
            ->where(
                'motivo_finalizacion',
                self::RESULTADO_AUSENCIA_PROFESORA
            )
            ->whereDoesntHave('encuentroRecuperatorio')
            ->with('grupo')
            ->orderBy('inicio_at')
            ->orderBy('id')
            ->get();
    }


    /*
    |--------------------------------------------------------------------------
    | CONSULTAR CONDICIONES DE FINALIZACIÓN
    |--------------------------------------------------------------------------
    */

    public function consultarCondiciones(
        int $encuentroId,
        int $usuarioId
    ): array {

        $this->obtenerAdministrador($usuarioId);

        $encuentro = Encuentro::query()
            ->with('grupo')
            ->findOrFail($encuentroId);

        $this->validarEncuentroGrupal($encuentro);

        if ($encuentro->estado !== 'programado') {

            throw ValidationException::withMessages([
                'encuentro' =>
                    'El encuentro no se encuentra programado.',
            ]);
        }

        $participaciones = EncuentroEstudiante::query()
            ->where('encuentro_id', $encuentro->id)
            ->with('estudiante.user')
            ->orderBy('id')
            ->get();

        $confirmadas = $participaciones
            ->where('estado', 'confirmado')
            ->values();

        $ahora = CarbonImmutable::now('UTC')
            ->setMicrosecond(0);

        $horarioFinalizado = $encuentro->fin_at
            ->lte($ahora);

        $asistenciasPendientes = $confirmadas
            ->every(
                fn ($participacion) =>
                    $participacion->asistencia === 'pendiente'
                    && $participacion->asistencia_registrada_at === null
                    && $participacion->asistencia_registrada_por === null
            );

        return [
            'encuentro_id' => $encuentro->id,

            'encuentro_uuid' => $encuentro->uuid,

            'grupo_id' => $encuentro->grupo_id,

            'grupo_nombre' => $encuentro->grupo?->nombre,

            'encuentro_estado' => $encuentro->estado,

            'es_recuperatorio' =>
                $encuentro->esRecuperatorio(),

            'inicio_at' => $encuentro->inicio_at,

            'fin_at' => $encuentro->fin_at,

            'horario_finalizado' =>
                $horarioFinalizado,

            'puede_finalizar' =>
                $horarioFinalizado
                && $asistenciasPendientes,

            'total_participaciones' =>
                $participaciones->count(),

            'participantes_confirmados' =>
                $confirmadas->count(),

            'participantes_excluidos' =>
                $participaciones->count()
                - $confirmadas->count(),

            'resultados_permitidos' =>
                $this->resultadosPermitidos(),

            'asistencias_permitidas' =>
                $this->asistenciasPermitidas(),

            'participantes' =>
                $confirmadas->map(
                    fn ($participacion) => [
                        'participacion_id' =>
                            $participacion->id,

                        'estudiante_id' =>
                            $participacion->estudiante_id,

                        'nombre' =>
                            $participacion->estudiante
                                ?->user?->name,

                        'estado' =>
                            $participacion->estado,

                        'asistencia' =>
                            $participacion->asistencia,
                    ]
                )->all(),

            'zona_horaria' =>
                $this->configuracion->zonaHoraria(),
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | FINALIZAR ENCUENTRO GRUPAL
    |--------------------------------------------------------------------------
    */

    public function finalizar(
        int $encuentroId,
        int $usuarioId,
        string $resultado,
        array $asistencias = [],
        ?string $motivo = null
    ): array {

        $motivo = trim($motivo ?? '');

        $datos = $this->validarDatos(
            $resultado,
            $asistencias,
            $motivo
        );

        return DB::transaction(function () use (
            $encuentroId,
            $usuarioId,
            $resultado,
            $datos,
            $motivo
        ) {

            /*
            |--------------------------------------------------------------------------
            | BLOQUEAR AGENDA Y VALIDAR ADMINISTRADOR
            |--------------------------------------------------------------------------
            */

            $this->agenda->bloquearAgenda();

            $usuario = $this->obtenerAdministrador(
                $usuarioId
            );


            /*
            |--------------------------------------------------------------------------
            | OBTENER ENCUENTRO
            |--------------------------------------------------------------------------
            */

            $encuentro = Encuentro::query()
                ->lockForUpdate()
                ->findOrFail($encuentroId);

            $this->validarEncuentroGrupal(
                $encuentro
            );


            /*
            |--------------------------------------------------------------------------
            | OBTENER PARTICIPACIONES
            |--------------------------------------------------------------------------
            */

            $participaciones =
                EncuentroEstudiante::query()
                    ->where(
                        'encuentro_id',
                        $encuentro->id
                    )
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

            $confirmadas = $participaciones
                ->where('estado', 'confirmado')
                ->values();


            /*
            |--------------------------------------------------------------------------
            | CONTROL DE IDEMPOTENCIA
            |--------------------------------------------------------------------------
            */

            if ($encuentro->estaFinalizado()) {

                return $this->obtenerFinalizacionExistente(
                    $encuentro,
                    $participaciones,
                    $resultado,
                    $datos['asistencias']
                );
            }


            /*
            |--------------------------------------------------------------------------
            | VALIDAR ESTADO DEL ENCUENTRO
            |--------------------------------------------------------------------------
            */

            if ($encuentro->estado !== 'programado') {

                throw ValidationException::withMessages([
                    'encuentro' =>
                        'Solamente pueden finalizarse encuentros programados.',
                ]);
            }

            $ahora = CarbonImmutable::now('UTC')
                ->setMicrosecond(0);

            if ($encuentro->fin_at->gt($ahora)) {

                throw ValidationException::withMessages([
                    'encuentro' =>
                        'El encuentro todavía no ha alcanzado su horario de finalización.',
                ]);
            }


            /*
            |--------------------------------------------------------------------------
            | VALIDAR ASISTENCIAS PENDIENTES
            |--------------------------------------------------------------------------
            */

            foreach ($confirmadas as $participacion) {

                if (
                    $participacion->asistencia !== 'pendiente'
                    || $participacion->asistencia_registrada_at !== null
                    || $participacion->asistencia_registrada_por !== null
                ) {

                    throw ValidationException::withMessages([
                        'asistencias' =>
                            'Existen participantes con asistencia previamente registrada.',
                    ]);
                }
            }


            /*
            |--------------------------------------------------------------------------
            | PREPARAR ASISTENCIAS DEFINITIVAS
            |--------------------------------------------------------------------------
            */

            $asistenciasFinales =
                $this->prepararAsistencias(
                    $resultado,
                    $confirmadas,
                    $datos['asistencias']
                );


            /*
            |--------------------------------------------------------------------------
            | REGISTRAR ASISTENCIA DE LOS PARTICIPANTES
            |--------------------------------------------------------------------------
            */

            foreach ($confirmadas as $participacion) {

                $registro = $asistenciasFinales[
                    $participacion->id
                ];

                $participacion->asistencia =
                    $registro['asistencia'];

                $participacion->asistencia_registrada_at =
                    $ahora;

                $participacion->asistencia_registrada_por =
                    $usuario->id;

                $observacion = trim(
                    $registro['motivo'] ?? ''
                );

                if (
                    $resultado ===
                    self::RESULTADO_AUSENCIA_PROFESORA
                ) {

                    $observacion = $motivo;
                }

                if ($observacion !== '') {

                    $participacion->observaciones =
                        $this->agregarObservacion(
                            $participacion->observaciones,
                            $observacion,
                            $usuario->id,
                            $ahora
                        );
                }

                $participacion->save();
            }


            /*
            |--------------------------------------------------------------------------
            | FINALIZAR ENCUENTRO
            |--------------------------------------------------------------------------
            */

            $realizado = $resultado ===
                self::RESULTADO_REALIZADO;

            $encuentro->estado = $realizado
                ? 'realizado'
                : 'no_realizado';

            $encuentro->realizado_at = $realizado
                ? $ahora
                : null;

            $encuentro->motivo_finalizacion =
                $resultado;

            $encuentro->finalizado_at =
                $ahora;

            $encuentro->finalizado_por =
                $usuario->id;

            $observacionEncuentro = $motivo !== ''
                ? $motivo
                : $this->motivoPredeterminado(
                    $resultado
                );

            $encuentro->observaciones =
                $this->agregarObservacion(
                    $encuentro->observaciones,
                    $observacionEncuentro,
                    $usuario->id,
                    $ahora
                );

            $encuentro->save();


            /*
            |--------------------------------------------------------------------------
            | DEVOLVER RESULTADO
            |--------------------------------------------------------------------------
            */

            return $this->prepararResultado(
                $encuentro->refresh(),
                $participaciones,
                false
            );

        }, 3);
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDAR DATOS RECIBIDOS
    |--------------------------------------------------------------------------
    */

    private function validarDatos(
        string $resultado,
        array $asistencias,
        string $motivo
    ): array {

        $datos = Validator::make(
            [
                'resultado' => $resultado,
                'asistencias' => $asistencias,
                'motivo' => $motivo,
            ],
            [
                'resultado' => [
                    'required',
                    Rule::in(
                        $this->resultadosPermitidos()
                    ),
                ],

                'motivo' => [
                    'nullable',
                    'string',
                    'max:2000',
                    Rule::requiredIf(
                        $resultado ===
                        self::RESULTADO_AUSENCIA_PROFESORA
                    ),
                ],

                'asistencias' => [
                    'present',
                    'array',
                ],

                'asistencias.*' => [
                    'required',
                    'array:participacion_id,asistencia,motivo',
                ],

                'asistencias.*.participacion_id' => [
                    'required',
                    'integer',
                    'min:1',
                    'distinct',
                ],

                'asistencias.*.asistencia' => [
                    'required',
                    Rule::in(
                        $this->asistenciasPermitidas()
                    ),
                ],

                'asistencias.*.motivo' => [
                    'nullable',
                    'string',
                    'max:2000',
                ],
            ]
        )->validate();

        foreach (
            $datos['asistencias']
            as $indice => $registro
        ) {

            $justificacion = trim(
                $registro['motivo'] ?? ''
            );

            if (
                $registro['asistencia'] === 'justificado'
                && $justificacion === ''
            ) {

                throw ValidationException::withMessages([
                    "asistencias.{$indice}.motivo" =>
                        'Debe indicar el motivo de la ausencia justificada.',
                ]);
            }

            $datos['asistencias'][$indice]['motivo'] =
                $justificacion;
        }

        return $datos;
    }


    /*
    |--------------------------------------------------------------------------
    | PREPARAR ASISTENCIAS
    |--------------------------------------------------------------------------
    */

    private function prepararAsistencias(
        string $resultado,
        Collection $confirmadas,
        array $asistencias
    ): array {

        /*
        |--------------------------------------------------------------------------
        | AUSENCIA DE LA PROFESORA
        |--------------------------------------------------------------------------
        */

        if (
            $resultado ===
            self::RESULTADO_AUSENCIA_PROFESORA
        ) {

            if ($asistencias !== []) {

                throw ValidationException::withMessages([
                    'asistencias' =>
                        'No corresponde registrar asistencias individuales cuando la profesora no dicta el encuentro.',
                ]);
            }

            return $confirmadas
                ->mapWithKeys(
                    fn ($participacion) => [
                        $participacion->id => [
                            'asistencia' => 'no_aplica',
                            'motivo' => null,
                        ],
                    ]
                )
                ->all();
        }


        /*
        |--------------------------------------------------------------------------
        | VALIDAR PARTICIPANTES RECIBIDOS
        |--------------------------------------------------------------------------
        */

        $idsConfirmados = $confirmadas
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->sort()
            ->values()
            ->all();

        $idsRecibidos = collect($asistencias)
            ->pluck('participacion_id')
            ->map(fn ($id) => (int) $id)
            ->sort()
            ->values()
            ->all();

        if ($idsConfirmados !== $idsRecibidos) {

            throw ValidationException::withMessages([
                'asistencias' =>
                    'Debe registrar exactamente una asistencia por cada participante confirmado del encuentro.',
            ]);
        }


        /*
        |--------------------------------------------------------------------------
        | VALIDAR COHERENCIA DEL RESULTADO
        |--------------------------------------------------------------------------
        */

        $cantidadPresentes = collect($asistencias)
            ->where('asistencia', 'presente')
            ->count();

        if (
            $resultado === self::RESULTADO_REALIZADO
            && $cantidadPresentes === 0
        ) {

            throw ValidationException::withMessages([
                'resultado' =>
                    'Un encuentro realizado debe contar con al menos un estudiante presente.',
            ]);
        }

        if (
            $resultado === self::RESULTADO_AUSENCIA_TOTAL
            && $cantidadPresentes > 0
        ) {

            throw ValidationException::withMessages([
                'resultado' =>
                    'No puede registrar una ausencia total si existen estudiantes presentes.',
            ]);
        }

        return collect($asistencias)
            ->keyBy('participacion_id')
            ->all();
    }


    /*
    |--------------------------------------------------------------------------
    | RECUPERAR FINALIZACIÓN EXISTENTE
    |--------------------------------------------------------------------------
    */

    private function obtenerFinalizacionExistente(
        Encuentro $encuentro,
        Collection $participaciones,
        string $resultado,
        array $asistencias
    ): array {

        if (!$encuentro->tieneFinalizacionRegistrada()) {

            throw ValidationException::withMessages([
                'encuentro' =>
                    'El encuentro ya fue finalizado, pero su registro administrativo está incompleto.',
            ]);
        }

        if (
            $encuentro->motivo_finalizacion !==
            $resultado
        ) {

            throw ValidationException::withMessages([
                'resultado' =>
                    'El encuentro ya fue finalizado con un resultado diferente.',
            ]);
        }

        $confirmadas = $participaciones
            ->where('estado', 'confirmado')
            ->values();

        $asistenciasEsperadas =
            $this->prepararAsistencias(
                $resultado,
                $confirmadas,
                $asistencias
            );

        foreach ($confirmadas as $participacion) {

            $esperada = $asistenciasEsperadas[
                $participacion->id
            ]['asistencia'];

            if (
                $participacion->asistencia !== $esperada
                || $participacion->asistencia_registrada_at === null
                || $participacion->asistencia_registrada_por === null
            ) {

                throw ValidationException::withMessages([
                    'asistencias' =>
                        'Las asistencias recibidas no coinciden con la finalización registrada.',
                ]);
            }
        }

        return $this->prepararResultado(
            $encuentro,
            $participaciones,
            true
        );
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDAR ENCUENTRO GRUPAL
    |--------------------------------------------------------------------------
    */

    private function validarEncuentroGrupal(
        Encuentro $encuentro
    ): void {

        if (
            $encuentro->modalidad !== 'grupal'
            || $encuentro->grupo_id === null
        ) {

            throw ValidationException::withMessages([
                'encuentro' =>
                    'El encuentro seleccionado no es grupal.',
            ]);
        }
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDAR ADMINISTRADOR
    |--------------------------------------------------------------------------
    */

    private function obtenerAdministrador(
        int $usuarioId
    ): User {

        $usuario = User::query()
            ->findOrFail($usuarioId);

        if (
            !$usuario->isAdmin()
            || !$usuario->puedeAcceder()
            || !$usuario->hasVerifiedEmail()
        ) {

            throw ValidationException::withMessages([
                'usuario' =>
                    'El usuario no está autorizado para finalizar encuentros grupales.',
            ]);
        }

        return $usuario;
    }


    /*
    |--------------------------------------------------------------------------
    | MOTIVOS PREDETERMINADOS
    |--------------------------------------------------------------------------
    */

    private function motivoPredeterminado(
        string $resultado
    ): string {

        return match ($resultado) {

            self::RESULTADO_REALIZADO =>
                'Encuentro grupal realizado correctamente.',

            self::RESULTADO_AUSENCIA_TOTAL =>
                'Encuentro no realizado por ausencia de todos los estudiantes confirmados.',

            self::RESULTADO_AUSENCIA_PROFESORA =>
                'Encuentro no realizado por responsabilidad de la profesora.',

            default =>
                'Finalización administrativa del encuentro grupal.',
        };
    }


    /*
    |--------------------------------------------------------------------------
    | AGREGAR OBSERVACIÓN HISTÓRICA
    |--------------------------------------------------------------------------
    */

    private function agregarObservacion(
        ?string $observacionAnterior,
        string $motivo,
        int $usuarioId,
        CarbonImmutable $fecha
    ): string {

        $fechaLocal = $fecha
            ->setTimezone(
                $this->configuracion->zonaHoraria()
            )
            ->format('d/m/Y H:i:s');

        $nuevaObservacion = sprintf(
            '[%s] Usuario #%d: %s',
            $fechaLocal,
            $usuarioId,
            $motivo
        );

        $observacionAnterior = trim(
            $observacionAnterior ?? ''
        );

        if ($observacionAnterior === '') {

            return $nuevaObservacion;
        }

        return $observacionAnterior
            . PHP_EOL
            . $nuevaObservacion;
    }


    /*
    |--------------------------------------------------------------------------
    | PREPARAR RESULTADO
    |--------------------------------------------------------------------------
    */

    private function prepararResultado(
        Encuentro $encuentro,
        Collection $participaciones,
        bool $existente
    ): array {

        $confirmadas = $participaciones
            ->where('estado', 'confirmado')
            ->values();

        $total = $confirmadas->count();

        $presentes = $confirmadas
            ->where('asistencia', 'presente')
            ->count();

        $ausentes = $confirmadas
            ->where('asistencia', 'ausente')
            ->count();

        $justificados = $confirmadas
            ->where('asistencia', 'justificado')
            ->count();

        $noAplica = $confirmadas
            ->where('asistencia', 'no_aplica')
            ->count();

        $pendientes = $confirmadas
            ->where('asistencia', 'pendiente')
            ->count();

        $totalComputable =
            $presentes + $ausentes + $justificados;

        $recuperatorio = $encuentro
            ->encuentroRecuperatorio()
            ->first();

        return [
            'finalizacion_confirmada' => true,

            'finalizacion_existente' =>
                $existente,

            'resultado' =>
                $encuentro->motivo_finalizacion,

            'encuentro_id' =>
                $encuentro->id,

            'encuentro_uuid' =>
                $encuentro->uuid,

            'grupo_id' =>
                $encuentro->grupo_id,

            'encuentro_estado' =>
                $encuentro->estado,

            'es_recuperatorio' =>
                $encuentro->esRecuperatorio(),

            'inicio_at' =>
                $encuentro->inicio_at,

            'fin_at' =>
                $encuentro->fin_at,

            'realizado_at' =>
                $encuentro->realizado_at,

            'finalizado_at' =>
                $encuentro->finalizado_at,

            'finalizado_por' =>
                $encuentro->finalizado_por,

            'total_participaciones' =>
                $participaciones->count(),

            'participantes_confirmados' =>
                $total,

            'participantes_excluidos' =>
                $participaciones->count() - $total,

            'presentes' =>
                $presentes,

            'ausentes' =>
                $ausentes,

            'justificados' =>
                $justificados,

            'no_aplica' =>
                $noAplica,

            'pendientes' =>
                $pendientes,

            'porcentaje_asistencia' =>
                $totalComputable > 0
                    ? round(
                        ($presentes / $totalComputable) * 100,
                        2
                    )
                    : null,

            'requiere_recuperacion' =>
                $encuentro->requiereRecuperacion(),

            'recuperacion_pendiente' =>
                $encuentro->requiereRecuperacion()
                && $recuperatorio === null,

            'encuentro_recuperatorio_id' =>
                $recuperatorio?->id,

            'membresias_modificadas' =>
                false,

            'creditos_generados' =>
                0,

            'participantes' =>
                $confirmadas->map(
                    fn ($participacion) => [
                        'participacion_id' =>
                            $participacion->id,

                        'estudiante_id' =>
                            $participacion->estudiante_id,

                        'estado' =>
                            $participacion->estado,

                        'asistencia' =>
                            $participacion->asistencia,

                        'asistencia_registrada_at' =>
                            $participacion->asistencia_registrada_at,

                        'asistencia_registrada_por' =>
                            $participacion->asistencia_registrada_por,
                    ]
                )->all(),

            'zona_horaria' =>
                $this->configuracion->zonaHoraria(),
        ];
    }
}