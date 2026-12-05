<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Profesor extends Model
{
    use HasFactory;


    /*
    |--------------------------------------------------------------------------
    | Tabla asociada
    |--------------------------------------------------------------------------
    */

    protected $table = 'profesores';


    /*
    |--------------------------------------------------------------------------
    | Campos de asignación masiva
    |--------------------------------------------------------------------------
    */

    protected $fillable = [

        'user_id',
        'titulo_profesional',
        'biografia_es',
        'biografia_en',
        'especialidades',
        'fecha_alta',

    ];


    /*
    |--------------------------------------------------------------------------
    | Valores predeterminados
    |--------------------------------------------------------------------------
    */

    protected $attributes = [

        'activo' => true,
        'visible_web' => false,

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

            'visible_web' => 'boolean',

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
    | Estado del perfil docente
    |--------------------------------------------------------------------------
    */

    public function isActivo(): bool
    {
        return $this->activo;
    }


    /*
    |--------------------------------------------------------------------------
    | Habilitación efectiva del profesor
    |--------------------------------------------------------------------------
    */

    public function isHabilitado(): bool
    {
        return $this->activo
            && $this->user !== null
            && $this->user->isActivo()
            && $this->user->isProfesor();
    }


    /*
    |--------------------------------------------------------------------------
    | Visibilidad en el sitio web
    |--------------------------------------------------------------------------
    */

    public function isVisibleWeb(): bool
    {
        return $this->visible_web
            && $this->isHabilitado();
    }


    /*
    |--------------------------------------------------------------------------
    | Biografía según el idioma seleccionado
    |--------------------------------------------------------------------------
    */

    public function getBiografia(?string $idioma = null): ?string
    {
        $idioma = $idioma ?? app()->getLocale();

        if ($idioma === 'en') {

            return $this->biografia_en
                ?: $this->biografia_es;

        }

        return $this->biografia_es
            ?: $this->biografia_en;
    }


    /*
    |--------------------------------------------------------------------------
    | Filtrar perfiles activos
    |--------------------------------------------------------------------------
    */

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('profesores.activo', true);
    }


    /*
    |--------------------------------------------------------------------------
    | Filtrar perfiles inactivos
    |--------------------------------------------------------------------------
    */

    public function scopeInactivos(Builder $query): Builder
    {
        return $query->where('profesores.activo', false);
    }


    /*
    |--------------------------------------------------------------------------
    | Filtrar profesores efectivamente habilitados
    |--------------------------------------------------------------------------
    */

    public function scopeHabilitados(Builder $query): Builder
    {
        return $query
            ->activos()
            ->whereHas('user', function (Builder $query) {

                $query->activos()
                    ->conRol('profesor');

            });
    }


    /*
    |--------------------------------------------------------------------------
    | Filtrar profesores publicados en el sitio web
    |--------------------------------------------------------------------------
    */

    public function scopeVisiblesWeb(Builder $query): Builder
    {
        return $query
            ->habilitados()
            ->where('profesores.visible_web', true);
    }
}