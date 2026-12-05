<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;


    /*
    |--------------------------------------------------------------------------
    | Campos de asignación masiva
    |--------------------------------------------------------------------------
    */

    protected $fillable = [

        'name',
        'email',
        'password',
        'telefono',
        'pais',
        'zona_horaria',
        'idioma',
        'foto_perfil',

    ];


    /*
    |--------------------------------------------------------------------------
    | Campos ocultos
    |--------------------------------------------------------------------------
    */

    protected $hidden = [

        'password',
        'remember_token',

    ];


    /*
    |--------------------------------------------------------------------------
    | Valores predeterminados
    |--------------------------------------------------------------------------
    */

    protected $attributes = [

        'activo' => true,

        'idioma' => 'es',

        'zona_horaria' => 'UTC',

    ];


    /*
    |--------------------------------------------------------------------------
    | Conversión de tipos
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [

            'email_verified_at' => 'datetime',

            'password' => 'hashed',

            'activo' => 'boolean',

            'ultimo_acceso' => 'datetime',

        ];
    }


    /*
    |--------------------------------------------------------------------------
    | Relación con roles
    |--------------------------------------------------------------------------
    */

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            Role::class,
            'role_user',
            'user_id',
            'role_id'
        )->withTimestamps();
    }


    /*
    |--------------------------------------------------------------------------
    | Relación con perfil de profesor
    |--------------------------------------------------------------------------
    */

    public function profesor(): HasOne
    {
        return $this->hasOne(
            Profesor::class,
            'user_id'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Relación con perfil de estudiante
    |--------------------------------------------------------------------------
    */

    public function estudiante(): HasOne
    {
        return $this->hasOne(
            Estudiante::class,
            'user_id'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Verificación de roles
    |--------------------------------------------------------------------------
    */

    public function hasRole(string $codigo): bool
    {
        return $this->roles()
            ->where('roles.codigo', $codigo)
            ->exists();
    }


    public function hasAnyRole(array $codigos): bool
    {
        return $this->roles()
            ->whereIn('roles.codigo', $codigos)
            ->exists();
    }


    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }


    public function isProfesor(): bool
    {
        return $this->hasRole('profesor');
    }


    public function isEstudiante(): bool
    {
        return $this->hasRole('estudiante');
    }


    /*
    |--------------------------------------------------------------------------
    | Estado de la cuenta
    |--------------------------------------------------------------------------
    */

    public function isActivo(): bool
    {
        return $this->activo;
    }


    /*
    |--------------------------------------------------------------------------
    | Estado del perfil de profesor
    |--------------------------------------------------------------------------
    */

    public function isProfesorActivo(): bool
    {
        return $this->isActivo()
            && $this->isProfesor()
            && $this->profesor()
                ->where('activo', true)
                ->exists();
    }


    /*
    |--------------------------------------------------------------------------
    | Estado del perfil de estudiante
    |--------------------------------------------------------------------------
    */

    public function isEstudianteActivo(): bool
    {
        return $this->isActivo()
            && $this->isEstudiante()
            && $this->estudiante()
                ->where('activo', true)
                ->exists();
    }


    /*
    |--------------------------------------------------------------------------
    | Habilitación para contratar servicios
    |--------------------------------------------------------------------------
    */

    public function puedeComprar(): bool
    {
        return $this->isEstudianteActivo()
            && $this->hasVerifiedEmail();
    }


    /*
    |--------------------------------------------------------------------------
    | Filtros de consulta
    |--------------------------------------------------------------------------
    */

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where(
            'users.activo',
            true
        );
    }


    public function scopeInactivos(Builder $query): Builder
    {
        return $query->where(
            'users.activo',
            false
        );
    }


    public function scopeConRol(
        Builder $query,
        string $codigo
    ): Builder {

        return $query->whereHas(
            'roles',
            function (Builder $query) use ($codigo) {

                $query->where(
                    'roles.codigo',
                    $codigo
                );

            }
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Registrar último acceso
    |--------------------------------------------------------------------------
    */

    public function registrarAcceso(): void
    {
        $this->ultimo_acceso = now();

        $this->save();
    }
}