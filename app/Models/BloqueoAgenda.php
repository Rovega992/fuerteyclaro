<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class BloqueoAgenda extends Model
{
    /*
    |--------------------------------------------------------------------------
    | Tabla
    |--------------------------------------------------------------------------
    */

    protected $table = 'bloqueos_agenda';

    /*
    |--------------------------------------------------------------------------
    | Campos de asignación masiva
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'inicio_at',
        'fin_at',
        'motivo',
        'observaciones',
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
            'inicio_at' => 'immutable_datetime',
            'fin_at' => 'immutable_datetime',
            'activo' => 'boolean',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Ámbitos de consulta
    |--------------------------------------------------------------------------
    */

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    public function scopeInactivos(Builder $query): Builder
    {
        return $query->where('activo', false);
    }

    public function scopeFuturos(Builder $query): Builder
    {
        return $query->where(
            'inicio_at',
            '>',
            now('UTC')
        );
    }

    public function scopeVigentes(Builder $query): Builder
    {
        $ahora = now('UTC');

        return $query
            ->where('activo', true)
            ->where('inicio_at', '<=', $ahora)
            ->where('fin_at', '>', $ahora);
    }

    public function scopeFinalizados(Builder $query): Builder
    {
        return $query->where(
            'fin_at',
            '<=',
            now('UTC')
        );
    }

    public function scopeSuperpuestos(
        Builder $query,
        CarbonInterface $inicio,
        CarbonInterface $fin
    ): Builder {
        return $query
            ->where(
                'inicio_at',
                '<',
                $fin->copy()->utc()
            )
            ->where(
                'fin_at',
                '>',
                $inicio->copy()->utc()
            );
    }

    public function scopeOrdenados(Builder $query): Builder
    {
        return $query
            ->orderBy('inicio_at')
            ->orderBy('fin_at');
    }

    /*
    |--------------------------------------------------------------------------
    | Métodos de estado
    |--------------------------------------------------------------------------
    */

    public function estaActivo(): bool
    {
        return $this->activo;
    }

    public function estaVigente(): bool
    {
        $ahora = now('UTC');

        return $this->activo
            && $this->inicio_at->lte($ahora)
            && $this->fin_at->gt($ahora);
    }

    public function esFuturo(): bool
    {
        return $this->inicio_at->gt(now('UTC'));
    }

    public function haFinalizado(): bool
    {
        return $this->fin_at->lte(now('UTC'));
    }

    /*
    |--------------------------------------------------------------------------
    | Control de superposiciones
    |--------------------------------------------------------------------------
    */

    public function seSuperponeCon(
        CarbonInterface $inicio,
        CarbonInterface $fin
    ): bool {
        return $this->inicio_at->lt($fin)
            && $this->fin_at->gt($inicio);
    }

    /*
    |--------------------------------------------------------------------------
    | Duración del bloqueo
    |--------------------------------------------------------------------------
    */

    public function duracionMinutos(): int
    {
        return (int) $this->inicio_at
            ->diffInMinutes($this->fin_at);
    }

    /*
    |--------------------------------------------------------------------------
    | Estado general
    |--------------------------------------------------------------------------
    */

    public function obtenerEstado(): string
    {
        if (!$this->activo) {
            return 'inactivo';
        }

        if ($this->haFinalizado()) {
            return 'finalizado';
        }

        if ($this->esFuturo()) {
            return 'programado';
        }

        return 'vigente';
    }
}