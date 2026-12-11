<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Disponibilidad extends Model
{
    /*
    |--------------------------------------------------------------------------
    | Tabla
    |--------------------------------------------------------------------------
    */

    protected $table = 'disponibilidades';

    /*
    |--------------------------------------------------------------------------
    | Constantes
    |--------------------------------------------------------------------------
    */

    public const MODALIDAD_INDIVIDUAL = 'individual';

    public const MODALIDAD_GRUPAL = 'grupal';

    public const DIAS_SEMANA = [
        1 => 'Lunes',
        2 => 'Martes',
        3 => 'Miércoles',
        4 => 'Jueves',
        5 => 'Viernes',
        6 => 'Sábado',
        7 => 'Domingo',
    ];

    /*
    |--------------------------------------------------------------------------
    | Campos de asignación masiva
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'dia_semana',
        'hora_inicio',
        'hora_fin',
        'modalidad',
        'activo',
    ];

    /*
    |--------------------------------------------------------------------------
    | Conversión de atributos
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [
            'dia_semana' => 'integer',
            'activo' => 'boolean',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relaciones
    |--------------------------------------------------------------------------
    */

    public function grupos(): HasMany
    {
        return $this->hasMany(
            Grupo::class,
            'disponibilidad_id'
        );
    }

    public function encuentros(): HasMany
    {
        return $this->hasMany(
            Encuentro::class,
            'disponibilidad_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Ámbitos de consulta
    |--------------------------------------------------------------------------
    */

    public function scopeActivas(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    public function scopeInactivas(Builder $query): Builder
    {
        return $query->where('activo', false);
    }

    public function scopeDelDia(
        Builder $query,
        int $dia
    ): Builder {
        return $query->where('dia_semana', $dia);
    }

    public function scopeIndividuales(Builder $query): Builder
    {
        return $query->where(
            'modalidad',
            self::MODALIDAD_INDIVIDUAL
        );
    }

    public function scopeGrupales(Builder $query): Builder
    {
        return $query->where(
            'modalidad',
            self::MODALIDAD_GRUPAL
        );
    }

    public function scopeOrdenadas(Builder $query): Builder
    {
        return $query
            ->orderBy('dia_semana')
            ->orderBy('hora_inicio')
            ->orderBy('hora_fin');
    }

    /*
    |--------------------------------------------------------------------------
    | Métodos de estado
    |--------------------------------------------------------------------------
    */

    public function esIndividual(): bool
    {
        return $this->modalidad === self::MODALIDAD_INDIVIDUAL;
    }

    public function esGrupal(): bool
    {
        return $this->modalidad === self::MODALIDAD_GRUPAL;
    }

    public function estaActiva(): bool
    {
        return $this->activo;
    }

    /*
    |--------------------------------------------------------------------------
    | Métodos de presentación
    |--------------------------------------------------------------------------
    */

    public function nombreDia(): string
    {
        return self::DIAS_SEMANA[$this->dia_semana]
            ?? 'Día inválido';
    }

    public function horarioFormateado(): string
    {
        return substr($this->hora_inicio, 0, 5)
            . ' - '
            . substr($this->hora_fin, 0, 5);
    }

    /*
    |--------------------------------------------------------------------------
    | Duración de la franja
    |--------------------------------------------------------------------------
    */

    public function duracionMinutos(): int
    {
        $inicio = explode(':', $this->hora_inicio);
        $fin = explode(':', $this->hora_fin);

        $minutosInicio = ((int) $inicio[0] * 60)
            + (int) $inicio[1];

        $minutosFin = ((int) $fin[0] * 60)
            + (int) $fin[1];

        return $minutosFin - $minutosInicio;
    }
}