<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConfiguracionAcademica extends Model
{
    /*
    |--------------------------------------------------------------------------
    | Tabla
    |--------------------------------------------------------------------------
    */

    protected $table = 'configuracion_academica';

    /*
    |--------------------------------------------------------------------------
    | Campos de asignación masiva
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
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
    ];

    /*
    |--------------------------------------------------------------------------
    | Conversión de atributos
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [
            'duracion_individual_minutos' => 'integer',
            'duracion_grupal_minutos' => 'integer',
            'cupo_maximo_grupal' => 'integer',
            'cupo_minimo_grupal' => 'integer',
            'descanso_minutos' => 'integer',
            'periodo_gracia_dias' => 'integer',
            'cancelacion_anticipacion_horas' => 'integer',
            'reserva_anticipacion_maxima_dias' => 'integer',
            'restitucion_estudiante_dias' => 'integer',
            'restitucion_profesora_dias' => 'integer',
            'restitucion_excepcional_dias' => 'integer',
            'restitucion_estudiante_maxima' => 'integer',
            'reprogramacion_estudiante_maxima' => 'integer',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Constantes
    |--------------------------------------------------------------------------
    */

    public const CONFIGURACION_ID = 1;

    /*
    |--------------------------------------------------------------------------
    | Consultas
    |--------------------------------------------------------------------------
    */

    public static function obtener(): self
    {
        return static::query()
            ->findOrFail(self::CONFIGURACION_ID);
    }

    /*
    |--------------------------------------------------------------------------
    | Duración de encuentros
    |--------------------------------------------------------------------------
    */

    public function duracionEncuentro(string $modalidad): int
    {
        return match ($modalidad) {
            'individual' => $this->duracion_individual_minutos,
            'grupal' => $this->duracion_grupal_minutos,
            default => throw new \InvalidArgumentException(
                'La modalidad del encuentro no es válida.'
            ),
        };
    }

    /*
    |--------------------------------------------------------------------------
    | Duración total de un turno
    |--------------------------------------------------------------------------
    |
    | Incluye la duración del encuentro y el descanso posterior.
    |
    */

    public function duracionTurno(string $modalidad): int
    {
        return $this->duracionEncuentro($modalidad)
            + $this->descanso_minutos;
    }
}
