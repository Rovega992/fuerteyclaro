<?php

namespace App\Services\Academico;

use App\Models\Encuentro;
use App\Models\EncuentroEstudiante;
use App\Models\Estudiante;
use App\Models\Grupo;
use App\Models\GrupoEstudiante;
use App\Models\PeriodoMembresia;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class EncuentroGrupalService
{
    public const SEMANAS_ANTICIPACION = 8;

    public function __construct(
        private readonly AgendaService $agenda,
        private readonly EncuentroService $encuentros,
        private readonly EncuentroEstudianteService $participantes
    ) {
    }


    /*
    |--------------------------------------------------------------------------
    | GENERAR PRÓXIMOS ENCUENTROS DE UN GRUPO
    |--------------------------------------------------------------------------
    */

    public function generarProximos(
        int $grupoId,
        int $semanas = self::SEMANAS_ANTICIPACION
    ): array {

        Validator::make(
            ['semanas' => $semanas],
            [
                'semanas' => [
                    'required',
                    'integer',
                    'min:1',
                    'max:52',
                ],
            ]
        )->validate();

        $grupo = Grupo::query()
            ->findOrFail($grupoId);

        $hoy = CarbonImmutable::now(
            $grupo->zona_horaria
        )->startOfDay();

        return $this->generarEntreFechas(
            $grupoId,
            $hoy->toDateString(),
            $hoy->addWeeks($semanas)
                ->subDay()
                ->toDateString()
        );
    }


    /*
    |--------------------------------------------------------------------------
    | GENERAR ENCUENTROS ENTRE FECHAS
    |--------------------------------------------------------------------------
    */

    public function generarEntreFechas(
        int $grupoId,
        string $fechaDesde,
        string $fechaHasta
    ): array {

        Validator::make([

            'fecha_desde' => $fechaDesde,

            'fecha_hasta' => $fechaHasta,

        ], [

            'fecha_desde' => [
                'required',
                'date_format:Y-m-d',
            ],

            'fecha_hasta' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:fecha_desde',
            ],

        ])->validate();

        $grupo = Grupo::query()
            ->findOrFail($grupoId);

        if (!$grupo->estaActivo()) {

            throw ValidationException::withMessages([
                'grupo' =>
                    'Solo pueden generarse encuentros '
                    . 'para grupos activos.',
            ]);
        }

        $desde = CarbonImmutable::createFromFormat(
            '!Y-m-d',
            $fechaDesde,
            $grupo->zona_horaria
        );

        $hasta = CarbonImmutable::createFromFormat(
            '!Y-m-d',
            $fechaHasta,
            $grupo->zona_horaria
        );

        if ($hasta->greaterThan($desde->addYear())) {

            throw ValidationException::withMessages([
                'fecha_hasta' =>
                    'El período de generación no puede '
                    . 'superar un año.',
            ]);
        }

        $resultado = [

            'grupo_id' => $grupo->id,

            'fecha_desde' => $fechaDesde,

            'fecha_hasta' => $fechaHasta,

            'creados' => 0,

            'existentes' => 0,

            'omitidos' => 0,

            'errores' => 0,

            'participantes_incorporados' => 0,

            'participantes_existentes' => 0,

            'participantes_omitidos' => 0,

            'detalle' => [],

        ];

        $fecha = $desde;

        while ($fecha->lessThanOrEqualTo($hasta)) {

            if (
                $fecha->dayOfWeekIso
                !== (int) $grupo->dia_semana
            ) {

                $fecha = $fecha->addDay();

                continue;
            }

            try {

                $detalle = $this->procesarFecha(
                    $grupo->id,
                    $fecha->toDateString()
                );

                switch ($detalle['accion']) {

                    case 'creado':

                        $resultado['creados']++;

                        break;

                    case 'existente':

                        $resultado['existentes']++;

                        break;

                    default:

                        $resultado['omitidos']++;

                        break;
                }

                $sincronizacion =
                    $detalle['participantes'] ?? [];

                $resultado['participantes_incorporados']
                    += $sincronizacion['incorporados'] ?? 0;

                $resultado['participantes_existentes']
                    += $sincronizacion['existentes'] ?? 0;

                $resultado['participantes_omitidos']
                    += $sincronizacion['omitidos'] ?? 0;

                $resultado['detalle'][] = $detalle;

            } catch (ValidationException $exception) {

                $resultado['omitidos']++;

                $resultado['detalle'][] = [

                    'fecha' => $fecha->toDateString(),

                    'accion' => 'omitido',

                    'motivo' => collect(
                        $exception->errors()
                    )->flatten()->first(),

                ];

            } catch (\Throwable $exception) {

                report($exception);

                $resultado['errores']++;

                $resultado['detalle'][] = [

                    'fecha' => $fecha->toDateString(),

                    'accion' => 'error',

                    'motivo' =>
                        'No se pudo procesar el encuentro.',

                ];
            }

            $fecha = $fecha->addDay();
        }

        return $resultado;
    }


    /*
    |--------------------------------------------------------------------------
    | PROCESAR UNA FECHA CONCRETA
    |--------------------------------------------------------------------------
    */

    private function procesarFecha(
        int $grupoId,
        string $fecha
    ): array {

        return DB::transaction(function () use (
            $grupoId,
            $fecha
        ) {

            $this->agenda->bloquearAgenda();

            $grupo = Grupo::query()
                ->lockForUpdate()
                ->findOrFail($grupoId);

            if (!$grupo->estaActivo()) {

                throw ValidationException::withMessages([
                    'grupo' =>
                        'El grupo no se encuentra activo.',
                ]);
            }

            $inicioLocal = CarbonImmutable::createFromFormat(
                '!Y-m-d H:i:s',
                $fecha . ' ' . $grupo->hora_inicio,
                $grupo->zona_horaria
            );

            if (
                $inicioLocal->dayOfWeekIso
                !== (int) $grupo->dia_semana
            ) {

                return [

                    'fecha' => $fecha,

                    'accion' => 'omitido',

                    'motivo' =>
                        'La fecha no corresponde al grupo.',

                ];
            }

            if (
                $grupo->fecha_inicio !== null

                && $fecha
                    < $grupo->fecha_inicio->toDateString()
            ) {

                return [

                    'fecha' => $fecha,

                    'accion' => 'omitido',

                    'motivo' =>
                        'Fecha anterior al inicio del grupo.',

                ];
            }

            $inicio = $inicioLocal->utc();

            if (
                $inicio->lessThanOrEqualTo(
                    CarbonImmutable::now('UTC')
                )
            ) {

                return [

                    'fecha' => $fecha,

                    'accion' => 'omitido',

                    'motivo' =>
                        'El horario ya ha comenzado o ha pasado.',

                ];
            }

            /*
             * Buscar cualquier encuentro que ya haya
             * sido generado para esta fecha.
             */

            $existente = Encuentro::query()
                ->where('grupo_id', $grupo->id)
                ->ordinarios()
                ->where('inicio_at', $inicio)
                ->lockForUpdate()
                ->first();

            if ($existente !== null) {

                if ($existente->estado !== 'programado') {

                    return [

                        'fecha' => $fecha,

                        'accion' => 'omitido',

                        'encuentro_id' => $existente->id,

                        'motivo' =>
                            'Existe un encuentro histórico '
                            . 'en esta fecha.',

                    ];
                }

                $encuentro = $existente;

                $accion = 'existente';

            } else {

                $encuentro = $this->encuentros
                    ->crearGrupal(
                        $grupo->id,
                        $fecha
                    );

                $accion = 'creado';
            }

            /*
             * Incorporar estudiantes habilitados.
             */

            $sincronizacion = $this
                ->sincronizarParticipantes(
                    $encuentro->id
                );

            return [

                'fecha' => $fecha,

                'accion' => $accion,

                'encuentro_id' => $encuentro->id,

                'participantes' => $sincronizacion,

            ];

        }, 3);
    }


    /*
    |--------------------------------------------------------------------------
    | SINCRONIZAR PARTICIPANTES DE UN ENCUENTRO
    |--------------------------------------------------------------------------
    */

    public function sincronizarParticipantes(
        int $encuentroId
    ): array {

        return DB::transaction(function () use (
            $encuentroId
        ) {

            $this->agenda->bloquearAgenda();

            $encuentro = Encuentro::query()
                ->lockForUpdate()
                ->findOrFail($encuentroId);

            $this->validarEncuentroGrupal(
                $encuentro
            );

            $pertenencias = GrupoEstudiante::query()
                ->where('grupo_id', $encuentro->grupo_id)
                ->where('estado', 'activo')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $resultado = [

                'encuentro_id' => $encuentro->id,

                'incorporados' => 0,

                'existentes' => 0,

                'omitidos' => 0,

                'detalle' => [],

            ];

            foreach ($pertenencias as $pertenencia) {

                $existente = EncuentroEstudiante::query()
                    ->where(
                        'encuentro_id',
                        $encuentro->id
                    )
                    ->where(
                        'estudiante_id',
                        $pertenencia->estudiante_id
                    )
                    ->lockForUpdate()
                    ->first();

                try {

                    $participacion = $this->participantes
                        ->incorporarGrupal(
                            $encuentro->id,
                            $pertenencia->estudiante_id
                        );

                    $accion = $existente === null

                        ? 'incorporado'

                        : 'existente';

                    if ($accion === 'incorporado') {

                        $resultado['incorporados']++;

                    } else {

                        $resultado['existentes']++;
                    }

                    $resultado['detalle'][] = [

                        'estudiante_id' =>
                            $pertenencia->estudiante_id,

                        'participacion_id' =>
                            $participacion->id,

                        'accion' => $accion,

                    ];

                } catch (ValidationException $exception) {

                    $resultado['omitidos']++;

                    $resultado['detalle'][] = [

                        'estudiante_id' =>
                            $pertenencia->estudiante_id,

                        'accion' => 'omitido',

                        'motivo' => collect(
                            $exception->errors()
                        )->flatten()->first(),

                    ];
                }
            }

            return $resultado;

        }, 3);
    }


    /*
    |--------------------------------------------------------------------------
    | SINCRONIZAR PRÓXIMOS ENCUENTROS DE UN ESTUDIANTE
    |--------------------------------------------------------------------------
    |
    | Utilizable después de una inscripción,
    | renovación o recuperación de membresía.
    |
    */

    public function sincronizarEstudiante(
        int $estudianteId
    ): array {

        return DB::transaction(function () use (
            $estudianteId
        ) {

            $this->agenda->bloquearAgenda();

            $estudiante = Estudiante::query()
                ->lockForUpdate()
                ->findOrFail($estudianteId);

            $resultado = [

                'estudiante_id' => $estudiante->id,

                'grupo_id' => null,

                'incorporados' => 0,

                'existentes' => 0,

                'omitidos' => 0,

                'motivo' => null,

                'detalle' => [],

            ];

            if (!$estudiante->tieneAccesoAcademico()) {

                $resultado['motivo'] =
                    'El estudiante no tiene acceso académico.';

                return $resultado;
            }

            $pertenencia = GrupoEstudiante::query()
                ->where('estudiante_id', $estudiante->id)
                ->where('estado', 'activo')
                ->lockForUpdate()
                ->first();

            if ($pertenencia === null) {

                $resultado['motivo'] =
                    'El estudiante no posee un grupo activo.';

                return $resultado;
            }

            $resultado['grupo_id'] =
                $pertenencia->grupo_id;

            $grupo = Grupo::query()
                ->lockForUpdate()
                ->findOrFail($pertenencia->grupo_id);

            if (!$grupo->estaActivo()) {

                $resultado['motivo'] =
                    'El grupo no se encuentra activo.';

                return $resultado;
            }

            $ahora = CarbonImmutable::now('UTC');

            $periodos = PeriodoMembresia::query()
                ->delEstudiante($estudiante->id)
                ->noRevocados()
                ->lockForUpdate()
                ->get();

            $coberturaActual = $periodos->contains(
                fn (PeriodoMembresia $periodo) =>
                    $periodo->cubreFecha($ahora)
            );

            if (!$coberturaActual) {

                $resultado['motivo'] =
                    'El estudiante no posee '
                    . 'una membresía vigente.';

                return $resultado;
            }

            $encuentros = Encuentro::query()
                ->where('grupo_id', $grupo->id)
                ->where('modalidad', 'grupal')
                ->ordinarios()
                ->where('estado', 'programado')
                ->where('inicio_at', '>', $ahora)
                ->orderBy('inicio_at')
                ->lockForUpdate()
                ->get();

            foreach ($encuentros as $encuentro) {

                $existente = EncuentroEstudiante::query()
                    ->where(
                        'encuentro_id',
                        $encuentro->id
                    )
                    ->where(
                        'estudiante_id',
                        $estudiante->id
                    )
                    ->lockForUpdate()
                    ->first();

                try {

                    $participacion = $this->participantes
                        ->incorporarGrupal(
                            $encuentro->id,
                            $estudiante->id
                        );

                    $accion = $existente === null

                        ? 'incorporado'

                        : 'existente';

                    if ($accion === 'incorporado') {

                        $resultado['incorporados']++;

                    } else {

                        $resultado['existentes']++;
                    }

                    $resultado['detalle'][] = [

                        'encuentro_id' => $encuentro->id,

                        'participacion_id' =>
                            $participacion->id,

                        'accion' => $accion,

                    ];

                } catch (ValidationException $exception) {

                    $resultado['omitidos']++;

                    $resultado['detalle'][] = [

                        'encuentro_id' => $encuentro->id,

                        'accion' => 'omitido',

                        'motivo' => collect(
                            $exception->errors()
                        )->flatten()->first(),

                    ];
                }
            }

            return $resultado;

        }, 3);
    }


    /*
    |--------------------------------------------------------------------------
    | GENERAR ENCUENTROS DE TODOS LOS GRUPOS ACTIVOS
    |--------------------------------------------------------------------------
    */

    public function generarTodos(
        int $semanas = self::SEMANAS_ANTICIPACION
    ): array {

        Validator::make(
            ['semanas' => $semanas],
            [
                'semanas' => [
                    'required',
                    'integer',
                    'min:1',
                    'max:52',
                ],
            ]
        )->validate();

        $resultado = [

            'grupos_procesados' => 0,

            'grupos_con_errores' => 0,

            'encuentros_creados' => 0,

            'encuentros_existentes' => 0,

            'encuentros_omitidos' => 0,

            'encuentros_con_errores' => 0,

            'participantes_incorporados' => 0,

            'participantes_existentes' => 0,

            'participantes_omitidos' => 0,

            'detalle' => [],

        ];

        Grupo::query()
            ->where('estado', Grupo::ESTADO_ACTIVO)
            ->chunkById(100, function ($grupos) use (
                $semanas,
                &$resultado
            ) {

                foreach ($grupos as $grupo) {

                    try {

                        $generacion = $this
                            ->generarProximos(
                                $grupo->id,
                                $semanas
                            );

                        $resultado['grupos_procesados']++;

                        if ($generacion['errores'] > 0) {

                            $resultado['grupos_con_errores']++;
                        }

                        $resultado['encuentros_creados']
                            += $generacion['creados'];

                        $resultado['encuentros_existentes']
                            += $generacion['existentes'];

                        $resultado['encuentros_omitidos']
                            += $generacion['omitidos'];

                        $resultado['encuentros_con_errores']
                            += $generacion['errores'];

                        $resultado['participantes_incorporados']
                            += $generacion[
                                'participantes_incorporados'
                            ];

                        $resultado['participantes_existentes']
                            += $generacion[
                                'participantes_existentes'
                            ];

                        $resultado['participantes_omitidos']
                            += $generacion[
                                'participantes_omitidos'
                            ];

                        $resultado['detalle'][] =
                            $generacion;

                    } catch (\Throwable $exception) {

                        report($exception);

                        $resultado['grupos_con_errores']++;

                        $resultado['detalle'][] = [

                            'grupo_id' => $grupo->id,

                            'accion' => 'error',

                            'motivo' =>
                                'No se pudo procesar el grupo.',

                        ];
                    }
                }
            });

        return $resultado;
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDACIONES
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
                    'El encuentro no corresponde a un grupo.',
            ]);
        }

        if ($encuentro->esRecuperatorio()) {

            throw ValidationException::withMessages([
                'encuentro' =>
                    'Los encuentros recuperatorios no admiten sincronización grupal ordinaria.',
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
                    . 'o ha finalizado.',
            ]);
        }

        $grupo = Grupo::query()
            ->lockForUpdate()
            ->findOrFail($encuentro->grupo_id);

        if (!$grupo->estaActivo()) {

            throw ValidationException::withMessages([
                'grupo' =>
                    'El grupo no se encuentra activo.',
            ]);
        }
    }
}