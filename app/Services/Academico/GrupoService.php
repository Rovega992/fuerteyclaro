<?php

namespace App\Services\Academico;

use App\Models\GrupoEstudiante;
use App\Models\User;
use App\Models\ConfiguracionAcademica;
use App\Models\Disponibilidad;
use App\Models\Estudiante;
use App\Models\Grupo;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class GrupoService
{
    public function __construct(
        private readonly ConfiguracionAcademicaService $configuracion
    ) {}


    /*
    |--------------------------------------------------------------------------
    | CONSULTAS
    |--------------------------------------------------------------------------
    */

    public function listar(
        ?string $estado = null
    ): Collection {

        $query = Grupo::query()
            ->with('disponibilidad')
            ->withCount([
                'integrantesActivos',
                'integrantesEnGracia',
                'integrantesVigentes',
            ]);

        if ($estado !== null) {

            $this->validarEstado($estado);

            $query->where('estado', $estado);
        }

        return $query->ordenados()->get();
    }


    public function obtener(
        int $grupoId
    ): Grupo {

        return Grupo::query()
            ->with('disponibilidad')
            ->withCount([
                'integrantesActivos',
                'integrantesEnGracia',
                'integrantesVigentes',
            ])
            ->findOrFail($grupoId);
    }


    public function obtenerConInscripcionesAbiertas(): Collection
    {
        return Grupo::query()
            ->conInscripcionesAbiertas()
            ->withCount('integrantesVigentes')
            ->ordenados()
            ->get()
            ->filter(
                fn(Grupo $grupo) =>
                $grupo->integrantes_vigentes_count
                    < $grupo->cupo_maximo
            )
            ->values();
    }


    public function obtenerActivos(): Collection
    {
        return $this->listar(
            Grupo::ESTADO_ACTIVO
        );
    }


    public function obtenerEnFormacion(): Collection
    {
        return $this->listar(
            Grupo::ESTADO_EN_FORMACION
        );
    }


    /*
    |--------------------------------------------------------------------------
    | CREAR GRUPO
    |--------------------------------------------------------------------------
    */

    public function crear(
        array $datos
    ): Grupo {

        return DB::transaction(function () use ($datos) {

            $this->bloquearAgenda();

            $configuracion = $this->configuracion
                ->obtener();

            $datos = array_replace([
                'descripcion' => null,
                'nivel_espanol' => null,
                'cupo_maximo' =>
                $configuracion->cupo_maximo_grupal,
                'cupo_minimo' =>
                $configuracion->cupo_minimo_grupal,
                'enlace_reunion' => null,
                'observaciones' => null,
            ], $datos);

            $datos = $this->validar($datos);

            $disponibilidad = $this->obtenerDisponibilidad(
                $datos['disponibilidad_id']
            );

            $this->validarHorario(
                $datos,
                $disponibilidad,
                $configuracion
            );

            $this->validarSuperposicion(
                $datos,
                $configuracion->descanso_minutos
            );

            $datos['zona_horaria'] =
                $configuracion->zona_horaria;

            $datos['estado'] =
                Grupo::ESTADO_BORRADOR;

            $datos['origen'] =
                Grupo::ORIGEN_ADMINISTRACION;

            $datos['inscripciones_abiertas'] = false;
            $datos['fecha_inicio'] = null;
            $datos['fecha_finalizacion'] = null;

            return Grupo::create($datos)->refresh();
        }, 3);
    }


    /*
    |--------------------------------------------------------------------------
    | ACTUALIZAR GRUPO
    |--------------------------------------------------------------------------
    */

    public function actualizar(
        int $grupoId,
        array $datos
    ): Grupo {

        return DB::transaction(function () use (
            $grupoId,
            $datos
        ) {

            $this->bloquearAgenda();

            $grupo = Grupo::query()
                ->lockForUpdate()
                ->findOrFail($grupoId);

            if ($grupo->estaFinalizado()) {

                throw ValidationException::withMessages([
                    'grupo' =>
                    'No se puede modificar un grupo finalizado.',
                ]);
            }

            $camposEditables = [
                'nombre',
                'descripcion',
                'nivel_espanol',
                'cupo_maximo',
                'cupo_minimo',
                'enlace_reunion',
                'observaciones',
            ];

            if ($grupo->esBorrador()) {

                $camposEditables = array_merge(
                    $camposEditables,
                    [
                        'disponibilidad_id',
                        'dia_semana',
                        'hora_inicio',
                        'hora_fin',
                    ]
                );
            }

            $camposNoPermitidos = array_diff(
                array_keys($datos),
                $camposEditables
            );

            if (!empty($camposNoPermitidos)) {

                throw ValidationException::withMessages([
                    'grupo' =>
                    'La modificación contiene campos '
                        . 'que no pueden editarse directamente.',
                ]);
            }

            $datosCompletos = array_replace(
                $grupo->only([
                    'disponibilidad_id',
                    'nombre',
                    'descripcion',
                    'nivel_espanol',
                    'dia_semana',
                    'hora_inicio',
                    'hora_fin',
                    'cupo_maximo',
                    'cupo_minimo',
                    'enlace_reunion',
                    'observaciones',
                ]),
                $datos
            );

            $datosValidados = $this->validar(
                $datosCompletos,
                $grupo->esBorrador()
            );

            if (
                $datosValidados['cupo_maximo']
                < $grupo->cuposOcupados()
            ) {

                throw ValidationException::withMessages([
                    'cupo_maximo' =>
                    'El cupo máximo no puede ser inferior '
                        . 'a la cantidad de lugares ocupados.',
                ]);
            }

            if ($grupo->esBorrador()) {

                $configuracion = $this->configuracion
                    ->obtener();

                $disponibilidad = $this->obtenerDisponibilidad(
                    $datosValidados['disponibilidad_id']
                );

                $this->validarHorario(
                    $datosValidados,
                    $disponibilidad,
                    $configuracion
                );

                $this->validarSuperposicion(
                    $datosValidados,
                    $configuracion->descanso_minutos,
                    $grupo->id
                );

                $grupo->zona_horaria =
                    $configuracion->zona_horaria;
            }

            $grupo->fill($datosValidados);

            if ($grupo->isDirty()) {
                $grupo->save();
            }

            return $grupo->refresh();
        }, 3);
    }


    /*
    |--------------------------------------------------------------------------
    | PASAR GRUPO A FORMACIÓN
    |--------------------------------------------------------------------------
    */

    public function ponerEnFormacion(
        int $grupoId,
        bool $abrirInscripciones = true
    ): Grupo {

        return DB::transaction(function () use (
            $grupoId,
            $abrirInscripciones
        ) {

            $this->bloquearAgenda();

            $grupo = Grupo::query()
                ->lockForUpdate()
                ->findOrFail($grupoId);

            if (!$grupo->esBorrador()) {

                throw ValidationException::withMessages([
                    'estado' =>
                    'Solo un grupo en borrador puede '
                        . 'pasar a formación.',
                ]);
            }

            $configuracion = $this->configuracion
                ->obtener();

            $datos = $grupo->only([
                'dia_semana',
                'hora_inicio',
                'hora_fin',
            ]);

            $disponibilidad = $this->obtenerDisponibilidad(
                $grupo->disponibilidad_id
            );

            $this->validarHorario(
                $datos,
                $disponibilidad,
                $configuracion
            );

            $this->validarSuperposicion(
                $datos,
                $configuracion->descanso_minutos,
                $grupo->id
            );

            $grupo->zona_horaria =
                $configuracion->zona_horaria;

            $grupo->estado =
                Grupo::ESTADO_EN_FORMACION;

            $grupo->inscripciones_abiertas =
                $abrirInscripciones;

            $grupo->save();

            return $grupo->refresh();
        }, 3);
    }


    /*
    |--------------------------------------------------------------------------
    | INSCRIPCIONES
    |--------------------------------------------------------------------------
    */

    public function abrirInscripciones(
        int $grupoId
    ): Grupo {

        return DB::transaction(function () use ($grupoId) {

            $this->bloquearAgenda();

            $grupo = Grupo::query()
                ->lockForUpdate()
                ->findOrFail($grupoId);

            if (
                !$grupo->estaEnFormacion()
                && !$grupo->estaActivo()
            ) {

                throw ValidationException::withMessages([
                    'estado' =>
                    'Solo los grupos activos o en formación '
                        . 'pueden abrir inscripciones.',
                ]);
            }

            if (!$grupo->tieneCupoDisponible()) {

                throw ValidationException::withMessages([
                    'cupo_maximo' =>
                    'El grupo no tiene lugares disponibles.',
                ]);
            }

            $grupo->inscripciones_abiertas = true;
            $grupo->save();

            return $grupo->refresh();
        }, 3);
    }


    public function cerrarInscripciones(
        int $grupoId
    ): Grupo {

        return DB::transaction(function () use ($grupoId) {

            $this->bloquearAgenda();

            $grupo = Grupo::query()
                ->lockForUpdate()
                ->findOrFail($grupoId);

            $grupo->inscripciones_abiertas = false;

            if ($grupo->isDirty()) {
                $grupo->save();
            }

            return $grupo->refresh();
        }, 3);
    }
    /*
    |--------------------------------------------------------------------------
    | ACTIVAR GRUPO
    |--------------------------------------------------------------------------
    */

    public function activar(
        int $grupoId,
        int $usuarioId,
        bool $abrirInscripciones = true
    ): Grupo {

        return DB::transaction(function () use (
            $grupoId,
            $usuarioId,
            $abrirInscripciones
        ) {

            $this->bloquearAgenda();

            $this->validarAdministrador($usuarioId);

            $grupo = Grupo::query()
                ->lockForUpdate()
                ->findOrFail($grupoId);

            if (!$grupo->estaEnFormacion()) {

                throw ValidationException::withMessages([
                    'grupo' => 'Solo pueden activarse grupos en formación.',
                ]);
            }

            $grupo->estado = Grupo::ESTADO_ACTIVO;

            $grupo->fecha_inicio = CarbonImmutable::now(
                $grupo->zona_horaria
            )->toDateString();

            $grupo->inscripciones_abiertas =
                $abrirInscripciones
                && $grupo->tieneCupoDisponible();

            $grupo->save();

            return $grupo->refresh();
        }, 3);
    }


    /*
    |--------------------------------------------------------------------------
    | SUSPENDER GRUPO
    |--------------------------------------------------------------------------
    */

    public function suspender(
        int $grupoId,
        int $usuarioId,
        ?string $motivo = null
    ): Grupo {

        return DB::transaction(function () use (
            $grupoId,
            $usuarioId,
            $motivo
        ) {

            $this->bloquearAgenda();

            $this->validarAdministrador($usuarioId);

            $grupo = Grupo::query()
                ->lockForUpdate()
                ->findOrFail($grupoId);

            if (!$grupo->estaActivo()) {

                throw ValidationException::withMessages([
                    'grupo' => 'Solo pueden suspenderse grupos activos.',
                ]);
            }

            $grupo->estado = Grupo::ESTADO_SUSPENDIDO;

            $grupo->inscripciones_abiertas = false;

            $this->agregarObservacionEstado(
                $grupo,
                'Suspensión',
                $usuarioId,
                $motivo
            );

            $grupo->save();

            return $grupo->refresh();
        }, 3);
    }


    /*
    |--------------------------------------------------------------------------
    | REACTIVAR GRUPO
    |--------------------------------------------------------------------------
    */

    public function reactivar(
        int $grupoId,
        int $usuarioId,
        bool $abrirInscripciones = true,
        ?string $motivo = null
    ): Grupo {

        return DB::transaction(function () use (
            $grupoId,
            $usuarioId,
            $abrirInscripciones,
            $motivo
        ) {

            $this->bloquearAgenda();

            $this->validarAdministrador($usuarioId);

            $grupo = Grupo::query()
                ->lockForUpdate()
                ->findOrFail($grupoId);

            if (!$grupo->estaSuspendido()) {

                throw ValidationException::withMessages([
                    'grupo' => 'Solo pueden reactivarse grupos suspendidos.',
                ]);
            }

            $grupo->estado = Grupo::ESTADO_ACTIVO;

            $grupo->inscripciones_abiertas =
                $abrirInscripciones
                && $grupo->tieneCupoDisponible();

            $this->agregarObservacionEstado(
                $grupo,
                'Reactivación',
                $usuarioId,
                $motivo
            );

            $grupo->save();

            return $grupo->refresh();
        }, 3);
    }


    /*
    |--------------------------------------------------------------------------
    | FINALIZAR GRUPO
    |--------------------------------------------------------------------------
    */

    public function finalizar(
        int $grupoId,
        int $usuarioId,
        ?string $motivo = null
    ): Grupo {

        return DB::transaction(function () use (
            $grupoId,
            $usuarioId,
            $motivo
        ) {

            $this->bloquearAgenda();

            $this->validarAdministrador($usuarioId);

            $grupo = Grupo::query()
                ->lockForUpdate()
                ->findOrFail($grupoId);

            if ($grupo->estaFinalizado()) {

                return $grupo->refresh();
            }

            $ahora = CarbonImmutable::now('UTC')
                ->setMicrosecond(0);

            /*
             * Finalizar todas las pertenencias vigentes,
             * incluyendo aquellas en período de gracia.
             */

            $pertenencias = GrupoEstudiante::query()
                ->delGrupo($grupo->id)
                ->vigentes()
                ->lockForUpdate()
                ->get();

            foreach ($pertenencias as $pertenencia) {

                $pertenencia->estado =
                    GrupoEstudiante::ESTADO_FINALIZADO;

                $pertenencia->fecha_egreso = $ahora;

                $pertenencia->motivo_egreso =
                    GrupoEstudiante::MOTIVO_GRUPO_FINALIZADO;

                $pertenencia->desvinculado_por = $usuarioId;

                $pertenencia->save();
            }

            /*
             * Finalizar el grupo.
             */

            $grupo->estado = Grupo::ESTADO_FINALIZADO;

            $grupo->inscripciones_abiertas = false;

            $grupo->fecha_finalizacion = $ahora
                ->setTimezone($grupo->zona_horaria)
                ->toDateString();

            $this->agregarObservacionEstado(
                $grupo,
                'Finalización',
                $usuarioId,
                $motivo
            );

            $grupo->save();

            return $grupo->refresh();
        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | RESUMEN DEL GRUPO
    |--------------------------------------------------------------------------
    */

    public function resumen(
        int $grupoId
    ): array {

        $grupo = $this->obtener($grupoId);

        return [
            'id' => $grupo->id,
            'uuid' => $grupo->uuid,
            'nombre' => $grupo->nombre,
            'estado' => $grupo->estado,
            'nivel_espanol' => $grupo->nivel_espanol,
            'dia_semana' => $grupo->dia_semana,
            'dia' => $grupo->nombreDia(),
            'horario' => $grupo->horarioFormateado(),
            'zona_horaria' => $grupo->zona_horaria,
            'cupo_minimo' => $grupo->cupo_minimo,
            'cupo_maximo' => $grupo->cupo_maximo,
            'estudiantes_activos' =>
            $grupo->integrantes_activos_count,
            'estudiantes_en_gracia' =>
            $grupo->integrantes_en_gracia_count,
            'cupos_ocupados' =>
            $grupo->integrantes_vigentes_count,
            'cupos_disponibles' => max(
                0,
                $grupo->cupo_maximo
                    - $grupo->integrantes_vigentes_count
            ),
            'alcanzo_cupo_minimo' =>
            $grupo->integrantes_activos_count
                >= $grupo->cupo_minimo,
            'inscripciones_abiertas' =>
            $grupo->inscripciones_abiertas,
            'puede_recibir_estudiantes' =>
            $grupo->puedeRecibirEstudiantes(),
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDACIÓN DE DATOS
    |--------------------------------------------------------------------------
    */

    public function validar(
        array $datos,
        bool $requiereDisponibilidad = true
    ): array {

        foreach (['hora_inicio', 'hora_fin'] as $campo) {

            if (
                isset($datos[$campo])
                && is_string($datos[$campo])
            ) {

                $datos[$campo] = trim($datos[$campo]);

                if (preg_match(
                    '/^\d{2}:\d{2}$/D',
                    $datos[$campo]
                )) {
                    $datos[$campo] .= ':00';
                }
            }
        }

        $datos = Validator::make(
            $datos,
            [
                'disponibilidad_id' => [
                    $requiereDisponibilidad
                        ? 'required'
                        : 'nullable',
                    'integer',
                    'exists:disponibilidades,id',
                ],

                'nombre' => [
                    'required',
                    'string',
                    'max:100',
                ],

                'descripcion' => [
                    'nullable',
                    'string',
                    'max:10000',
                ],

                'nivel_espanol' => [
                    'nullable',
                    Rule::in(
                        Estudiante::NIVELES_ESPANOL
                    ),
                ],

                'dia_semana' => [
                    'required',
                    'integer',
                    'between:1,7',
                ],

                'hora_inicio' => [
                    'required',
                    'date_format:H:i:s',
                    'regex:/^\d{2}:\d{2}:00$/D',
                ],

                'hora_fin' => [
                    'required',
                    'date_format:H:i:s',
                    'regex:/^\d{2}:\d{2}:00$/D',
                    'after:hora_inicio',
                ],

                'cupo_maximo' => [
                    'required',
                    'integer',
                    'between:1,100',
                ],

                'cupo_minimo' => [
                    'required',
                    'integer',
                    'min:1',
                    'lte:cupo_maximo',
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
            ]
        )->validate();

        $datos['dia_semana'] =
            (int) $datos['dia_semana'];

        $datos['cupo_maximo'] =
            (int) $datos['cupo_maximo'];

        $datos['cupo_minimo'] =
            (int) $datos['cupo_minimo'];

        $this->configuracion->validarCuposGrupo(
            $datos['cupo_minimo'],
            $datos['cupo_maximo']
        );

        return $datos;
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDACIÓN DE DISPONIBILIDAD
    |--------------------------------------------------------------------------
    */

    private function obtenerDisponibilidad(
        ?int $disponibilidadId
    ): Disponibilidad {

        $disponibilidad = Disponibilidad::query()
            ->find($disponibilidadId);

        if (
            $disponibilidad === null
            || !$disponibilidad->estaActiva()
            || !$disponibilidad->esGrupal()
        ) {

            throw ValidationException::withMessages([
                'disponibilidad_id' =>
                'Debe seleccionar una disponibilidad '
                    . 'grupal activa.',
            ]);
        }

        return $disponibilidad;
    }


    private function validarHorario(
        array $datos,
        Disponibilidad $disponibilidad,
        ConfiguracionAcademica $configuracion
    ): void {

        if (
            (int) $datos['dia_semana']
            !== $disponibilidad->dia_semana
        ) {

            throw ValidationException::withMessages([
                'dia_semana' =>
                'El día del grupo debe coincidir '
                    . 'con la disponibilidad seleccionada.',
            ]);
        }

        if (
            $datos['hora_inicio']
            < $disponibilidad->hora_inicio
            || $datos['hora_fin']
            > $disponibilidad->hora_fin
        ) {

            throw ValidationException::withMessages([
                'hora_inicio' =>
                'El horario del grupo debe estar '
                    . 'dentro de la disponibilidad grupal.',
            ]);
        }

        $duracion = $this->horaAMinutos(
            $datos['hora_fin']
        ) - $this->horaAMinutos(
            $datos['hora_inicio']
        );

        if (
            $duracion
            !== $configuracion->duracion_grupal_minutos
        ) {

            throw ValidationException::withMessages([
                'hora_fin' =>
                'La duración del grupo debe ser de '
                    . $configuracion->duracion_grupal_minutos
                    . ' minutos.',
            ]);
        }
    }


    /*
    |--------------------------------------------------------------------------
    | CONTROL DE SUPERPOSICIONES
    |--------------------------------------------------------------------------
    */

    private function validarSuperposicion(
        array $datos,
        int $descansoMinutos,
        ?int $excluirId = null
    ): void {

        $query = Grupo::query()
            ->whereIn('estado', [
                Grupo::ESTADO_EN_FORMACION,
                Grupo::ESTADO_ACTIVO,
                Grupo::ESTADO_SUSPENDIDO,
            ]);

        if ($excluirId !== null) {

            $query->where(
                'id',
                '<>',
                $excluirId
            );
        }

        $zona = $this->configuracion->zonaHoraria();

        $grupos = $query->get();

        // Se rechazan zonas horarias diferentes hasta
        // implementar la migración de horarios recurrentes.

        if ($grupos->contains(
            fn(Grupo $grupo) =>
            $grupo->zona_horaria !== $zona
        )) {

            throw ValidationException::withMessages([
                'zona_horaria' =>
                'Existen grupos con otra zona horaria. '
                    . 'Debe revisar la agenda antes de continuar.',
            ]);
        }

        $inicio = (
            ((int) $datos['dia_semana'] - 1) * 1440
        ) + $this->horaAMinutos(
            $datos['hora_inicio']
        );

        $fin = (
            ((int) $datos['dia_semana'] - 1) * 1440
        ) + $this->horaAMinutos(
            $datos['hora_fin']
        ) + $descansoMinutos;

        foreach ($grupos as $grupo) {

            $inicioExistente = (
                ($grupo->dia_semana - 1) * 1440
            ) + $this->horaAMinutos(
                $grupo->hora_inicio
            );

            $finExistente = (
                ($grupo->dia_semana - 1) * 1440
            ) + $this->horaAMinutos(
                $grupo->hora_fin
            ) + $descansoMinutos;

            // Se consideran también los límites
            // entre el domingo y el lunes.

            foreach ([-10080, 0, 10080] as $desplazamiento) {

                if (
                    $inicio < $finExistente + $desplazamiento
                    && $fin > $inicioExistente + $desplazamiento
                ) {

                    throw ValidationException::withMessages([
                        'hora_inicio' =>
                        'El horario se superpone con el grupo '
                            . $grupo->nombre
                            . ' o con su período de descanso.',
                    ]);
                }
            }
        }
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDACIÓN DE ESTADOS
    |--------------------------------------------------------------------------
    */

    private function validarEstado(
        string $estado
    ): void {

        if (!in_array(
            $estado,
            [
                Grupo::ESTADO_BORRADOR,
                Grupo::ESTADO_EN_FORMACION,
                Grupo::ESTADO_ACTIVO,
                Grupo::ESTADO_SUSPENDIDO,
                Grupo::ESTADO_FINALIZADO,
            ],
            true
        )) {

            throw ValidationException::withMessages([
                'estado' =>
                'El estado del grupo no es válido.',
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
                'usuario' => 'El usuario no está autorizado para gestionar grupos.',
            ]);
        }
    }


    /*
    |--------------------------------------------------------------------------
    | REGISTRAR CAMBIOS DE ESTADO
    |--------------------------------------------------------------------------
    */

    private function agregarObservacionEstado(
        Grupo $grupo,
        string $accion,
        int $usuarioId,
        ?string $motivo = null
    ): void {

        $fecha = CarbonImmutable::now(
            $grupo->zona_horaria
        )->format('d/m/Y H:i:s');

        $registro = sprintf(
            '[%s] %s — Usuario ID: %d',
            $fecha,
            $accion,
            $usuarioId
        );

        if (
            $motivo !== null
            && trim($motivo) !== ''
        ) {

            $registro .= ' — Motivo: ' . trim($motivo);
        }

        $observaciones = trim(
            (string) $grupo->observaciones
        );

        $grupo->observaciones = $observaciones === ''
            ? $registro
            : $observaciones . "\n\n" . $registro;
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


    /*
    |--------------------------------------------------------------------------
    | UTILIDADES HORARIAS
    |--------------------------------------------------------------------------
    */

    private function horaAMinutos(
        string $hora
    ): int {

        $partes = explode(':', $hora);

        return ((int) $partes[0] * 60)
            + (int) $partes[1];
    }
}
