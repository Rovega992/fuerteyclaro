<?php

namespace App\Services\Academico;

use App\Models\ConfiguracionAcademica;
use App\Models\Disponibilidad;
use App\Models\Estudiante;
use App\Models\Grupo;
use App\Models\GrupoEstudiante;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class InscripcionGrupalService
{
    public function __construct(
        private readonly ConfiguracionAcademicaService $configuracion,
        private readonly GrupoService $grupos,
        private readonly GrupoEstudianteService $integrantes
    ) {
    }


    /*
    |--------------------------------------------------------------------------
    | OBTENER OPCIONES DE INSCRIPCIÓN
    |--------------------------------------------------------------------------
    */

    public function obtenerOpciones(
        int $estudianteId
    ): array {

        $estudiante = Estudiante::query()
            ->findOrFail($estudianteId);

        $resumen = $this->integrantes
            ->resumenEstudiante($estudiante->id);

        if (!$resumen['puede_seleccionar_grupo']) {

            return [
                'puede_inscribirse' => false,
                'grupos_existentes' => [],
                'horarios_disponibles' => [],
                'resumen_estudiante' => $resumen,
            ];
        }

        return [
            'puede_inscribirse' => true,

            'grupos_existentes' => $this->grupos
                ->obtenerConInscripcionesAbiertas(),

            'horarios_disponibles' =>
                $this->obtenerHorariosDisponibles(),

            'resumen_estudiante' => $resumen,
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | OBTENER HORARIOS GRUPALES DISPONIBLES
    |--------------------------------------------------------------------------
    */

    public function obtenerHorariosDisponibles(): array
    {
        $duracion = $this->configuracion
            ->duracionGrupal();

        $descanso = $this->configuracion
            ->descansoMinutos();

        $zonaHoraria = $this->configuracion
            ->zonaHoraria();

        $disponibilidades = Disponibilidad::query()
            ->activas()
            ->where('modalidad', 'grupal')
            ->ordenadas()
            ->get();

        $grupos = Grupo::query()
            ->whereIn('estado', [
                Grupo::ESTADO_EN_FORMACION,
                Grupo::ESTADO_ACTIVO,
                Grupo::ESTADO_SUSPENDIDO,
            ])
            ->get();

        $horarios = [];

        foreach ($disponibilidades as $disponibilidad) {

            $inicioFranja = $this->horaAMinutos(
                $disponibilidad->hora_inicio
            );

            $finFranja = $this->horaAMinutos(
                $disponibilidad->hora_fin
            );

            $inicio = $inicioFranja;

            while ($inicio + $duracion <= $finFranja) {

                $fin = $inicio + $duracion;

                if (
                    $this->horarioDisponible(
                        $disponibilidad->dia_semana,
                        $inicio,
                        $fin,
                        $descanso,
                        $zonaHoraria,
                        $grupos
                    )
                ) {

                    $horarios[] = [
                        'disponibilidad_id' =>
                            $disponibilidad->id,

                        'dia_semana' =>
                            $disponibilidad->dia_semana,

                        'hora_inicio' =>
                            $this->minutosAHora($inicio),

                        'hora_fin' =>
                            $this->minutosAHora($fin),

                        'duracion_minutos' => $duracion,

                        'descanso_minutos' => $descanso,

                        'zona_horaria' => $zonaHoraria,

                        'cupo_maximo' => $this->configuracion
                            ->cupoMaximoGrupal(),

                        'cupo_minimo' => $this->configuracion
                            ->cupoMinimoGrupal(),

                        'nivel_espanol' => null,
                    ];
                }

                $inicio += $duracion + $descanso;
            }
        }

        return $horarios;
    }


    /*
    |--------------------------------------------------------------------------
    | INSCRIBIRSE EN UN GRUPO EXISTENTE
    |--------------------------------------------------------------------------
    */

    public function inscribirseEnGrupo(
        int $estudianteId,
        int $grupoId
    ): GrupoEstudiante {

        return $this->integrantes->seleccionarGrupo(
            $estudianteId,
            $grupoId
        );
    }


    /*
    |--------------------------------------------------------------------------
    | CREAR GRUPO AUTOMÁTICO E INSCRIBIR ESTUDIANTE
    |--------------------------------------------------------------------------
    */

    public function inscribirseEnHorario(
        int $estudianteId,
        int $disponibilidadId,
        string $horaInicio
    ): GrupoEstudiante {

        $horaInicio = trim($horaInicio);

        if (preg_match('/^\d{2}:\d{2}$/D', $horaInicio)) {

            $horaInicio .= ':00';
        }

        Validator::make(
            ['hora_inicio' => $horaInicio],
            [
                'hora_inicio' => [
                    'required',
                    'date_format:H:i:s',
                    'regex:/^\d{2}:\d{2}:00$/D',
                ],
            ]
        )->validate();

        return DB::transaction(function () use (
            $estudianteId,
            $disponibilidadId,
            $horaInicio
        ) {

            $this->bloquearAgenda();

            $estudiante = Estudiante::query()
                ->lockForUpdate()
                ->findOrFail($estudianteId);

            if (!$estudiante->tieneAccesoAcademico()) {

                throw ValidationException::withMessages([
                    'estudiante' =>
                        'El estudiante no tiene acceso académico.',
                ]);
            }

            if (!$estudiante->tieneMembresiaVigente()) {

                throw ValidationException::withMessages([
                    'membresia' =>
                        'El estudiante no tiene una membresía vigente.',
                ]);
            }

            $disponibilidad = Disponibilidad::query()
                ->lockForUpdate()
                ->findOrFail($disponibilidadId);

            $pertenenciaActual = GrupoEstudiante::query()
                ->delEstudiante($estudiante->id)
                ->vigentes()
                ->lockForUpdate()
                ->first();

            /*
             * Evitar duplicados ante solicitudes repetidas
             * sobre el mismo horario.
             */

            if ($pertenenciaActual !== null) {

                $grupoActual = Grupo::query()
                    ->lockForUpdate()
                    ->findOrFail(
                        $pertenenciaActual->grupo_id
                    );

                if (
                    $pertenenciaActual->estaActivo()
                    && $grupoActual->disponibilidad_id
                        === $disponibilidadId
                    && $grupoActual->hora_inicio
                        === $horaInicio
                ) {

                    return $pertenenciaActual->refresh();
                }

                throw ValidationException::withMessages([
                    'grupo' =>
                        'El estudiante ya pertenece a un grupo.',
                ]);
            }

            /*
             * Los estudiantes con historial grupal
             * requieren una reasignación administrativa.
             */

            $historial = GrupoEstudiante::query()
                ->delEstudiante($estudiante->id)
                ->lockForUpdate()
                ->first();

            if ($historial !== null) {

                throw ValidationException::withMessages([
                    'grupo' =>
                        'El estudiante ya tuvo un grupo asignado. '
                        . 'Debe comunicarse con la administración.',
                ]);
            }

            if (
                !$disponibilidad->activo
                || $disponibilidad->modalidad !== 'grupal'
            ) {

                throw ValidationException::withMessages([
                    'disponibilidad' =>
                        'La disponibilidad grupal no está habilitada.',
                ]);
            }

            /*
             * Si otro estudiante creó el grupo mientras
             * se realizaba la solicitud, utilizar el grupo
             * existente en lugar de generar otro.
             */

            $grupoExistente = Grupo::query()
                ->where(
                    'dia_semana',
                    $disponibilidad->dia_semana
                )
                ->where('hora_inicio', $horaInicio)
                ->where(
                    'zona_horaria',
                    $this->configuracion->zonaHoraria()
                )
                ->whereIn('estado', [
                    Grupo::ESTADO_EN_FORMACION,
                    Grupo::ESTADO_ACTIVO,
                    Grupo::ESTADO_SUSPENDIDO,
                ])
                ->lockForUpdate()
                ->first();

            if ($grupoExistente !== null) {

                return $this->integrantes
                    ->seleccionarGrupo(
                        $estudiante->id,
                        $grupoExistente->id
                    );
            }

            /*
             * Volver a comprobar que el horario
             * continúa disponible.
             */

            $horario = collect(
                $this->obtenerHorariosDisponibles()
            )->first(
                fn (array $opcion) =>
                    $opcion['disponibilidad_id']
                        === $disponibilidadId
                    && $opcion['hora_inicio']
                        === $horaInicio
            );

            if ($horario === null) {

                throw ValidationException::withMessages([
                    'horario' =>
                        'El horario seleccionado ya no está disponible.',
                ]);
            }

            /*
             * Crear el grupo sin nivel de español.
             * La profesora lo determinará posteriormente.
             */

            $grupo = $this->grupos->crear([
                'disponibilidad_id' => $disponibilidad->id,

                'nombre' => $this->generarNombreGrupo(
                    $horario['dia_semana'],
                    $horario['hora_inicio']
                ),

                'nivel_espanol' => null,

                'dia_semana' => $horario['dia_semana'],

                'hora_inicio' => $horario['hora_inicio'],

                'hora_fin' => $horario['hora_fin'],

                'cupo_maximo' => $horario['cupo_maximo'],

                'cupo_minimo' => $horario['cupo_minimo'],
            ]);

            $grupo->origen = 'automatico';

            $grupo->save();

            $grupo = $this->grupos->ponerEnFormacion(
                $grupo->id,
                true
            );

            /*
             * Si la inscripción falla, también se
             * revierte la creación del grupo.
             */

            return $this->integrantes->seleccionarGrupo(
                $estudiante->id,
                $grupo->id
            );

        }, 3);
    }


    /*
    |--------------------------------------------------------------------------
    | CONTROL DE SUPERPOSICIONES
    |--------------------------------------------------------------------------
    */

    private function horarioDisponible(
        int $diaSemana,
        int $inicio,
        int $fin,
        int $descanso,
        string $zonaHoraria,
        iterable $grupos
    ): bool {

        $minutosSemana = 10080;

        $inicioPropuesto =
            (($diaSemana - 1) * 1440) + $inicio;

        $finPropuesto =
            (($diaSemana - 1) * 1440) + $fin;

        foreach ($grupos as $grupo) {

            /*
             * Evitar comparaciones incorrectas entre
             * grupos con diferentes zonas horarias.
             */

            if ($grupo->zona_horaria !== $zonaHoraria) {

                return false;
            }

            $inicioGrupo =
                (($grupo->dia_semana - 1) * 1440)
                + $this->horaAMinutos(
                    $grupo->hora_inicio
                );

            $finGrupo =
                (($grupo->dia_semana - 1) * 1440)
                + $this->horaAMinutos(
                    $grupo->hora_fin
                );

            /*
             * Contemplar también los límites
             * entre domingo y lunes.
             */

            foreach ([
                -$minutosSemana,
                0,
                $minutosSemana,
            ] as $desplazamiento) {

                $inicioExistente =
                    $inicioGrupo + $desplazamiento;

                $finExistente =
                    $finGrupo + $desplazamiento;

                if (
                    $inicioPropuesto
                        < $finExistente + $descanso

                    && $finPropuesto + $descanso
                        > $inicioExistente
                ) {

                    return false;
                }
            }
        }

        return true;
    }


    /*
    |--------------------------------------------------------------------------
    | GENERAR NOMBRE PROVISIONAL
    |--------------------------------------------------------------------------
    */

    private function generarNombreGrupo(
        int $diaSemana,
        string $horaInicio
    ): string {

        $dias = [
            1 => 'Lunes',
            2 => 'Martes',
            3 => 'Miércoles',
            4 => 'Jueves',
            5 => 'Viernes',
            6 => 'Sábado',
            7 => 'Domingo',
        ];

        return sprintf(
            'Conversación — %s %s',
            $dias[$diaSemana],
            substr($horaInicio, 0, 5)
        );
    }


    /*
    |--------------------------------------------------------------------------
    | CONVERSIÓN DE HORARIOS
    |--------------------------------------------------------------------------
    */

    private function horaAMinutos(
        string $hora
    ): int {

        $partes = explode(':', $hora);

        return ((int) $partes[0] * 60)
            + (int) $partes[1];
    }


    private function minutosAHora(
        int $minutos
    ): string {

        return sprintf(
            '%02d:%02d:00',
            intdiv($minutos, 60),
            $minutos % 60
        );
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