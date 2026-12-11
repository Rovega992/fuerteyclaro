<?php

namespace App\Services\Academico;

use App\Models\BloqueoAgenda;
use App\Models\ConfiguracionAcademica;
use App\Models\Disponibilidad;
use App\Models\Encuentro;
use App\Models\Grupo;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class AgendaService
{
    public function __construct(
        private readonly ConfiguracionAcademicaService $configuracion
    ) {
    }


    /*
    |--------------------------------------------------------------------------
    | CONSULTAR ENCUENTROS
    |--------------------------------------------------------------------------
    */

    public function obtenerEncuentros(
        CarbonInterface $inicio,
        CarbonInterface $fin,
        bool $soloProgramados = false
    ): Collection {

        $inicio = $this->normalizarFecha($inicio);

        $fin = $this->normalizarFecha($fin);

        $this->validarIntervalo($inicio, $fin);

        $query = Encuentro::query()
            ->with(['grupo', 'disponibilidad'])
            ->where('inicio_at', '<', $fin)
            ->where('fin_at', '>', $inicio);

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
    | CONSULTAR AGENDA DE UN DÍA
    |--------------------------------------------------------------------------
    */

    public function obtenerAgendaDia(
        string $fecha
    ): array {

        $zonaHoraria = $this->configuracion
            ->zonaHoraria();

        $inicio = $this->interpretarFechaLocal(
            $fecha . ' 00:00:00'
        );

        $fin = $inicio
            ->setTimezone($zonaHoraria)
            ->addDay()
            ->startOfDay()
            ->utc();

        $diaSemana = $inicio
            ->setTimezone($zonaHoraria)
            ->dayOfWeekIso;

        return [
            'fecha' => $fecha,

            'dia_semana' => $diaSemana,

            'zona_horaria' => $zonaHoraria,

            'inicio_at' => $inicio,

            'fin_at' => $fin,

            'disponibilidades' => Disponibilidad::query()
                ->activas()
                ->where('dia_semana', $diaSemana)
                ->orderBy('hora_inicio')
                ->get(),

            'encuentros' => $this->obtenerEncuentros(
                $inicio,
                $fin
            ),

            'bloqueos' => BloqueoAgenda::query()
                ->where('activo', true)
                ->where('inicio_at', '<', $fin)
                ->where('fin_at', '>', $inicio)
                ->orderBy('inicio_at')
                ->get(),
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | CONTROL GENERAL DE HORARIOS
    |--------------------------------------------------------------------------
    */

    public function obtenerConflictos(
        CarbonInterface $inicio,
        CarbonInterface $fin,
        ?int $descansoMinutos = null,
        ?int $excluirEncuentroId = null,
        ?int $excluirGrupoId = null
    ): array {

        $inicio = $this->normalizarFecha($inicio);

        $fin = $this->normalizarFecha($fin);

        $this->validarIntervalo($inicio, $fin);

        $descansoMinutos ??= $this->configuracion
            ->descansoMinutos();

        if ($descansoMinutos < 0) {

            throw ValidationException::withMessages([
                'descanso' =>
                    'El descanso no puede ser negativo.',
            ]);
        }

        $encuentros = $this->obtenerEncuentrosEnConflicto(
            $inicio,
            $fin,
            $descansoMinutos,
            $excluirEncuentroId
        );

        $bloqueos = BloqueoAgenda::query()
            ->where('activo', true)
            ->where('inicio_at', '<', $fin)
            ->where('fin_at', '>', $inicio)
            ->orderBy('inicio_at')
            ->get();

        $grupos = $this->obtenerGruposEnConflicto(
            $inicio,
            $fin,
            $descansoMinutos,
            $excluirGrupoId
        );

        return [
            'disponible' =>
                $encuentros->isEmpty()
                && $bloqueos->isEmpty()
                && empty($grupos),

            'encuentros' => $encuentros,

            'bloqueos' => $bloqueos,

            'grupos' => $grupos,
        ];
    }


    public function estaDisponible(
        CarbonInterface $inicio,
        CarbonInterface $fin,
        ?int $descansoMinutos = null,
        ?int $excluirEncuentroId = null,
        ?int $excluirGrupoId = null
    ): bool {

        return $this->obtenerConflictos(
            $inicio,
            $fin,
            $descansoMinutos,
            $excluirEncuentroId,
            $excluirGrupoId
        )['disponible'];
    }


    public function validarHorarioDisponible(
        CarbonInterface $inicio,
        CarbonInterface $fin,
        ?int $descansoMinutos = null,
        ?int $excluirEncuentroId = null,
        ?int $excluirGrupoId = null
    ): void {

        $conflictos = $this->obtenerConflictos(
            $inicio,
            $fin,
            $descansoMinutos,
            $excluirEncuentroId,
            $excluirGrupoId
        );

        if ($conflictos['disponible']) {

            return;
        }

        if ($conflictos['bloqueos']->isNotEmpty()) {

            throw ValidationException::withMessages([
                'horario' =>
                    'El horario coincide con un bloqueo de agenda.',
            ]);
        }

        if ($conflictos['encuentros']->isNotEmpty()) {

            throw ValidationException::withMessages([
                'horario' =>
                    'El horario se superpone con otro encuentro '
                    . 'o con su período de descanso.',
            ]);
        }

        throw ValidationException::withMessages([
            'horario' =>
                'El horario coincide con un compromiso grupal '
                . 'o con su período de descanso.',
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | CONTROL DE ENCUENTROS CONCRETOS
    |--------------------------------------------------------------------------
    */

    private function obtenerEncuentrosEnConflicto(
        CarbonImmutable $inicio,
        CarbonImmutable $fin,
        int $descansoMinutos,
        ?int $excluirEncuentroId = null
    ): Collection {

        $query = Encuentro::query()
            ->where('estado', 'programado')
            ->where(
                'inicio_at',
                '<',
                $fin->addMinutes($descansoMinutos)
            )
            ->whereRaw(
                'DATE_ADD(fin_at, INTERVAL descanso_minutos MINUTE) > ?',
                [$inicio->format('Y-m-d H:i:s')]
            );

        if ($excluirEncuentroId !== null) {

            $query->where(
                'id',
                '!=',
                $excluirEncuentroId
            );
        }

        return $query
            ->orderBy('inicio_at')
            ->get();
    }


    /*
    |--------------------------------------------------------------------------
    | CONTROL DE COMPROMISOS GRUPALES SEMANALES
    |--------------------------------------------------------------------------
    */

    private function obtenerGruposEnConflicto(
        CarbonImmutable $inicio,
        CarbonImmutable $fin,
        int $descansoMinutos,
        ?int $excluirGrupoId = null
    ): array {

        $query = Grupo::query()
            ->whereIn('estado', [
                Grupo::ESTADO_EN_FORMACION,
                Grupo::ESTADO_ACTIVO,
                Grupo::ESTADO_SUSPENDIDO,
            ]);

        if ($excluirGrupoId !== null) {

            $query->where(
                'id',
                '!=',
                $excluirGrupoId
            );
        }

        $grupos = $query->get();

        $conflictos = [];

        foreach ($grupos as $grupo) {

            $zonaHoraria = $grupo->zona_horaria;

            $inicioLocal = $inicio
                ->subMinutes($descansoMinutos)
                ->setTimezone($zonaHoraria)
                ->startOfDay();

            $finLocal = $fin
                ->addMinutes($descansoMinutos)
                ->setTimezone($zonaHoraria)
                ->startOfDay();

            $fecha = $inicioLocal;

            while ($fecha->lessThanOrEqualTo($finLocal)) {

                if (
                    $fecha->dayOfWeekIso
                    !== (int) $grupo->dia_semana
                ) {

                    $fecha = $fecha->addDay();

                    continue;
                }

                $inicioGrupo = CarbonImmutable::createFromFormat(
                    '!Y-m-d H:i:s',
                    $fecha->toDateString()
                        . ' '
                        . $grupo->hora_inicio,
                    $zonaHoraria
                )->utc();

                $finGrupo = CarbonImmutable::createFromFormat(
                    '!Y-m-d H:i:s',
                    $fecha->toDateString()
                        . ' '
                        . $grupo->hora_fin,
                    $zonaHoraria
                )->utc();

                if (
                    $inicio->lessThan(
                        $finGrupo->addMinutes(
                            $descansoMinutos
                        )
                    )

                    && $fin->addMinutes(
                        $descansoMinutos
                    )->greaterThan($inicioGrupo)
                ) {

                    $conflictos[] = [
                        'grupo_id' => $grupo->id,

                        'nombre' => $grupo->nombre,

                        'estado' => $grupo->estado,

                        'inicio_at' => $inicioGrupo,

                        'fin_at' => $finGrupo,

                        'zona_horaria' => $zonaHoraria,
                    ];
                }

                $fecha = $fecha->addDay();
            }
        }

        return $conflictos;
    }


    /*
    |--------------------------------------------------------------------------
    | CONTROL DE DISPONIBILIDAD SEMANAL
    |--------------------------------------------------------------------------
    */

    public function obtenerDisponibilidadParaHorario(
        CarbonInterface $inicio,
        CarbonInterface $fin,
        string $modalidad
    ): ?Disponibilidad {

        $this->validarModalidad($modalidad);

        $inicio = $this->normalizarFecha($inicio);

        $fin = $this->normalizarFecha($fin);

        $this->validarIntervalo($inicio, $fin);

        $zonaHoraria = $this->configuracion
            ->zonaHoraria();

        $inicioLocal = $inicio
            ->setTimezone($zonaHoraria);

        $finLocal = $fin
            ->setTimezone($zonaHoraria);

        if (!$inicioLocal->isSameDay($finLocal)) {

            return null;
        }

        return Disponibilidad::query()
            ->activas()
            ->where(
                'dia_semana',
                $inicioLocal->dayOfWeekIso
            )
            ->where('modalidad', $modalidad)
            ->where(
                'hora_inicio',
                '<=',
                $inicioLocal->format('H:i:s')
            )
            ->where(
                'hora_fin',
                '>=',
                $finLocal->format('H:i:s')
            )
            ->first();
    }


    public function validarDisponibilidadSemanal(
        CarbonInterface $inicio,
        CarbonInterface $fin,
        string $modalidad
    ): Disponibilidad {

        $disponibilidad =
            $this->obtenerDisponibilidadParaHorario(
                $inicio,
                $fin,
                $modalidad
            );

        if ($disponibilidad === null) {

            throw ValidationException::withMessages([
                'disponibilidad' =>
                    'El horario no pertenece a una disponibilidad '
                    . 'habilitada para esta modalidad.',
            ]);
        }

        return $disponibilidad;
    }


    /*
    |--------------------------------------------------------------------------
    | GENERAR HORARIOS INDIVIDUALES DISPONIBLES
    |--------------------------------------------------------------------------
    */

    public function obtenerHorariosIndividuales(
        string $fecha
    ): array {

        $zonaHoraria = $this->configuracion
            ->zonaHoraria();

        $duracion = $this->configuracion
            ->duracionIndividual();

        $descanso = $this->configuracion
            ->descansoMinutos();

        $fechaLocal = $this->interpretarFechaLocal(
            $fecha . ' 00:00:00'
        )->setTimezone($zonaHoraria);

        $ahora = CarbonImmutable::now('UTC');

        $disponibilidades = Disponibilidad::query()
            ->activas()
            ->where(
                'dia_semana',
                $fechaLocal->dayOfWeekIso
            )
            ->where('modalidad', 'individual')
            ->orderBy('hora_inicio')
            ->get();

        $horarios = [];

        foreach ($disponibilidades as $disponibilidad) {

            $inicio = $this->interpretarFechaLocal(
                $fecha . ' ' . $disponibilidad->hora_inicio
            );

            $finFranja = $this->interpretarFechaLocal(
                $fecha . ' ' . $disponibilidad->hora_fin
            );

            while (
                $inicio->addMinutes($duracion)
                    ->lessThanOrEqualTo($finFranja)
            ) {

                $fin = $inicio->addMinutes($duracion);

                if (
                    $inicio->greaterThan($ahora)

                    && $this->estaDisponible(
                        $inicio,
                        $fin,
                        $descanso
                    )
                ) {

                    $horarios[] = [
                        'disponibilidad_id' =>
                            $disponibilidad->id,

                        'fecha' => $fecha,

                        'inicio_at' => $inicio,

                        'fin_at' => $fin,

                        'hora_inicio' => $inicio
                            ->setTimezone($zonaHoraria)
                            ->format('H:i:s'),

                        'hora_fin' => $fin
                            ->setTimezone($zonaHoraria)
                            ->format('H:i:s'),

                        'duracion_minutos' => $duracion,

                        'descanso_minutos' => $descanso,

                        'zona_horaria' => $zonaHoraria,
                    ];
                }

                $inicio = $inicio->addMinutes(
                    $duracion + $descanso
                );
            }
        }

        return $horarios;
    }


    /*
    |--------------------------------------------------------------------------
    | FECHAS Y ZONAS HORARIAS
    |--------------------------------------------------------------------------
    */

    public function interpretarFechaLocal(
        string $fecha
    ): CarbonImmutable {

        $fecha = trim($fecha);

        $fecha = str_replace('T', ' ', $fecha);

        if (
            preg_match(
                '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/D',
                $fecha
            )
        ) {

            $fecha .= ':00';
        }

        $zonaHoraria = $this->configuracion
            ->zonaHoraria();

        try {

            $resultado = CarbonImmutable::createFromFormat(
                '!Y-m-d H:i:s',
                $fecha,
                $zonaHoraria
            );

            if (
                !$resultado

                || $resultado->format('Y-m-d H:i:s')
                    !== $fecha
            ) {

                throw new \InvalidArgumentException();
            }

        } catch (\Exception $exception) {

            throw ValidationException::withMessages([
                'fecha' =>
                    'La fecha o la hora indicada no es válida.',
            ]);
        }

        return $resultado->utc();
    }


    private function normalizarFecha(
        CarbonInterface $fecha
    ): CarbonImmutable {

        return CarbonImmutable::instance($fecha)
            ->utc()
            ->setMicrosecond(0);
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDACIONES
    |--------------------------------------------------------------------------
    */

    private function validarIntervalo(
        CarbonInterface $inicio,
        CarbonInterface $fin
    ): void {

        if ($fin->lessThanOrEqualTo($inicio)) {

            throw ValidationException::withMessages([
                'horario' =>
                    'La fecha de finalización debe ser '
                    . 'posterior a la fecha de inicio.',
            ]);
        }
    }


    private function validarModalidad(
        string $modalidad
    ): void {

        if (
            !in_array(
                $modalidad,
                ['individual', 'grupal'],
                true
            )
        ) {

            throw ValidationException::withMessages([
                'modalidad' =>
                    'La modalidad indicada no es válida.',
            ]);
        }
    }


    /*
    |--------------------------------------------------------------------------
    | BLOQUEO GLOBAL DE AGENDA
    |--------------------------------------------------------------------------
    */

    public function bloquearAgenda(): void
    {
        ConfiguracionAcademica::query()
            ->lockForUpdate()
            ->findOrFail(
                ConfiguracionAcademica::CONFIGURACION_ID
            );
    }
}