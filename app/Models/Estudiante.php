<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Estudiante extends Model
{
    use HasFactory;


    /*
    |--------------------------------------------------------------------------
    | Tabla asociada
    |--------------------------------------------------------------------------
    */

    protected $table = 'estudiantes';


    /*
    |--------------------------------------------------------------------------
    | Niveles de español permitidos
    |--------------------------------------------------------------------------
    */

    public const NIVELES_ESPANOL = [

        'A1',
        'A2',
        'B1',
        'B2',
        'C1',
        'C2',

    ];


    /*
    |--------------------------------------------------------------------------
    | Campos de asignación masiva
    |--------------------------------------------------------------------------
    */

    protected $fillable = [

        'user_id',
        'idioma_nativo',
        'nivel_espanol',
        'objetivos',
        'intereses',
        'fecha_alta',

    ];


    /*
    |--------------------------------------------------------------------------
    | Campos ocultos en la serialización
    |--------------------------------------------------------------------------
    */

    protected $hidden = [

        'observaciones',

    ];


    /*
    |--------------------------------------------------------------------------
    | Valores predeterminados
    |--------------------------------------------------------------------------
    */

    protected $attributes = [

        'activo' => true,

    ];


    /*
    |--------------------------------------------------------------------------
    | Conversión de tipos
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [

            'fecha_alta' => 'date',

            'activo' => 'boolean',

        ];
    }


    /*
    |--------------------------------------------------------------------------
    | Relación con el usuario
    |--------------------------------------------------------------------------
    */

    public function user(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'user_id'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Estado del perfil académico
    |--------------------------------------------------------------------------
    */

    public function isActivo(): bool
    {
        return $this->activo;
    }


    /*
    |--------------------------------------------------------------------------
    | Habilitación efectiva del estudiante
    |--------------------------------------------------------------------------
    */

    public function isHabilitado(): bool
    {
        return $this->activo
            && $this->user !== null
            && $this->user->isActivo()
            && $this->user->isEstudiante();
    }


    /*
    |--------------------------------------------------------------------------
    | Habilitación para realizar nuevas reservas
    |--------------------------------------------------------------------------
    */

    public function puedeReservar(): bool
    {
        return $this->isHabilitado();
    }


    /*
    |--------------------------------------------------------------------------
    | Verificar nivel de español
    |--------------------------------------------------------------------------
    */

    public function tieneNivelAsignado(): bool
    {
        return in_array(
            $this->nivel_espanol,
            self::NIVELES_ESPANOL,
            true
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Filtrar perfiles activos
    |--------------------------------------------------------------------------
    */

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('estudiantes.activo', true);
    }


    /*
    |--------------------------------------------------------------------------
    | Filtrar perfiles inactivos
    |--------------------------------------------------------------------------
    */

    public function scopeInactivos(Builder $query): Builder
    {
        return $query->where('estudiantes.activo', false);
    }


    /*
    |--------------------------------------------------------------------------
    | Filtrar estudiantes efectivamente habilitados
    |--------------------------------------------------------------------------
    */

    public function scopeHabilitados(Builder $query): Builder
    {
        return $query
            ->activos()
            ->whereHas('user', function (Builder $query) {

                $query->activos()
                    ->conRol('estudiante');

            });
    }


    /*
    |--------------------------------------------------------------------------
    | Filtrar estudiantes por nivel de español
    |--------------------------------------------------------------------------
    */

    public function scopePorNivel(
        Builder $query,
        string $nivel
    ): Builder {
        return $query->where(
            'estudiantes.nivel_espanol',
            $nivel
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Filtrar estudiantes sin nivel asignado
    |--------------------------------------------------------------------------
    */

    public function scopeSinNivel(Builder $query): Builder
    {
        return $query->whereNull(
            'estudiantes.nivel_espanol'
        );
    }
}