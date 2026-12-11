<?php

namespace App\Services\Academico;

use App\Models\BloqueoAgenda;
use App\Models\ConfiguracionAcademica;
use App\Models\Encuentro;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class BloqueoAgendaService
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
        bool $soloActivos = true
    ): Collection {

        $query = BloqueoAgenda::query();

        if ($soloActivos) {
            $query->activos();
        }

        return $query->ordenados()->get();
    }


    public function obtener(
        int $bloqueoId
    ): BloqueoAgenda {

        return BloqueoAgenda::findOrFail(
            $bloqueoId
        );
    }


    public function obtenerVigentes(): Collection
    {
        return BloqueoAgenda::query()
            ->vigentes()
            ->ordenados()
            ->get();
    }


    public function obtenerFuturos(): Collection
    {
        return BloqueoAgenda::query()
            ->activos()
            ->futuros()
            ->ordenados()
            ->get();
    }


    public function obtenerEntreFechas(
        CarbonInterface $inicio,
        CarbonInterface $fin,
        bool $soloActivos = true
    ): Collection {

        $this->validarIntervalo($inicio, $fin);

        $query = BloqueoAgenda::query()
            ->superpuestos($inicio, $fin);

        if ($soloActivos) {
            $query->activos();
        }

        return $query->ordenados()->get();
    }


    /*
    |--------------------------------------------------------------------------
    | CREAR BLOQUEO
    |--------------------------------------------------------------------------
    */

    public function crear(
        array $datos
    ): BloqueoAgenda {

        return DB::transaction(function () use ($datos) {

            $this->bloquearAgenda();

            $datos = $this->validar(
                array_replace(
                    ['activo' => true],
                    $datos
                )
            );

            return BloqueoAgenda::create(
                $datos
            )->refresh();

        }, 3);
    }


    /*
    |--------------------------------------------------------------------------
    | CREAR BLOQUEO DE DÍAS COMPLETOS
    |--------------------------------------------------------------------------
    */

    public function bloquearDias(
        string $fechaDesde,
        string $fechaHasta,
        ?string $motivo = null,
        ?string $observaciones = null
    ): BloqueoAgenda {

        return DB::transaction(function () use (
            $fechaDesde,
            $fechaHasta,
            $motivo,
            $observaciones
        ) {

            $this->bloquearAgenda();

            Validator::make(
                [
                    'fecha_desde' => $fechaDesde,
                    'fecha_hasta' => $fechaHasta,
                ],
                [
                    'fecha_desde' => [
                        'required',
                        'date_format:Y-m-d',
                    ],

                    'fecha_hasta' => [
                        'required',
                        'date_format:Y-m-d',
                        'after_or_equal:fecha_desde',
                    ],
                ]
            )->validate();

            $zonaHoraria = $this->configuracion
                ->zonaHoraria();

            $inicio = CarbonImmutable::createFromFormat(
                '!Y-m-d',
                $fechaDesde,
                $zonaHoraria
            )->startOfDay();

            $fin = CarbonImmutable::createFromFormat(
                '!Y-m-d',
                $fechaHasta,
                $zonaHoraria
            )->addDay()->startOfDay();

            return $this->crear([
                'inicio_at' => $inicio->utc(),
                'fin_at' => $fin->utc(),
                'motivo' => $motivo,
                'observaciones' => $observaciones,
                'activo' => true,
            ]);

        }, 3);
    }


    /*
    |--------------------------------------------------------------------------
    | ACTUALIZAR BLOQUEO
    |--------------------------------------------------------------------------
    */

    public function actualizar(
        int $bloqueoId,
        array $datos
    ): BloqueoAgenda {

        return DB::transaction(function () use (
            $bloqueoId,
            $datos
        ) {

            $this->bloquearAgenda();

            $bloqueo = BloqueoAgenda::query()
                ->lockForUpdate()
                ->findOrFail($bloqueoId);

            $datosActuales = $bloqueo->only([
                'inicio_at',
                'fin_at',
                'motivo',
                'observaciones',
                'activo',
            ]);

            $datos = $this->validar(
                array_replace(
                    $datosActuales,
                    $datos
                )
            );

            $bloqueo->fill($datos);

            if ($bloqueo->isDirty()) {
                $bloqueo->save();
            }

            return $bloqueo->refresh();

        }, 3);
    }


    /*
    |--------------------------------------------------------------------------
    | ACTIVAR Y DESACTIVAR
    |--------------------------------------------------------------------------
    */

    public function activar(
        int $bloqueoId
    ): BloqueoAgenda {

        return $this->actualizar(
            $bloqueoId,
            ['activo' => true]
        );
    }


    public function desactivar(
        int $bloqueoId
    ): BloqueoAgenda {

        return $this->actualizar(
            $bloqueoId,
            ['activo' => false]
        );
    }


    /*
    |--------------------------------------------------------------------------
    | CONTROL DE INTERVALOS BLOQUEADOS
    |--------------------------------------------------------------------------
    */

    public function existeBloqueo(
        CarbonInterface $inicio,
        CarbonInterface $fin
    ): bool {

        $this->validarIntervalo($inicio, $fin);

        return BloqueoAgenda::query()
            ->activos()
            ->superpuestos($inicio, $fin)
            ->exists();
    }


    public function validarHorarioDisponible(
        CarbonInterface $inicio,
        CarbonInterface $fin
    ): void {

        if ($this->existeBloqueo($inicio, $fin)) {

            throw ValidationException::withMessages([
                'inicio_at' =>
                    'El horario seleccionado se encuentra bloqueado.',
            ]);
        }
    }


    /*
    |--------------------------------------------------------------------------
    | ENCUENTROS AFECTADOS
    |--------------------------------------------------------------------------
    */

    public function obtenerEncuentrosAfectados(
        CarbonInterface $inicio,
        CarbonInterface $fin
    ): Collection {

        $this->validarIntervalo($inicio, $fin);

        return Encuentro::query()
            ->programados()
            ->where(
                'fin_at',
                '>',
                CarbonImmutable::now('UTC')
            )
            ->entreFechas($inicio, $fin)
            ->with([
                'grupo',
                'participantesConfirmados.estudiante.user',
            ])
            ->ordenados()
            ->get();
    }


    public function encuentrosAfectados(
        int $bloqueoId
    ): Collection {

        $bloqueo = $this->obtener($bloqueoId);

        if (!$bloqueo->activo) {
            return new Collection();
        }

        return $this->obtenerEncuentrosAfectados(
            $bloqueo->inicio_at,
            $bloqueo->fin_at
        );
    }


    public function tieneEncuentrosAfectados(
        int $bloqueoId
    ): bool {

        return $this->encuentrosAfectados(
            $bloqueoId
        )->isNotEmpty();
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDACIÓN
    |--------------------------------------------------------------------------
    */

    public function validar(
        array $datos
    ): array {

        $datos = Validator::make(
            $datos,
            [
                'inicio_at' => [
                    'required',
                ],

                'fin_at' => [
                    'required',
                ],

                'motivo' => [
                    'nullable',
                    'string',
                    'max:255',
                ],

                'observaciones' => [
                    'nullable',
                    'string',
                    'max:10000',
                ],

                'activo' => [
                    'required',
                    'boolean',
                ],
            ]
        )->validate();

        $inicio = $this->normalizarFecha(
            $datos['inicio_at'],
            'inicio_at'
        );

        $fin = $this->normalizarFecha(
            $datos['fin_at'],
            'fin_at'
        );

        $this->validarIntervalo($inicio, $fin);

        $datos['inicio_at'] = $inicio;
        $datos['fin_at'] = $fin;
        $datos['activo'] = (bool) $datos['activo'];

        return $datos;
    }


    private function validarIntervalo(
        CarbonInterface $inicio,
        CarbonInterface $fin
    ): void {

        if ($fin->lessThanOrEqualTo($inicio)) {

            throw ValidationException::withMessages([
                'fin_at' =>
                    'La fecha y hora de finalización debe ser '
                    . 'posterior al inicio.',
            ]);
        }
    }


    /*
    |--------------------------------------------------------------------------
    | NORMALIZACIÓN DE FECHAS
    |--------------------------------------------------------------------------
    */

    private function normalizarFecha(
        mixed $fecha,
        string $campo
    ): CarbonImmutable {

        if ($fecha instanceof CarbonInterface) {

            return CarbonImmutable::instance(
                $fecha
            )->utc()->setMicrosecond(0);
        }

        if (!is_string($fecha)) {

            throw ValidationException::withMessages([
                $campo => 'La fecha ingresada no es válida.',
            ]);
        }

        $fecha = str_replace(
            'T',
            ' ',
            trim($fecha)
        );

        if (preg_match(
            '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/D',
            $fecha
        )) {
            $fecha .= ':00';
        }

        Validator::make(
            [$campo => $fecha],
            [$campo => [
                'required',
                'date_format:Y-m-d H:i:s',
            ]]
        )->validate();

        return CarbonImmutable::createFromFormat(
            '!Y-m-d H:i:s',
            $fecha,
            $this->configuracion->zonaHoraria()
        )->utc();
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