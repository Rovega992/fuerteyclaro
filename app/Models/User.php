<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Campos permitidos para asignación masiva.
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * Campos ocultos en la serialización.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Conversión de atributos.
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Roles asignados al usuario.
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

    /**
     * Verificar si el usuario tiene un rol determinado.
     */
    public function hasRole(string $codigo): bool
    {
        return $this->roles()
            ->where('roles.codigo', $codigo)
            ->exists();
    }

    /**
     * Verificar si el usuario tiene al menos uno
     * de los roles indicados.
     */
    public function hasAnyRole(array $codigos): bool
    {
        return $this->roles()
            ->whereIn('roles.codigo', $codigos)
            ->exists();
    }

    /**
     * Verificar si el usuario es administrador.
     */
    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    /**
     * Verificar si el usuario es profesor.
     */
    public function isProfesor(): bool
    {
        return $this->hasRole('profesor');
    }

    /**
     * Verificar si el usuario es estudiante.
     */
    public function isEstudiante(): bool
    {
        return $this->hasRole('estudiante');
    }
}