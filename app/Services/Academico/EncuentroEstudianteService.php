<?php

namespace App\Services\Academico;

use App\Models\Encuentro;
use App\Models\EncuentroEstudiante;
use App\Models\Estudiante;
use App\Models\GrupoEstudiante;
use App\Models\PeriodoMembresia;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EncuentroEstudianteService
{
    public function __construct(
        private readonly AgendaService $agenda
    ) {}


    /*
    |--------------------------------------------------------------------------
    | CONSULTAR PARTICIPACIONES
    |--------------------------------------------------------------------------
    */

    public function obtener(
        int $participacionId
    ): EncuentroEstudiante {

        return EncuentroEstudiante::query()
            ->with([
                'encuentro',
                'estudiante.user',
                'grupoEstudiante',
            ])
            ->findOrFail($participacionId);
    }


    public function obtenerParticipantes(
        int $encuentroId
    ): Collection {

        return EncuentroEstudiante::query()
            ->where('encuentro_id', $encuentroId)
            ->with([
                'estudiante.user',
                'grupoEstudiante',
            ])
            ->orderBy('inscrito_at')
            ->orderBy('id')
            ->get();
    }


    public function obtenerConfirmados(
        int $encuentroId
    ): Collection {

        return EncuentroEstudiante::query()
            ->where('encuentro_id', $encuentroId)
            ->where('estado', 'confirmado')
            ->with([
                'estudiante.user',
                'grupoEstudiante',
            ])
            ->orderBy('inscrito_at')
            ->orderBy('id')
            ->get();
    }


    public function obtenerPorEstudiante(
        int $estudianteId
    ): Collection {

        return EncuentroEstudiante::query()
            ->where('estudiante_id', $estudianteId)
            ->with([
                'encuentro.grupo',
                'grupoEstudiante',
            ])
            ->orderByDesc('inscrito_at')
            ->orderByDesc('id')
            ->get();
    }


    public function obtenerProximosDelEstudiante(
        int $estudianteId
    ): Collection {

        return EncuentroEstudiante::query()
            ->where('estudiante_id', $estudianteId)
            ->where('estado', 'confirmado')
            ->whereHas('encuentro', function ($query) {

                $query
                    ->where('estado', 'programado')
                    ->where('inicio_at', '>', now('UTC'));
            })
            ->with('encuentro.grupo')
            ->get()
            ->sortBy(
                fn($participacion) =>
                $participacion->encuentro->inicio_at
            )
            ->values();
    }


    /*
    |--------------------------------------------------------------------------
    | INCORPORAR PARTICIPANTE GRUPAL
    |--------------------------------------------------------------------------
    */

    public function incorporarGrupal(
        int $encuentroId,
        int $estudianteId
    ): EncuentroEstudiante {

        return DB::transaction(function () use (
            $encuentroId,
            $estudianteId
        ) {

            $this->agenda->bloquearAgenda();

            $encuentro = Encuentro::query()
                ->lockForUpdate()
                ->findOrFail($encuentroId);


            /*
        |--------------------------------------------------------------------------
        | IMPEDIR INCORPORACIÓN ORDINARIA A RECUPERATORIOS
        |--------------------------------------------------------------------------
        */

            if ($encuentro->esRecuperatorio()) {

                throw ValidationException::withMessages([
                    'encuentro' =>
                    'Los encuentros recuperatorios solamente admiten participantes provenientes del encuentro original.',
                ]);
            }


            $estudiante = Estudiante::query()
                ->lockForUpdate()
                ->findOrFail($estudianteId);

            $this->validarEncuentro(
                $encuentro,
                'grupal'
            );

            $this->validarEstudiante(
                $estudiante
            );

            $pertenencia = $this->obtenerPertenenciaGrupal(
                $encuentro,
                $estudiante
            );

            $this->validarCoberturaGrupal(
                $encuentro,
                $estudiante
            );

            $existente = $this->obtenerParticipacionExistente(
                $encuentro->id,
                $estudiante->id
            );

            if ($existente !== null) {

                return $this->resolverParticipacionExistente(
                    $existente
                );
            }

            return $this->crearParticipacion(
                $encuentro,
                $estudiante,
                $pertenencia,
                'automatico'
            );
        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | INCORPORAR PARTICIPANTE INDIVIDUAL
    |--------------------------------------------------------------------------
    |
    | Método interno.
    |
    | Deberá utilizarse dentro del proceso de reserva
    | que también controla y reserva el crédito.
    |
    */

    public function incorporarIndividual(
        int $encuentroId,
        int $estudianteId,
        string $origen = 'reserva_estudiante'
    ): EncuentroEstudiante {

        if (
            !in_array($origen, [
                'reserva_estudiante',
                'administracion',
            ], true)
        ) {

            throw ValidationException::withMessages([
                'origen' =>
                'El origen de la participación no es válido.',
            ]);
        }

        return DB::transaction(function () use (
            $encuentroId,
            $estudianteId,
            $origen
        ) {

            $this->agenda->bloquearAgenda();

            $encuentro = Encuentro::query()
                ->lockForUpdate()
                ->findOrFail($encuentroId);

            $estudiante = Estudiante::query()
                ->lockForUpdate()
                ->findOrFail($estudianteId);

            $this->validarEncuentro(
                $encuentro,
                'individual'
            );

            $this->validarEstudiante(
                $estudiante
            );

            $existente = $this->obtenerParticipacionExistente(
                $encuentro->id,
                $estudiante->id
            );

            if ($existente !== null) {

                return $this->resolverParticipacionExistente(
                    $existente
                );
            }

            /*
             * Un encuentro individual solamente
             * puede tener un participante confirmado.
             */

            $ocupado = EncuentroEstudiante::query()
                ->where('encuentro_id', $encuentro->id)
                ->where('estado', 'confirmado')
                ->lockForUpdate()
                ->first();

            if ($ocupado !== null) {

                throw ValidationException::withMessages([
                    'encuentro' =>
                    'El encuentro individual ya tiene '
                        . 'un estudiante asignado.',
                ]);
            }

            return $this->crearParticipacion(
                $encuentro,
                $estudiante,
                null,
                $origen
            );
        }, 3);
    }


    /*
    |--------------------------------------------------------------------------
    | CONTROL DE PARTICIPACIÓN
    |--------------------------------------------------------------------------
    */

    public function tieneParticipacionConfirmada(
        int $encuentroId,
        int $estudianteId
    ): bool {

        return EncuentroEstudiante::query()
            ->where('encuentro_id', $encuentroId)
            ->where('estudiante_id', $estudianteId)
            ->where('estado', 'confirmado')
            ->exists();
    }


    public function cantidadConfirmados(
        int $encuentroId
    ): int {

        return EncuentroEstudiante::query()
            ->where('encuentro_id', $encuentroId)
            ->where('estado', 'confirmado')
            ->count();
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDAR ENCUENTRO
    |--------------------------------------------------------------------------
    */

    private function validarEncuentro(
        Encuentro $encuentro,
        string $modalidad
    ): void {

        if ($encuentro->modalidad !== $modalidad) {

            throw ValidationException::withMessages([
                'modalidad' =>
                'La modalidad del encuentro no corresponde.',
            ]);
        }

        if ($encuentro->estado !== 'programado') {

            throw ValidationException::withMessages([
                'encuentro' =>
                'El encuentro no se encuentra programado.',
            ]);
        }

        if (
            $encuentro->inicio_at->lessThanOrEqualTo(
                CarbonImmutable::now('UTC')
            )
        ) {

            throw ValidationException::withMessages([
                'encuentro' =>
                'El encuentro ya ha comenzado '
                    . 'o corresponde a una fecha pasada.',
            ]);
        }

        if ($modalidad === 'grupal') {

            $grupo = $encuentro->grupo;

            if (
                $grupo === null
                || !$grupo->estaActivo()
            ) {

                throw ValidationException::withMessages([
                    'grupo' =>
                    'El grupo no se encuentra activo.',
                ]);
            }
        }

        if (
            $modalidad === 'individual'
            && $encuentro->grupo_id !== null
        ) {

            throw ValidationException::withMessages([
                'encuentro' =>
                'Un encuentro individual no puede '
                    . 'estar asociado a un grupo.',
            ]);
        }
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDAR ESTUDIANTE
    |--------------------------------------------------------------------------
    */

    private function validarEstudiante(
        Estudiante $estudiante
    ): void {

        if (!$estudiante->tieneAccesoAcademico()) {

            throw ValidationException::withMessages([
                'estudiante' =>
                'El estudiante no se encuentra '
                    . 'habilitado para participar.',
            ]);
        }
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDAR PERTENENCIA GRUPAL
    |--------------------------------------------------------------------------
    */

    private function obtenerPertenenciaGrupal(
        Encuentro $encuentro,
        Estudiante $estudiante
    ): GrupoEstudiante {

        $pertenencia = GrupoEstudiante::query()
            ->where('grupo_id', $encuentro->grupo_id)
            ->where('estudiante_id', $estudiante->id)
            ->where('estado', 'activo')
            ->lockForUpdate()
            ->first();

        if ($pertenencia === null) {

            throw ValidationException::withMessages([
                'grupo' =>
                'El estudiante no posee una '
                    . 'pertenencia activa al grupo.',
            ]);
        }

        if (
            $pertenencia->fecha_ingreso->greaterThan(
                $encuentro->inicio_at
            )
        ) {

            throw ValidationException::withMessages([
                'grupo' =>
                'El encuentro es anterior al ingreso '
                    . 'del estudiante al grupo.',
            ]);
        }

        return $pertenencia;
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDAR COBERTURA DE MEMBRESÍA
    |--------------------------------------------------------------------------
    */

    private function validarCoberturaGrupal(
        Encuentro $encuentro,
        Estudiante $estudiante
    ): void {

        $periodos = PeriodoMembresia::query()
            ->delEstudiante($estudiante->id)
            ->noRevocados()
            ->lockForUpdate()
            ->get();

        $coberturaActual = $periodos->contains(
            fn(PeriodoMembresia $periodo) =>
            $periodo->cubreFecha(
                CarbonImmutable::now('UTC')
            )
        );

        if (!$coberturaActual) {

            throw ValidationException::withMessages([
                'membresia' =>
                'El estudiante no posee una '
                    . 'membresía vigente.',
            ]);
        }

        $coberturaEncuentro = $periodos->contains(
            fn(PeriodoMembresia $periodo) =>
            $periodo->cubreFecha(
                $encuentro->inicio_at
            )
        );

        if (!$coberturaEncuentro) {

            throw ValidationException::withMessages([
                'membresia' =>
                'La membresía no cubre la fecha '
                    . 'del encuentro.',
            ]);
        }
    }


    /*
    |--------------------------------------------------------------------------
    | CONTROL DE DUPLICADOS
    |--------------------------------------------------------------------------
    */

    private function obtenerParticipacionExistente(
        int $encuentroId,
        int $estudianteId
    ): ?EncuentroEstudiante {

        return EncuentroEstudiante::query()
            ->where('encuentro_id', $encuentroId)
            ->where('estudiante_id', $estudianteId)
            ->lockForUpdate()
            ->first();
    }


    private function resolverParticipacionExistente(
        EncuentroEstudiante $participacion
    ): EncuentroEstudiante {

        if ($participacion->estado === 'confirmado') {

            return $participacion;
        }

        throw ValidationException::withMessages([
            'participacion' =>
            'Ya existe una participación registrada '
                . 'que requiere una operación específica '
                . 'para modificar su estado.',
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | CREAR PARTICIPACIÓN
    |--------------------------------------------------------------------------
    */

    private function crearParticipacion(
        Encuentro $encuentro,
        Estudiante $estudiante,
        ?GrupoEstudiante $pertenencia,
        string $origen
    ): EncuentroEstudiante {

        $participacion = EncuentroEstudiante::create([

            'encuentro_id' => $encuentro->id,

            'estudiante_id' => $estudiante->id,

            'grupo_estudiante_id' =>
            $pertenencia?->id,

            'estado' => 'confirmado',

            'asistencia' => 'pendiente',

            'origen' => $origen,

            'inscrito_at' =>
            CarbonImmutable::now('UTC')
                ->setMicrosecond(0),

            'cancelado_at' => null,

            'cancelado_por' => null,

            'motivo_cancelacion' => null,

            'asistencia_registrada_at' => null,

            'asistencia_registrada_por' => null,

            'observaciones' => null,

        ]);

        return $participacion->refresh();
    }
    /*
|--------------------------------------------------------------------------
| INCORPORAR PARTICIPANTES A UN ENCUENTRO RECUPERATORIO
|--------------------------------------------------------------------------
*/

    public function incorporarRecuperatorio(
        int $encuentroId
    ): array {

        return DB::transaction(function () use (
            $encuentroId
        ) {

            /*
        |--------------------------------------------------------------------------
        | BLOQUEAR AGENDA
        |--------------------------------------------------------------------------
        */

            $this->agenda->bloquearAgenda();


            /*
        |--------------------------------------------------------------------------
        | OBTENER ENCUENTRO RECUPERATORIO
        |--------------------------------------------------------------------------
        */

            $recuperatorio = Encuentro::query()
                ->lockForUpdate()
                ->findOrFail($encuentroId);

            if (
                $recuperatorio->modalidad !== 'grupal'
                || $recuperatorio->grupo_id === null
                || !$recuperatorio->esRecuperatorio()
            ) {

                throw ValidationException::withMessages([
                    'encuentro' =>
                    'El encuentro seleccionado no es un recuperatorio grupal.',
                ]);
            }

            if ($recuperatorio->estado !== 'programado') {

                throw ValidationException::withMessages([
                    'encuentro' =>
                    'El recuperatorio no se encuentra programado.',
                ]);
            }

            $ahora = CarbonImmutable::now('UTC')
                ->setMicrosecond(0);

            if ($recuperatorio->inicio_at->lte($ahora)) {

                throw ValidationException::withMessages([
                    'encuentro' =>
                    'El recuperatorio ya ha iniciado.',
                ]);
            }


            /*
        |--------------------------------------------------------------------------
        | OBTENER ENCUENTRO ORIGINAL
        |--------------------------------------------------------------------------
        */

            $original = Encuentro::query()
                ->lockForUpdate()
                ->findOrFail(
                    $recuperatorio->encuentro_recuperado_id
                );

            if (
                !$original->requiereRecuperacion()
                || !$original->tieneFinalizacionRegistrada()
                || (int) $original->grupo_id !==
                (int) $recuperatorio->grupo_id
            ) {

                throw ValidationException::withMessages([
                    'encuentro' =>
                    'El encuentro original no reúne las condiciones necesarias para su recuperación.',
                ]);
            }


            /*
        |--------------------------------------------------------------------------
        | OBTENER PARTICIPANTES ORIGINALES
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

            foreach (
                $participacionesOriginales
                as $participacion
            ) {

                if (
                    $participacion->asistencia !== 'no_aplica'
                    || $participacion->asistencia_registrada_at === null
                    || $participacion->asistencia_registrada_por === null
                ) {

                    throw ValidationException::withMessages([
                        'participantes' =>
                        'Existen participantes originales con un registro de finalización inconsistente.',
                    ]);
                }
            }


            /*
        |--------------------------------------------------------------------------
        | OBTENER PARTICIPANTES DEL RECUPERATORIO
        |--------------------------------------------------------------------------
        */

            $participacionesExistentes =
                EncuentroEstudiante::query()
                ->where(
                    'encuentro_id',
                    $recuperatorio->id
                )
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('estudiante_id');


            /*
        |--------------------------------------------------------------------------
        | VALIDAR QUE NO EXISTAN PARTICIPANTES AJENOS
        |--------------------------------------------------------------------------
        */

            $estudiantesOriginales =
                $participacionesOriginales
                ->pluck('estudiante_id')
                ->map(fn($id) => (int) $id)
                ->all();

            foreach (
                $participacionesExistentes
                as $participacion
            ) {

                if (
                    !in_array(
                        (int) $participacion->estudiante_id,
                        $estudiantesOriginales,
                        true
                    )
                ) {

                    throw ValidationException::withMessages([
                        'participantes' =>
                        'El recuperatorio contiene participantes que no pertenecían al encuentro original.',
                    ]);
                }
            }


            /*
        |--------------------------------------------------------------------------
        | INCORPORAR PARTICIPANTES
        |--------------------------------------------------------------------------
        */

            $incorporados = 0;

            $existentes = 0;

            $participacionesIds = [];

            foreach (
                $participacionesOriginales
                as $participacionOriginal
            ) {

                $existente = $participacionesExistentes
                    ->get(
                        $participacionOriginal->estudiante_id
                    );


                /*
            |--------------------------------------------------------------------------
            | CONTROL DE IDEMPOTENCIA
            |--------------------------------------------------------------------------
            */

                if ($existente !== null) {

                    if (
                        $existente->grupo_estudiante_id !==
                        $participacionOriginal->grupo_estudiante_id
                    ) {

                        throw ValidationException::withMessages([
                            'participantes' =>
                            'La participación existente no conserva la pertenencia histórica original.',
                        ]);
                    }

                    $existentes++;

                    $participacionesIds[] =
                        $existente->id;

                    continue;
                }


                /*
            |--------------------------------------------------------------------------
            | CREAR PARTICIPACIÓN RECUPERATORIA
            |--------------------------------------------------------------------------
            |
            | No se exige membresía vigente.
            |
            | No se exige pertenencia activa al grupo.
            |
            | Se conserva la pertenencia histórica.
            |
            */

                $participacion =
                    EncuentroEstudiante::create([
                        'encuentro_id' =>
                        $recuperatorio->id,

                        'estudiante_id' =>
                        $participacionOriginal
                            ->estudiante_id,

                        'grupo_estudiante_id' =>
                        $participacionOriginal
                            ->grupo_estudiante_id,

                        'estado' =>
                        'confirmado',

                        'asistencia' =>
                        'pendiente',

                        'origen' =>
                        'administracion',

                        'inscrito_at' =>
                        $ahora,

                        'cancelado_at' =>
                        null,

                        'cancelado_por' =>
                        null,

                        'motivo_cancelacion' =>
                        null,

                        'asistencia_registrada_at' =>
                        null,

                        'asistencia_registrada_por' =>
                        null,

                        'observaciones' =>
                        sprintf(
                            'Participación recuperatoria del encuentro #%d. Participación original #%d.',
                            $original->id,
                            $participacionOriginal->id
                        ),
                    ]);

                $incorporados++;

                $participacionesIds[] =
                    $participacion->id;
            }


            /*
        |--------------------------------------------------------------------------
        | DEVOLVER RESULTADO
        |--------------------------------------------------------------------------
        */

            return [
                'encuentro_original_id' =>
                $original->id,

                'encuentro_recuperatorio_id' =>
                $recuperatorio->id,

                'grupo_id' =>
                $recuperatorio->grupo_id,

                'participantes_originales' =>
                $participacionesOriginales->count(),

                'participantes_incorporados' =>
                $incorporados,

                'participantes_existentes' =>
                $existentes,

                'participaciones_ids' =>
                $participacionesIds,

                'membresias_modificadas' =>
                false,

                'pertenencias_modificadas' =>
                false,
            ];
        }, 3);
    }
}
