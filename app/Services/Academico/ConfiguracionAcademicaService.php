<?php

namespace App\Services\Academico;

use App\Models\ConfiguracionAcademica;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ConfiguracionAcademicaService
{
    /*
    |--------------------------------------------------------------------------
    | OBTENER CONFIGURACIÓN
    |--------------------------------------------------------------------------
    */

    public function obtener(): ConfiguracionAcademica
    {
        return ConfiguracionAcademica::obtener();
    }


    /*
    |--------------------------------------------------------------------------
    | ACTUALIZAR CONFIGURACIÓN
    |--------------------------------------------------------------------------
    */

    public function actualizar(array $datos): ConfiguracionAcademica
    {
        return DB::transaction(function () use ($datos) {

            $configuracion = ConfiguracionAcademica::query()
                ->lockForUpdate()
                ->findOrFail(
                    ConfiguracionAcademica::CONFIGURACION_ID
                );

            $datosActuales = $configuracion->only([
                'duracion_individual_minutos',
                'duracion_grupal_minutos',
                'cupo_maximo_grupal',
                'cupo_minimo_grupal',
                'descanso_minutos',
                'periodo_gracia_dias',
                'cancelacion_anticipacion_horas',
                'reserva_anticipacion_maxima_dias',
                'restitucion_estudiante_dias',
                'restitucion_profesora_dias',
                'restitucion_excepcional_dias',
                'restitucion_estudiante_maxima',
                'reprogramacion_estudiante_maxima',
                'zona_horaria',
            ]);

            $datosCompletos = array_replace(
                $datosActuales,
                $datos
            );

            $datosValidados = $this->validar(
                $datosCompletos
            );

            $configuracion->fill($datosValidados);

            if ($configuracion->isDirty()) {
                $configuracion->save();
            }

            return $configuracion->refresh();

        }, 3);
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDACIÓN DE PARÁMETROS
    |--------------------------------------------------------------------------
    */

    public function validar(array $datos): array
    {
        $datosValidados = Validator::make(
            $datos,
            [
                'duracion_individual_minutos' => [
                    'required',
                    'integer',
                    'min:15',
                    'max:240',
                ],

                'duracion_grupal_minutos' => [
                    'required',
                    'integer',
                    'min:15',
                    'max:240',
                ],

                'cupo_maximo_grupal' => [
                    'required',
                    'integer',
                    'min:1',
                    'max:100',
                ],

                'cupo_minimo_grupal' => [
                    'required',
                    'integer',
                    'min:1',
                    'lte:cupo_maximo_grupal',
                ],

                'descanso_minutos' => [
                    'required',
                    'integer',
                    'min:0',
                    'max:120',
                ],

                'periodo_gracia_dias' => [
                    'required',
                    'integer',
                    'min:0',
                    'max:90',
                ],

                'cancelacion_anticipacion_horas' => [
                    'required',
                    'integer',
                    'min:0',
                    'max:720',
                ],

                'reserva_anticipacion_maxima_dias' => [
                    'required',
                    'integer',
                    'min:1',
                    'max:365',
                ],

                'restitucion_estudiante_dias' => [
                    'required',
                    'integer',
                    'min:1',
                    'max:365',
                ],

                'restitucion_profesora_dias' => [
                    'required',
                    'integer',
                    'min:1',
                    'max:365',
                ],

                'restitucion_excepcional_dias' => [
                    'required',
                    'integer',
                    'min:1',
                    'max:365',
                ],

                'restitucion_estudiante_maxima' => [
                    'required',
                    'integer',
                    'min:0',
                    'max:100',
                ],

                'reprogramacion_estudiante_maxima' => [
                    'required',
                    'integer',
                    'min:0',
                    'max:100',
                ],

                'zona_horaria' => [
                    'required',
                    'string',
                    'max:64',
                    'timezone',
                ],
            ]
        )->validate();

        return $datosValidados;
    }


    /*
    |--------------------------------------------------------------------------
    | DURACIÓN DE ENCUENTROS
    |--------------------------------------------------------------------------
    */

    public function duracionIndividual(): int
    {
        return $this->obtener()
            ->duracion_individual_minutos;
    }


    public function duracionGrupal(): int
    {
        return $this->obtener()
            ->duracion_grupal_minutos;
    }


    public function duracionEncuentro(
        string $modalidad
    ): int {
        return $this->obtener()
            ->duracionEncuentro($modalidad);
    }


    public function duracionTurno(
        string $modalidad
    ): int {
        return $this->obtener()
            ->duracionTurno($modalidad);
    }


    /*
    |--------------------------------------------------------------------------
    | CAPACIDAD DE GRUPOS
    |--------------------------------------------------------------------------
    */

    public function cupoMaximoGrupal(): int
    {
        return $this->obtener()
            ->cupo_maximo_grupal;
    }


    public function cupoMinimoGrupal(): int
    {
        return $this->obtener()
            ->cupo_minimo_grupal;
    }


    public function validarCuposGrupo(
        int $cupoMinimo,
        int $cupoMaximo
    ): void {

        if ($cupoMinimo < 1 || $cupoMaximo < 1) {

            throw ValidationException::withMessages([
                'cupo_maximo' =>
                    'Los cupos deben ser mayores a cero.',
            ]);
        }

        if ($cupoMinimo > $cupoMaximo) {

            throw ValidationException::withMessages([
                'cupo_minimo' =>
                    'El cupo mínimo no puede superar el máximo.',
            ]);
        }

        if ($cupoMaximo > 100) {

            throw ValidationException::withMessages([
                'cupo_maximo' =>
                    'El cupo máximo no puede superar los 100 estudiantes.',
            ]);
        }
    }


    /*
    |--------------------------------------------------------------------------
    | DESCANSOS
    |--------------------------------------------------------------------------
    */

    public function descansoMinutos(): int
    {
        return $this->obtener()
            ->descanso_minutos;
    }


    /*
    |--------------------------------------------------------------------------
    | PERÍODO DE GRACIA
    |--------------------------------------------------------------------------
    */

    public function periodoGraciaDias(): int
    {
        return $this->obtener()
            ->periodo_gracia_dias;
    }


    /*
    |--------------------------------------------------------------------------
    | CANCELACIONES
    |--------------------------------------------------------------------------
    */

    public function cancelacionAnticipacionHoras(): int
    {
        return $this->obtener()
            ->cancelacion_anticipacion_horas;
    }


    /*
    |--------------------------------------------------------------------------
    | ANTICIPACIÓN MÁXIMA DE RESERVAS INDIVIDUALES
    |--------------------------------------------------------------------------
    */

    public function reservaAnticipacionMaximaDias(): int
    {
        return $this->obtener()
            ->reserva_anticipacion_maxima_dias;
    }


    /*
    |--------------------------------------------------------------------------
    | RESTITUCIÓN DE CRÉDITOS INDIVIDUALES
    |--------------------------------------------------------------------------
    */

    public function restitucionEstudianteDias(): int
    {
        return $this->obtener()
            ->restitucion_estudiante_dias;
    }


    public function restitucionProfesoraDias(): int
    {
        return $this->obtener()
            ->restitucion_profesora_dias;
    }


    public function restitucionExcepcionalDias(): int
    {
        return $this->obtener()
            ->restitucion_excepcional_dias;
    }


    public function restitucionEstudianteMaxima(): int
    {
        return $this->obtener()
            ->restitucion_estudiante_maxima;
    }


    /*
    |--------------------------------------------------------------------------
    | REPROGRAMACIÓN DE ENCUENTROS INDIVIDUALES
    |--------------------------------------------------------------------------
    */

    public function reprogramacionEstudianteMaxima(): int
    {
        return $this->obtener()
            ->reprogramacion_estudiante_maxima;
    }


    /*
    |--------------------------------------------------------------------------
    | ZONA HORARIA ACADÉMICA
    |--------------------------------------------------------------------------
    */

    public function zonaHoraria(): string
    {
        return $this->obtener()
            ->zona_horaria;
    }
}