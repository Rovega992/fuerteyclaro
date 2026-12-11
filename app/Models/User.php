<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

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

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $attributes = [
        'activo' => true,
        'idioma' => 'es',
        'zona_horaria' => 'UTC',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'activo' => 'boolean',
            'ultimo_acceso' => 'datetime',
        ];
    }

    /* Relaciones con roles y perfiles */

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            Role::class, 'role_user', 'user_id', 'role_id'
        )->withTimestamps();
    }

    public function profesor(): HasOne
    {
        return $this->hasOne(Profesor::class, 'user_id');
    }

    public function estudiante(): HasOne
    {
        return $this->hasOne(Estudiante::class, 'user_id');
    }

    /* Verificación de roles */

    public function hasRole(string $codigo): bool
    {
        return $this->roles()->where('roles.codigo', $codigo)->exists();
    }

    public function hasAnyRole(array $codigos): bool
    {
        return $this->roles()->whereIn('roles.codigo', $codigos)->exists();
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

    /* Estado administrativo y habilitación de acceso */

    public function isActivo(): bool
    {
        return $this->activo;
    }

    public function puedeAcceder(): bool
    {
        return $this->isActivo()
            && (!$this->tieneActivacionCuenta() || $this->tieneCuentaActivada());
    }

    public function isProfesorActivo(): bool
    {
        return $this->isActivo()
            && $this->isProfesor()
            && $this->profesor()->where('activo', true)->exists();
    }

    public function isEstudianteActivo(): bool
    {
        return $this->isActivo()
            && $this->isEstudiante()
            && $this->estudiante()->where('activo', true)->exists();
    }

    public function puedeComprar(): bool
    {
        return $this->isEstudianteActivo()
            && $this->hasVerifiedEmail()
            && $this->puedeAcceder();
    }

    /* Relaciones comerciales */

    public function ordenes(): HasMany
    {
        return $this->hasMany(Orden::class, 'user_id');
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class, 'user_id');
    }

    public function suscripciones(): HasMany
    {
        return $this->hasMany(Suscripcion::class, 'user_id');
    }

    /* Activaciones de cuenta */

    public function activacionesCuenta(): HasMany
    {
        return $this->hasMany(ActivacionCuenta::class, 'user_id');
    }

    public function ultimaActivacionCuenta(): HasOne
    {
        return $this->hasOne(ActivacionCuenta::class, 'user_id')->latestOfMany();
    }

    public function tieneActivacionCuenta(): bool
    {
        return $this->activacionesCuenta()->exists();
    }

    public function tieneActivacionPendiente(): bool
    {
        return $this->tieneActivacionCuenta()
            && !$this->activacionesCuenta()->activadas()->exists();
    }

    public function tieneActivacionVigente(): bool
    {
        return $this->tieneActivacionPendiente()
            && $this->activacionesCuenta()->vigentes()->exists();
    }

    public function tieneCuentaActivada(): bool
    {
        return $this->hasVerifiedEmail()
            && $this->activacionesCuenta()->activadas()->exists();
    }

    /* Filtros de consulta */

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('users.activo', true);
    }

    public function scopeInactivos(Builder $query): Builder
    {
        return $query->where('users.activo', false);
    }

    public function scopeConRol(Builder $query, string $codigo): Builder
    {
        return $query->whereHas('roles', function (Builder $query) use ($codigo) {
            $query->where('roles.codigo', $codigo);
        });
    }

    /* Registrar último acceso */

    public function registrarAcceso(): void
    {
        $this->ultimo_acceso = now();
        $this->save();
    }
}
