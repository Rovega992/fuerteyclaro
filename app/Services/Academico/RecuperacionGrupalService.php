<?php

namespace App\Services\Academico;

use App\Models\Encuentro;
use App\Models\EncuentroEstudiante;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class RecuperacionGrupalService
{
    public function __construct(
        private readonly ConfiguracionAcademicaService $configuracion,
        private readonly AgendaService $agenda,
        private readonly EncuentroService $encuentros,
        private readonly EncuentroEstudianteService $participantes,
        private readonly FinalizacionGrupalService $finalizaciones,
    ) {
    }


    /*
    |--------------------------------------------------------------------------
    | OBTENER ENCUENTROS PENDIENTES DE RECUPERACIÓN
    |--------------------------------------------------------------------------
    */

    public function obtenerPendientes(
        int $usuarioId
    ): Collection {

        return $this->finalizaciones
            ->obtenerPendientesDeRecuperacion(
                $usuarioId
            );
    }


    /*
    |--------------------------------------------------------------------------
    | CONSULTAR CONDICIONES DE RECUPERACIÓN
    |--------------------------------------------------------------------------
    */

    public function consultarCondiciones(
        int $encuentroOriginalId,
        int $usuarioId
    ): array {

        $this->obtenerAdministrador(
            $usuarioId
        );

        $original = Encuentro::query()
            ->with('grupo')
            ->findOrFail($encuentroOriginalId);

        $this->validarEncuentroOriginal(
            $original
        );

        $participaciones =
            EncuentroEstudiante::query()
                ->where(
                    'encuentro_id',
                    $original->id
                )
                ->where('estado', 'confirmado')
                ->with('estudiante.user')
                ->orderBy('id')
                ->get();

        $recuperatorio = $original
            ->encuentroRecuperatorio()
            ->first();

        return [
            'encuentro_original_id' =>
                $original->id,

            'encuentro_original_uuid' =>
                $original->uuid,

            'grupo_id' =>
                $original->grupo_id,

            'grupo_nombre' =>
                $original->grupo?->nombre,

            'titulo' =>
                $original->titulo,

            'inicio_original_at' =>
                $original->inicio_at,

            'fin_original_at' =>
                $original->fin_at,

            'duracion_minutos' =>
                $original->duracion_minutos,

            'descanso_minutos' =>
                $original->descanso_minutos,

            'motivo_finalizacion' =>
                $original->motivo_finalizacion,

            'finalizado_at' =>
                $original->finalizado_at,

            'puede_recuperarse' =>
                $recuperatorio === null
                && $participaciones->isNotEmpty(),

            'tiene_recuperatorio' =>
                $recuperatorio !== null,

            'encuentro_recuperatorio_id' =>
                $recuperatorio?->id,

            'recuperatorio_estado' =>
                $recuperatorio?->estado,

            'recuperatorio_inicio_at' =>
                $recuperatorio?->inicio_at,

            'participantes_confirmados' =>
                $participaciones->count(),

            'participantes' =>
                $participaciones->map(
                    fn ($participacion) => [

                        'participacion_original_id' =>
                            $participacion->id,

                        'estudiante_id' =>
                            $participacion->estudiante_id,

                        'nombre' =>
                            $participacion->estudiante
                                ?->user?->name,

                        'grupo_estudiante_id' =>
                            $participacion->grupo_estudiante_id,

                        'estado' =>
                            $participacion->estado,

                        'asistencia_original' =>
                            $participacion->asistencia,

                    ]
                )->all(),

            'requiere_membresia_vigente' =>
                false,

            'requiere_disponibilidad_semanal' =>
                false,

            'genera_costo_adicional' =>
                false,

            'zona_horaria' =>
                $this->configuracion->zonaHoraria(),
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | CONSULTAR DISPONIBILIDAD DE UN HORARIO EXTRAORDINARIO
    |--------------------------------------------------------------------------
    */

    public function consultarHorario(
        int $encuentroOriginalId,
        int $usuarioId,
        CarbonInterface|string $inicioAt
    ): array {

        $this->obtenerAdministrador(
            $usuarioId
        );

        $original = Encuentro::query()
            ->findOrFail($encuentroOriginalId);

        $this->validarEncuentroOriginal(
            $original
        );

        $inicio = $this->normalizarInicio(
            $inicioAt
        );

        $fin = $inicio->addMinutes(
            (int) $original->duracion_minutos
        );

        $ahora = CarbonImmutable::now('UTC')
            ->setMicrosecond(0);

        $esFuturo = $inicio->gt($ahora);

        $tieneRecuperatorio =
            $original->tieneRecuperatorio();

        $tieneParticipantes =
            EncuentroEstudiante::query()
                ->where('encuentro_id', $original->id)
                ->where('estado', 'confirmado')
                ->exists();

        $conflictos = $this->agenda
            ->obtenerConflictos(
                $inicio,
                $fin,
                (int) $original->descanso_minutos
            );

        $disponible =
            $esFuturo
            && !$tieneRecuperatorio
            && $tieneParticipantes
            && $conflictos['disponible'];

        $motivo = match (true) {

            $tieneRecuperatorio =>
                'El encuentro ya posee un recuperatorio.',

            !$tieneParticipantes =>
                'El encuentro original no posee participantes confirmados.',

            !$esFuturo =>
                'El horario seleccionado no es futuro.',

            !$conflictos['disponible'] =>
                'El horario seleccionado presenta conflictos de agenda.',

            default => null,
        };

        $zona = $this->configuracion
            ->zonaHoraria();

        return [
            'encuentro_original_id' =>
                $original->id,

            'disponible' =>
                $disponible,

            'motivo' =>
                $motivo,

            'inicio_at' =>
                $inicio,

            'fin_at' =>
                $fin,

            'fecha_local' =>
                $inicio->setTimezone($zona)
                    ->toDateString(),

            'hora_inicio_local' =>
                $inicio->setTimezone($zona)
                    ->format('H:i:s'),

            'hora_fin_local' =>
                $fin->setTimezone($zona)
                    ->format('H:i:s'),

            'duracion_minutos' =>
                $original->duracion_minutos,

            'descanso_minutos' =>
                $original->descanso_minutos,

            'conflictos' =>
                $conflictos,

            'zona_horaria' =>
                $zona,
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | PROGRAMAR ENCUENTRO RECUPERATORIO
    |--------------------------------------------------------------------------
    */

    public function programar(
        int $encuentroOriginalId,
        int $usuarioId,
        CarbonInterface|string $inicioAt,
        array $datos = []
    ): array {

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
                    'max:2000',
                ],
            ]
        )->validate();


        return DB::transaction(function () use (
            $encuentroOriginalId,
            $usuarioId,
            $inicioAt,
            $datos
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
            | OBTENER ENCUENTRO ORIGINAL
            |--------------------------------------------------------------------------
            */

            $original = Encuentro::query()
                ->lockForUpdate()
                ->findOrFail(
                    $encuentroOriginalId
                );

            $this->validarEncuentroOriginal(
                $original
            );

            $inicio = $this->normalizarInicio(
                $inicioAt
            );


            /*
            |--------------------------------------------------------------------------
            | CONTROL DE RECUPERACIONES EXISTENTES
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
                    !$existente->inicio_at
                        ->equalTo($inicio)
                ) {

                    throw ValidationException::withMessages([
                        'encuentro' =>
                            'El encuentro original ya posee un recuperatorio en otro horario.',
                    ]);
                }

                return $this->obtenerRecuperacionExistente(
                    $original,
                    $existente
                );
            }


            /*
            |--------------------------------------------------------------------------
            | VALIDAR PARTICIPANTES ORIGINALES
            |--------------------------------------------------------------------------
            */

            $participacionesOriginales =
                EncuentroEstudiante::query()
                    ->where(
                        'encuentro_id',
                        $original->id
                    )
                    ->where('estado', 'confirmado')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

            if ($participacionesOriginales->isEmpty()) {

                throw ValidationException::withMessages([
                    'participantes' =>
                        'No existen participantes confirmados para recuperar este encuentro.',
                ]);
            }


            /*
            |--------------------------------------------------------------------------
            | PREPARAR OBSERVACIONES ADMINISTRATIVAS
            |--------------------------------------------------------------------------
            */

            $ahora = CarbonImmutable::now('UTC')
                ->setMicrosecond(0);

            $fechaLocal = $ahora
                ->setTimezone(
                    $this->configuracion->zonaHoraria()
                )
                ->format('d/m/Y H:i:s');

            $observaciones = sprintf(
                '[%s] Usuario #%d: Programación del recuperatorio correspondiente al encuentro #%d.',
                $fechaLocal,
                $usuario->id,
                $original->id
            );

            $observacionAdicional = trim(
                $datos['observaciones'] ?? ''
            );

            if ($observacionAdicional !== '') {

                $observaciones .= PHP_EOL
                    . $observacionAdicional;
            }

            $datos['observaciones'] =
                $observaciones;


            /*
            |--------------------------------------------------------------------------
            | CREAR ENCUENTRO RECUPERATORIO
            |--------------------------------------------------------------------------
            */

            $recuperatorio = $this->encuentros
                ->crearRecuperatorio(
                    $original->id,
                    $inicio,
                    $datos
                );


            /*
            |--------------------------------------------------------------------------
            | INCORPORAR PARTICIPANTES ORIGINALES
            |--------------------------------------------------------------------------
            */

            $incorporacion = $this->participantes
                ->incorporarRecuperatorio(
                    $recuperatorio->id
                );


            /*
            |--------------------------------------------------------------------------
            | VERIFICAR INTEGRIDAD DE LA INCORPORACIÓN
            |--------------------------------------------------------------------------
            */

            $cantidadOriginal =
                $participacionesOriginales->count();

            $cantidadIncorporada =
                $incorporacion['participantes_incorporados']
                + $incorporacion['participantes_existentes'];

            if (
                $cantidadOriginal !==
                $cantidadIncorporada
            ) {

                throw ValidationException::withMessages([
                    'participantes' =>
                        'No se pudo completar la incorporación de todos los participantes originales.',
                ]);
            }

            $participaciones =
                $this->obtenerParticipaciones(
                    $recuperatorio->id
                );

            $this->validarIntegridadParticipantes(
                $participacionesOriginales,
                $participaciones
            );


            /*
            |--------------------------------------------------------------------------
            | DEVOLVER RESULTADO
            |--------------------------------------------------------------------------
            */

            return $this->prepararResultado(
                $original,
                $recuperatorio->refresh(),
                $participaciones,
                false,
                $incorporacion['participantes_incorporados']
            );

        }, 3);
    }


    /*
    |--------------------------------------------------------------------------
    | OBTENER RECUPERACIÓN EXISTENTE
    |--------------------------------------------------------------------------
    */

    private function obtenerRecuperacionExistente(
        Encuentro $original,
        Encuentro $recuperatorio
    ): array {

        if (
            $recuperatorio->modalidad !== 'grupal'
            || (int) $recuperatorio->grupo_id !==
                (int) $original->grupo_id
            || (int) $recuperatorio->encuentro_recuperado_id !==
                (int) $original->id
        ) {

            throw ValidationException::withMessages([
                'encuentro' =>
                    'El recuperatorio existente posee una vinculación inconsistente.',
            ]);
        }

        $originales = EncuentroEstudiante::query()
            ->where(
                'encuentro_id',
                $original->id
            )
            ->where('estado', 'confirmado')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $participaciones =
            $this->obtenerParticipaciones(
                $recuperatorio->id
            );

        $this->validarIntegridadParticipantes(
            $originales,
            $participaciones
        );

        return $this->prepararResultado(
            $original,
            $recuperatorio,
            $participaciones,
            true,
            0
        );
    }


    /*
    |--------------------------------------------------------------------------
    | OBTENER PARTICIPACIONES DEL RECUPERATORIO
    |--------------------------------------------------------------------------
    */

    private function obtenerParticipaciones(
        int $encuentroId
    ): Collection {

        return EncuentroEstudiante::query()
            ->where(
                'encuentro_id',
                $encuentroId
            )
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDAR INTEGRIDAD DE PARTICIPANTES
    |--------------------------------------------------------------------------
    */

    private function validarIntegridadParticipantes(
        Collection $originales,
        Collection $recuperatorias
    ): void {

        $originales = $originales
            ->keyBy('estudiante_id');

        $recuperatorias = $recuperatorias
            ->keyBy('estudiante_id');

        if (
            $originales->isEmpty()
            || $originales->count() !==
                $recuperatorias->count()
        ) {

            throw ValidationException::withMessages([
                'participantes' =>
                    'La cantidad de participantes del recuperatorio no coincide con la del encuentro original.',
            ]);
        }

        foreach ($originales as $estudianteId => $original) {

            $recuperatoria = $recuperatorias
                ->get($estudianteId);

            if (
                $recuperatoria === null
                || $recuperatoria->grupo_estudiante_id !==
                    $original->grupo_estudiante_id
            ) {

                throw ValidationException::withMessages([
                    'participantes' =>
                        'Los participantes del recuperatorio no coinciden con los participantes originales.',
                ]);
            }
        }
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDAR ENCUENTRO ORIGINAL
    |--------------------------------------------------------------------------
    */

    private function validarEncuentroOriginal(
        Encuentro $encuentro
    ): void {

        if (
            $encuentro->modalidad !== 'grupal'
            || $encuentro->grupo_id === null
        ) {

            throw ValidationException::withMessages([
                'encuentro' =>
                    'Solamente pueden recuperarse encuentros grupales.',
            ]);
        }

        if (
            !$encuentro->requiereRecuperacion()
            || !$encuentro->tieneFinalizacionRegistrada()
        ) {

            throw ValidationException::withMessages([
                'encuentro' =>
                    'El encuentro no reúne las condiciones necesarias para su recuperación.',
            ]);
        }

        if (
            (int) $encuentro->duracion_minutos <= 0
            || (int) $encuentro->descanso_minutos < 0
        ) {

            throw ValidationException::withMessages([
                'encuentro' =>
                    'La duración o el descanso del encuentro original son inválidos.',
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
                    'El usuario no está autorizado para programar encuentros recuperatorios.',
            ]);
        }

        return $usuario;
    }


    /*
    |--------------------------------------------------------------------------
    | NORMALIZAR FECHA Y HORA
    |--------------------------------------------------------------------------
    */

    private function normalizarInicio(
        CarbonInterface|string $inicioAt
    ): CarbonImmutable {

        $inicio = $inicioAt instanceof CarbonInterface

            ? CarbonImmutable::instance($inicioAt)
                ->utc()

            : CarbonImmutable::instance(
                $this->agenda->interpretarFechaLocal(
                    $inicioAt
                )
            )->utc();

        return $inicio->setMicrosecond(0);
    }


    /*
    |--------------------------------------------------------------------------
    | PREPARAR RESULTADO
    |--------------------------------------------------------------------------
    */

    private function prepararResultado(
        Encuentro $original,
        Encuentro $recuperatorio,
        Collection $participaciones,
        bool $existente,
        int $incorporados
    ): array {

        $zona = $this->configuracion
            ->zonaHoraria();

        $inicioLocal = $recuperatorio->inicio_at
            ->setTimezone($zona);

        $finLocal = $recuperatorio->fin_at
            ->setTimezone($zona);

        return [
            'recuperacion_confirmada' =>
                true,

            'recuperacion_existente' =>
                $existente,

            'encuentro_original_id' =>
                $original->id,

            'encuentro_original_uuid' =>
                $original->uuid,

            'encuentro_original_estado' =>
                $original->estado,

            'encuentro_recuperatorio_id' =>
                $recuperatorio->id,

            'encuentro_recuperatorio_uuid' =>
                $recuperatorio->uuid,

            'encuentro_recuperatorio_estado' =>
                $recuperatorio->estado,

            'grupo_id' =>
                $recuperatorio->grupo_id,

            'titulo' =>
                $recuperatorio->titulo,

            'inicio_original_at' =>
                $original->inicio_at,

            'inicio_recuperatorio_at' =>
                $recuperatorio->inicio_at,

            'fin_recuperatorio_at' =>
                $recuperatorio->fin_at,

            'fecha_local' =>
                $inicioLocal->toDateString(),

            'hora_inicio_local' =>
                $inicioLocal->format('H:i:s'),

            'hora_fin_local' =>
                $finLocal->format('H:i:s'),

            'duracion_minutos' =>
                $recuperatorio->duracion_minutos,

            'descanso_minutos' =>
                $recuperatorio->descanso_minutos,

            'participantes_totales' =>
                $participaciones->count(),

            'participantes_confirmados' =>
                $participaciones
                    ->where('estado', 'confirmado')
                    ->count(),

            'participantes_incorporados' =>
                $incorporados,

            'participantes' =>
                $participaciones->map(
                    fn ($participacion) => [

                        'participacion_id' =>
                            $participacion->id,

                        'estudiante_id' =>
                            $participacion->estudiante_id,

                        'grupo_estudiante_id' =>
                            $participacion->grupo_estudiante_id,

                        'estado' =>
                            $participacion->estado,

                        'asistencia' =>
                            $participacion->asistencia,

                    ]
                )->all(),

            'horario_grupo_modificado' =>
                false,

            'membresias_modificadas' =>
                false,

            'pertenencias_modificadas' =>
                false,

            'creditos_generados' =>
                0,

            'genera_costo_adicional' =>
                false,

            'zona_horaria' =>
                $zona,
        ];
    }
}