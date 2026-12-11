<?php

namespace App\Services\Academico;

use App\Models\ConfiguracionAcademica;
use App\Models\Disponibilidad;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class DisponibilidadService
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
        bool $soloActivas = true
    ): Collection {

        $query = Disponibilidad::query();

        if ($soloActivas) {
            $query->activas();
        }

        return $query->ordenadas()->get();
    }


    public function obtener(
        int $disponibilidadId
    ): Disponibilidad {

        return Disponibilidad::findOrFail(
            $disponibilidadId
        );
    }


    public function obtenerPorDia(
        int $diaSemana,
        ?string $modalidad = null
    ): Collection {

        $this->validarDia($diaSemana);

        $query = Disponibilidad::query()
            ->activas()
            ->delDia($diaSemana);

        if ($modalidad !== null) {

            $this->validarModalidad($modalidad);

            $query->where(
                'modalidad',
                $modalidad
            );
        }

        return $query->ordenadas()->get();
    }


    public function obtenerSemana(): array
    {
        $disponibilidades = $this->listar();

        $semana = [];

        foreach (
            Disponibilidad::DIAS_SEMANA as $dia => $nombre
        ) {
            $franjas = $disponibilidades
                ->where('dia_semana', $dia)
                ->values();

            $semana[$dia] = [
                'dia_semana' => $dia,
                'nombre' => $nombre,
                'habilitado' => $franjas->isNotEmpty(),
                'disponibilidades' => $franjas,
            ];
        }

        return $semana;
    }


    /*
    |--------------------------------------------------------------------------
    | CREAR DISPONIBILIDAD
    |--------------------------------------------------------------------------
    */

    public function crear(
        array $datos
    ): Disponibilidad {

        return DB::transaction(function () use ($datos) {

            $this->bloquearAgenda();

            $datos = $this->validar(
                array_replace(
                    ['activo' => true],
                    $datos
                )
            );

            $existente = Disponibilidad::query()
                ->where('dia_semana', $datos['dia_semana'])
                ->where('hora_inicio', $datos['hora_inicio'])
                ->where('hora_fin', $datos['hora_fin'])
                ->lockForUpdate()
                ->first();

            if ($existente !== null && $existente->activo) {

                throw ValidationException::withMessages([
                    'hora_inicio' =>
                        'Ya existe una disponibilidad con ese horario.',
                ]);
            }

            if ($datos['activo']) {

                $this->validarSuperposicion(
                    $datos,
                    $existente?->id
                );
            }

            if ($existente !== null) {

                $existente->fill($datos);
                $existente->save();

                return $existente->refresh();
            }

            return Disponibilidad::create(
                $datos
            )->refresh();

        }, 3);
    }


    /*
    |--------------------------------------------------------------------------
    | ACTUALIZAR DISPONIBILIDAD
    |--------------------------------------------------------------------------
    */

    public function actualizar(
        int $disponibilidadId,
        array $datos
    ): Disponibilidad {

        return DB::transaction(function () use (
            $disponibilidadId,
            $datos
        ) {

            $this->bloquearAgenda();

            $disponibilidad = Disponibilidad::query()
                ->lockForUpdate()
                ->findOrFail($disponibilidadId);

            $datosActuales = $disponibilidad->only([
                'dia_semana',
                'hora_inicio',
                'hora_fin',
                'modalidad',
                'activo',
            ]);

            $datos = $this->validar(
                array_replace(
                    $datosActuales,
                    $datos
                )
            );

            $duplicado = Disponibilidad::query()
                ->where('id', '<>', $disponibilidadId)
                ->where('dia_semana', $datos['dia_semana'])
                ->where('hora_inicio', $datos['hora_inicio'])
                ->where('hora_fin', $datos['hora_fin'])
                ->exists();

            if ($duplicado) {

                throw ValidationException::withMessages([
                    'hora_inicio' =>
                        'Ya existe otra disponibilidad con ese horario.',
                ]);
            }

            if ($datos['activo']) {

                $this->validarSuperposicion(
                    $datos,
                    $disponibilidadId
                );
            }

            $disponibilidad->fill($datos);

            if ($disponibilidad->isDirty()) {
                $disponibilidad->save();
            }

            return $disponibilidad->refresh();

        }, 3);
    }


    /*
    |--------------------------------------------------------------------------
    | ACTIVAR Y DESACTIVAR
    |--------------------------------------------------------------------------
    */

    public function activar(
        int $disponibilidadId
    ): Disponibilidad {

        return $this->actualizar(
            $disponibilidadId,
            ['activo' => true]
        );
    }


    public function desactivar(
        int $disponibilidadId
    ): Disponibilidad {

        return DB::transaction(function () use (
            $disponibilidadId
        ) {

            $this->bloquearAgenda();

            $disponibilidad = Disponibilidad::query()
                ->lockForUpdate()
                ->findOrFail($disponibilidadId);

            $disponibilidad->activo = false;

            if ($disponibilidad->isDirty()) {
                $disponibilidad->save();
            }

            return $disponibilidad->refresh();

        }, 3);
    }


    public function desactivarDia(
        int $diaSemana
    ): int {

        $this->validarDia($diaSemana);

        return DB::transaction(function () use (
            $diaSemana
        ) {

            $this->bloquearAgenda();

            return Disponibilidad::query()
                ->activas()
                ->delDia($diaSemana)
                ->update([
                    'activo' => false,
                ]);

        }, 3);
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDACIÓN DE DATOS
    |--------------------------------------------------------------------------
    */

    public function validar(
        array $datos
    ): array {

        foreach (
            ['hora_inicio', 'hora_fin'] as $campo
        ) {

            if (isset($datos[$campo])
                && is_string($datos[$campo])) {

                $datos[$campo] = $this->normalizarHora(
                    $datos[$campo]
                );
            }
        }

        $datos = Validator::make(
            $datos,
            [
                'dia_semana' => [
                    'required',
                    'integer',
                    'between:1,7',
                ],

                'hora_inicio' => [
                    'required',
                    'date_format:H:i:s',
                ],

                'hora_fin' => [
                    'required',
                    'date_format:H:i:s',
                    'after:hora_inicio',
                ],

                'modalidad' => [
                    'required',
                    Rule::in([
                        Disponibilidad::MODALIDAD_INDIVIDUAL,
                        Disponibilidad::MODALIDAD_GRUPAL,
                    ]),
                ],

                'activo' => [
                    'required',
                    'boolean',
                ],
            ]
        )->validate();

        $datos['dia_semana'] = (int) $datos['dia_semana'];
        $datos['activo'] = (bool) $datos['activo'];

        if ($datos['activo']) {
            $this->validarDuracion($datos);
        }

        return $datos;
    }


    private function validarDia(
        int $diaSemana
    ): void {

        if ($diaSemana < 1 || $diaSemana > 7) {

            throw ValidationException::withMessages([
                'dia_semana' =>
                    'El día de la semana debe estar entre 1 y 7.',
            ]);
        }
    }


    private function validarModalidad(
        string $modalidad
    ): void {

        if (!in_array(
            $modalidad,
            [
                Disponibilidad::MODALIDAD_INDIVIDUAL,
                Disponibilidad::MODALIDAD_GRUPAL,
            ],
            true
        )) {

            throw ValidationException::withMessages([
                'modalidad' =>
                    'La modalidad seleccionada no es válida.',
            ]);
        }
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDACIÓN DE DURACIÓN
    |--------------------------------------------------------------------------
    */

    private function validarDuracion(
        array $datos
    ): void {

        $inicio = $this->horaAMinutos(
            $datos['hora_inicio']
        );

        $fin = $this->horaAMinutos(
            $datos['hora_fin']
        );

        $duracionDisponible = $fin - $inicio;

        $duracionRequerida = $this->configuracion
            ->duracionEncuentro(
                $datos['modalidad']
            );

        if ($duracionDisponible < $duracionRequerida) {

            throw ValidationException::withMessages([
                'hora_fin' =>
                    "La franja debe permitir al menos un encuentro "
                    . "de {$duracionRequerida} minutos.",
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
        ?int $excluirId = null
    ): void {

        $query = Disponibilidad::query()
            ->activas()
            ->delDia($datos['dia_semana'])
            ->where(
                'hora_inicio',
                '<',
                $datos['hora_fin']
            )
            ->where(
                'hora_fin',
                '>',
                $datos['hora_inicio']
            );

        if ($excluirId !== null) {

            $query->where(
                'id',
                '<>',
                $excluirId
            );
        }

        if ($query->exists()) {

            throw ValidationException::withMessages([
                'hora_inicio' =>
                    'La franja horaria se superpone con otra '
                    . 'disponibilidad activa.',
            ]);
        }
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

    private function normalizarHora(
        string $hora
    ): string {

        $hora = trim($hora);

        if (preg_match(
            '/^\d{2}:\d{2}$/D',
            $hora
        )) {
            return $hora . ':00';
        }

        return $hora;
    }


    private function horaAMinutos(
        string $hora
    ): int {

        $partes = explode(':', $hora);

        return ((int) $partes[0] * 60)
            + (int) $partes[1];
    }
}