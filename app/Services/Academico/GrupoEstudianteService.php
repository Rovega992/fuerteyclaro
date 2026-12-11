<?php

namespace App\Services\Academico;

use App\Models\User;
use App\Models\ConfiguracionAcademica;
use App\Models\Estudiante;
use App\Models\Grupo;
use App\Models\GrupoEstudiante;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GrupoEstudianteService
{
    /*
    |--------------------------------------------------------------------------
    | CONSULTAS
    |--------------------------------------------------------------------------
    */

    public function obtener(
        int $pertenenciaId
    ): GrupoEstudiante {

        return GrupoEstudiante::query()
            ->with([
                'grupo',
                'estudiante.user',
            ])
            ->findOrFail($pertenenciaId);
    }


    public function obtenerPertenenciaVigente(
        int $estudianteId
    ): ?GrupoEstudiante {

        return GrupoEstudiante::query()
            ->delEstudiante($estudianteId)
            ->vigentes()
            ->with('grupo')
            ->first();
    }


    public function obtenerHistorial(
        int $estudianteId
    ): Collection {

        return GrupoEstudiante::query()
            ->delEstudiante($estudianteId)
            ->with([
                'grupo',
                'usuarioAsignacion',
                'usuarioDesvinculacion',
            ])
            ->orderByDesc('fecha_ingreso')
            ->orderByDesc('id')
            ->get();
    }


    public function obtenerIntegrantes(
        int $grupoId,
        bool $soloVigentes = true
    ): Collection {

        $query = GrupoEstudiante::query()
            ->delGrupo($grupoId)
            ->with('estudiante.user');

        if ($soloVigentes) {
            $query->vigentes();
        }

        return $query
            ->orderBy('fecha_ingreso')
            ->orderBy('id')
            ->get();
    }


    public function obtenerIntegrantesActivos(
        int $grupoId
    ): Collection {

        return GrupoEstudiante::query()
            ->delGrupo($grupoId)
            ->activos()
            ->with('estudiante.user')
            ->orderBy('fecha_ingreso')
            ->get();
    }


    public function obtenerIntegrantesEnGracia(
        int $grupoId
    ): Collection {

        return GrupoEstudiante::query()
            ->delGrupo($grupoId)
            ->enGracia()
            ->with('estudiante.user')
            ->orderBy('gracia_fin_at')
            ->get();
    }


    /*
    |--------------------------------------------------------------------------
    | SELECCIÓN INICIAL DEL GRUPO
    |--------------------------------------------------------------------------
    */

    public function seleccionarGrupo(
        int $estudianteId,
        int $grupoId
    ): GrupoEstudiante {

        return DB::transaction(function () use (
            $estudianteId,
            $grupoId
        ) {

            $this->bloquearAgenda();

            $estudiante = Estudiante::query()
                ->lockForUpdate()
                ->findOrFail($estudianteId);

            $grupo = Grupo::query()
                ->lockForUpdate()
                ->findOrFail($grupoId);

            $this->validarEstudiante($estudiante);

            $this->validarMembresia($estudiante);

            $pertenencia = GrupoEstudiante::query()
                ->delEstudiante($estudiante->id)
                ->vigentes()
                ->lockForUpdate()
                ->first();

            if ($pertenencia !== null) {

                // Una solicitud repetida sobre el mismo
                // grupo no genera una nueva inscripción.

                if (
                    $pertenencia->grupo_id === $grupo->id
                    && $pertenencia->estaActivo()
                ) {
                    return $pertenencia->refresh();
                }

                throw ValidationException::withMessages([
                    'grupo' =>
                    'El estudiante ya pertenece a un grupo. '
                        . 'Los cambios deben ser gestionados '
                        . 'por la administración.',
                ]);
            }

            // La selección autónoma está limitada
            // a la primera asignación del estudiante.

            $tieneHistorial = GrupoEstudiante::query()
                ->delEstudiante($estudiante->id)
                ->lockForUpdate()
                ->first() !== null;

            if ($tieneHistorial) {

                throw ValidationException::withMessages([
                    'grupo' =>
                    'El estudiante ya tuvo un grupo asignado. '
                        . 'Debe comunicarse con la administración.',
                ]);
            }

            $this->validarGrupoParaInscripcion($grupo);

            return GrupoEstudiante::create([
                'grupo_id' => $grupo->id,
                'estudiante_id' => $estudiante->id,

                'estado' =>
                GrupoEstudiante::ESTADO_ACTIVO,

                'origen' =>
                GrupoEstudiante::ORIGEN_ESTUDIANTE,

                'fecha_ingreso' =>
                CarbonImmutable::now('UTC'),

                'fecha_egreso' => null,
                'gracia_inicio_at' => null,
                'gracia_fin_at' => null,
                'motivo_egreso' => null,
                'asignado_por' => null,
                'desvinculado_por' => null,
                'observaciones' => null,

            ])->refresh();
        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | ASIGNACIÓN ADMINISTRATIVA
    |--------------------------------------------------------------------------
    */

    public function asignarAdministrativamente(
        int $estudianteId,
        int $grupoId,
        int $usuarioId,
        ?string $observaciones = null
    ): GrupoEstudiante {

        return DB::transaction(function () use (
            $estudianteId,
            $grupoId,
            $usuarioId,
            $observaciones
        ) {

            $this->bloquearAgenda();

            $this->validarAdministrador($usuarioId);

            $estudiante = Estudiante::query()
                ->lockForUpdate()
                ->findOrFail($estudianteId);

            $grupo = Grupo::query()
                ->lockForUpdate()
                ->findOrFail($grupoId);

            $this->validarEstudiante($estudiante);

            $this->validarMembresia($estudiante);

            $pertenencia = GrupoEstudiante::query()
                ->delEstudiante($estudiante->id)
                ->vigentes()
                ->lockForUpdate()
                ->first();

            if ($pertenencia !== null) {

                if (
                    $pertenencia->grupo_id === $grupo->id
                    && $pertenencia->estaActivo()
                ) {
                    return $pertenencia->refresh();
                }

                throw ValidationException::withMessages([
                    'grupo' =>
                    'El estudiante ya tiene un grupo asignado. '
                        . 'Debe utilizar la opción de cambio de grupo.',
                ]);
            }

            $this->validarGrupoParaAsignacionAdministrativa(
                $grupo
            );

            return $this->crearPertenenciaAdministrativa(
                $estudiante,
                $grupo,
                $usuarioId,
                $observaciones
            );
        }, 3);
    }


    /*
    |--------------------------------------------------------------------------
    | CAMBIO ADMINISTRATIVO DE GRUPO
    |--------------------------------------------------------------------------
    */

    public function cambiarGrupo(
        int $estudianteId,
        int $nuevoGrupoId,
        int $usuarioId,
        ?string $observaciones = null
    ): GrupoEstudiante {

        return DB::transaction(function () use (
            $estudianteId,
            $nuevoGrupoId,
            $usuarioId,
            $observaciones
        ) {

            $this->bloquearAgenda();

            $this->validarAdministrador($usuarioId);

            $estudiante = Estudiante::query()
                ->lockForUpdate()
                ->findOrFail($estudianteId);

            $this->validarEstudiante($estudiante);

            $this->validarMembresia($estudiante);

            $pertenencia = GrupoEstudiante::query()
                ->delEstudiante($estudiante->id)
                ->vigentes()
                ->lockForUpdate()
                ->first();

            if ($pertenencia === null) {

                throw ValidationException::withMessages([
                    'grupo' =>
                    'El estudiante no tiene un grupo vigente.',
                ]);
            }

            if (!$pertenencia->estaActivo()) {

                throw ValidationException::withMessages([
                    'grupo' =>
                    'El estudiante debe tener una pertenencia '
                        . 'activa para cambiar de grupo.',
                ]);
            }

            if ($pertenencia->grupo_id === $nuevoGrupoId) {

                return $pertenencia->refresh();
            }

            $nuevoGrupo = Grupo::query()
                ->lockForUpdate()
                ->findOrFail($nuevoGrupoId);

            $this->validarGrupoParaAsignacionAdministrativa(
                $nuevoGrupo
            );

            $fecha = CarbonImmutable::now('UTC');

            $this->finalizarPertenencia(
                $pertenencia,
                GrupoEstudiante::MOTIVO_CAMBIO_GRUPO,
                $usuarioId,
                $observaciones,
                $fecha
            );

            return $this->crearPertenenciaAdministrativa(
                $estudiante,
                $nuevoGrupo,
                $usuarioId,
                $observaciones,
                $fecha
            );
        }, 3);
    }


    /*
    |--------------------------------------------------------------------------
    | DESVINCULACIÓN ADMINISTRATIVA
    |--------------------------------------------------------------------------
    */

    public function desvincular(
        int $estudianteId,
        int $usuarioId,
        ?string $observaciones = null
    ): GrupoEstudiante {

        return DB::transaction(function () use (
            $estudianteId,
            $usuarioId,
            $observaciones
        ) {

            $this->bloquearAgenda();

            $this->validarAdministrador($usuarioId);

            Estudiante::query()
                ->lockForUpdate()
                ->findOrFail($estudianteId);

            $pertenencia = GrupoEstudiante::query()
                ->delEstudiante($estudianteId)
                ->vigentes()
                ->lockForUpdate()
                ->first();

            if ($pertenencia === null) {

                throw ValidationException::withMessages([
                    'grupo' =>
                    'El estudiante no tiene una '
                        . 'pertenencia vigente para finalizar.',
                ]);
            }

            return $this->finalizarPertenencia(
                $pertenencia,
                GrupoEstudiante::MOTIVO_BAJA_ADMINISTRATIVA,
                $usuarioId,
                $observaciones
            );
        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | CONTROL DE PERTENENCIA
    |--------------------------------------------------------------------------
    */

    public function tieneGrupoAsignado(
        int $estudianteId
    ): bool {

        return GrupoEstudiante::query()
            ->delEstudiante($estudianteId)
            ->vigentes()
            ->exists();
    }


    public function perteneceAlGrupo(
        int $estudianteId,
        int $grupoId
    ): bool {

        return GrupoEstudiante::query()
            ->delEstudiante($estudianteId)
            ->delGrupo($grupoId)
            ->vigentes()
            ->exists();
    }


    public function tienePertenenciaActiva(
        int $estudianteId
    ): bool {

        return GrupoEstudiante::query()
            ->delEstudiante($estudianteId)
            ->activos()
            ->exists();
    }


    public function estaEnGracia(
        int $estudianteId
    ): bool {

        return GrupoEstudiante::query()
            ->delEstudiante($estudianteId)
            ->enGracia()
            ->exists();
    }


    /*
    |--------------------------------------------------------------------------
    | CONTROL DE CUPOS
    |--------------------------------------------------------------------------
    */

    public function cuposOcupados(
        int $grupoId
    ): int {

        return GrupoEstudiante::query()
            ->delGrupo($grupoId)
            ->vigentes()
            ->count();
    }


    public function cuposDisponibles(
        int $grupoId
    ): int {

        $grupo = Grupo::findOrFail($grupoId);

        return max(
            0,
            $grupo->cupo_maximo
                - $this->cuposOcupados($grupoId)
        );
    }


    /*
    |--------------------------------------------------------------------------
    | CONTROL DE PARTICIPACIÓN
    |--------------------------------------------------------------------------
    */

    public function puedeParticipar(
        int $estudianteId,
        int $grupoId
    ): bool {

        $estudiante = Estudiante::findOrFail(
            $estudianteId
        );

        if (!$estudiante->tieneAccesoAcademico()) {
            return false;
        }

        if (!$estudiante->tieneMembresiaVigente()) {
            return false;
        }

        $pertenencia = GrupoEstudiante::query()
            ->delEstudiante($estudianteId)
            ->delGrupo($grupoId)
            ->activos()
            ->with('grupo')
            ->first();

        if ($pertenencia === null) {
            return false;
        }

        return $pertenencia->grupo->estaActivo();
    }


    /*
    |--------------------------------------------------------------------------
    | RESUMEN DE PERTENENCIA
    |--------------------------------------------------------------------------
    */

    public function resumenEstudiante(
        int $estudianteId
    ): array {

        $estudiante = Estudiante::findOrFail(
            $estudianteId
        );

        $pertenencia = $this
            ->obtenerPertenenciaVigente($estudianteId);

        $grupo = $pertenencia?->grupo;

        $tieneHistorial = GrupoEstudiante::query()
            ->delEstudiante($estudianteId)
            ->exists();

        return [
            'estudiante_id' => $estudiante->id,

            'tiene_acceso_academico' =>
            $estudiante->tieneAccesoAcademico(),

            'tiene_membresia_vigente' =>
            $estudiante->tieneMembresiaVigente(),

            'tiene_grupo_asignado' =>
            $pertenencia !== null,

            'tiene_historial_grupal' =>
            $tieneHistorial,

            'pertenencia_id' =>
            $pertenencia?->id,

            'estado_pertenencia' =>
            $pertenencia?->estado,

            'grupo_id' =>
            $grupo?->id,

            'grupo_uuid' =>
            $grupo?->uuid,

            'grupo_nombre' =>
            $grupo?->nombre,

            'grupo_estado' =>
            $grupo?->estado,

            'grupo_nivel' =>
            $grupo?->nivel_espanol,

            'grupo_dia' =>
            $grupo?->nombreDia(),

            'grupo_horario' =>
            $grupo?->horarioFormateado(),

            'grupo_zona_horaria' =>
            $grupo?->zona_horaria,

            'fecha_ingreso' =>
            $pertenencia?->fecha_ingreso,

            'gracia_inicio_at' =>
            $pertenencia?->gracia_inicio_at,

            'gracia_fin_at' =>
            $pertenencia?->gracia_fin_at,

            'puede_seleccionar_grupo' =>
            $estudiante->tieneAccesoAcademico()
                && $estudiante->tieneMembresiaVigente()
                && $pertenencia === null
                && !$tieneHistorial,

            'puede_participar' =>
            $grupo !== null
                && $this->puedeParticipar(
                    $estudianteId,
                    $grupo->id
                ),
        ];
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
                'El estudiante no se encuentra habilitado '
                    . 'para acceder a las actividades académicas.',
            ]);
        }
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDAR MEMBRESÍA
    |--------------------------------------------------------------------------
    */

    private function validarMembresia(
        Estudiante $estudiante
    ): void {

        if (!$estudiante->tieneMembresiaVigente()) {

            throw ValidationException::withMessages([
                'membresia' =>
                'El estudiante debe contar con una '
                    . 'membresía vigente para seleccionar un grupo.',
            ]);
        }
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDAR GRUPO PARA INSCRIPCIÓN
    |--------------------------------------------------------------------------
    */

    private function validarGrupoParaInscripcion(
        Grupo $grupo
    ): void {

        if (
            !$grupo->estaActivo()
            && !$grupo->estaEnFormacion()
        ) {

            throw ValidationException::withMessages([
                'grupo' =>
                'El grupo seleccionado no se encuentra '
                    . 'habilitado para recibir estudiantes.',
            ]);
        }

        if (!$grupo->inscripciones_abiertas) {

            throw ValidationException::withMessages([
                'grupo' =>
                'El grupo seleccionado tiene '
                    . 'las inscripciones cerradas.',
            ]);
        }

        $integrantes = GrupoEstudiante::query()
            ->delGrupo($grupo->id)
            ->vigentes()
            ->lockForUpdate()
            ->get(['id']);

        if (
            $integrantes->count()
            >= $grupo->cupo_maximo
        ) {

            throw ValidationException::withMessages([
                'grupo' =>
                'El grupo seleccionado no tiene '
                    . 'lugares disponibles.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDAR ADMINISTRADOR
    |--------------------------------------------------------------------------
    */

    private function validarAdministrador(
        int $usuarioId
    ): void {

        $usuario = User::query()
            ->lockForUpdate()
            ->findOrFail($usuarioId);

        if (
            !$usuario->isAdmin()
            || !$usuario->puedeAcceder()
        ) {

            throw ValidationException::withMessages([
                'usuario' =>
                'El usuario no está autorizado '
                    . 'para gestionar integrantes de grupos.',
            ]);
        }
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDAR ASIGNACIÓN ADMINISTRATIVA
    |--------------------------------------------------------------------------
    */

    private function validarGrupoParaAsignacionAdministrativa(
        Grupo $grupo
    ): void {

        if (
            !$grupo->estaActivo()
            && !$grupo->estaEnFormacion()
        ) {

            throw ValidationException::withMessages([
                'grupo' =>
                'Solo pueden asignarse estudiantes '
                    . 'a grupos activos o en formación.',
            ]);
        }

        $integrantes = GrupoEstudiante::query()
            ->delGrupo($grupo->id)
            ->vigentes()
            ->lockForUpdate()
            ->get(['id']);

        if (
            $integrantes->count()
            >= $grupo->cupo_maximo
        ) {

            throw ValidationException::withMessages([
                'grupo' =>
                'El grupo seleccionado no tiene '
                    . 'lugares disponibles.',
            ]);
        }
    }


    /*
    |--------------------------------------------------------------------------
    | CREAR PERTENENCIA ADMINISTRATIVA
    |--------------------------------------------------------------------------
    */

    private function crearPertenenciaAdministrativa(
        Estudiante $estudiante,
        Grupo $grupo,
        int $usuarioId,
        ?string $observaciones = null,
        ?CarbonImmutable $fecha = null
    ): GrupoEstudiante {

        return GrupoEstudiante::create([
            'grupo_id' => $grupo->id,

            'estudiante_id' => $estudiante->id,

            'estado' =>
            GrupoEstudiante::ESTADO_ACTIVO,

            'origen' =>
            GrupoEstudiante::ORIGEN_ADMINISTRACION,

            'fecha_ingreso' =>
            $fecha ?? CarbonImmutable::now('UTC'),

            'fecha_egreso' => null,

            'gracia_inicio_at' => null,

            'gracia_fin_at' => null,

            'motivo_egreso' => null,

            'asignado_por' => $usuarioId,

            'desvinculado_por' => null,

            'observaciones' => $observaciones,

        ])->refresh();
    }


    /*
    |--------------------------------------------------------------------------
    | FINALIZAR PERTENENCIA
    |--------------------------------------------------------------------------
    */

    private function finalizarPertenencia(
        GrupoEstudiante $pertenencia,
        string $motivo,
        int $usuarioId,
        ?string $observaciones = null,
        ?CarbonImmutable $fecha = null
    ): GrupoEstudiante {

        $pertenencia->estado =
            GrupoEstudiante::ESTADO_FINALIZADO;

        $pertenencia->fecha_egreso =
            $fecha ?? CarbonImmutable::now('UTC');

        $pertenencia->motivo_egreso = $motivo;

        $pertenencia->desvinculado_por = $usuarioId;

        if (
            $observaciones !== null
            && trim($observaciones) !== ''
        ) {

            $observacionesAnteriores = trim(
                (string) $pertenencia->observaciones
            );

            $pertenencia->observaciones = trim(
                $observacionesAnteriores
                    . "\n\n"
                    . 'Desvinculación: '
                    . trim($observaciones)
            );
        }

        $pertenencia->save();

        return $pertenencia->refresh();
    }
    /*
    |--------------------------------------------------------------------------
    | BLOQUEO GLOBAL DE AGENDA
    |--------------------------------------------------------------------------
    */

    private function bloquearAgenda(): void
    {
        ConfiguracionAcademica::query()
            ->lockForUpdate()
            ->findOrFail(
                ConfiguracionAcademica::CONFIGURACION_ID
            );
    }
}
