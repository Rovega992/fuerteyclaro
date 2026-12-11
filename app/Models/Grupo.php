<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Grupo extends Model
{
    /*
    |--------------------------------------------------------------------------
    | Tabla
    |--------------------------------------------------------------------------
    */

    protected $table = 'grupos';

    /*
    |--------------------------------------------------------------------------
    | Constantes
    |--------------------------------------------------------------------------
    */

    public const ESTADO_BORRADOR = 'borrador';

    public const ESTADO_EN_FORMACION = 'en_formacion';

    public const ESTADO_ACTIVO = 'activo';

    public const ESTADO_SUSPENDIDO = 'suspendido';

    public const ESTADO_FINALIZADO = 'finalizado';

    public const ORIGEN_ADMINISTRACION = 'administracion';

    public const ORIGEN_AUTOMATICO = 'automatico';

    /*
    |--------------------------------------------------------------------------
    | Campos de asignación masiva
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'disponibilidad_id',
        'nombre',
        'descripcion',
        'nivel_espanol',
        'dia_semana',
        'hora_inicio',
        'hora_fin',
        'zona_horaria',
        'cupo_maximo',
        'cupo_minimo',
        'estado',
        'inscripciones_abiertas',
        'fecha_inicio',
        'fecha_finalizacion',
        'origen',
        'enlace_reunion',
        'observaciones',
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
            'cupo_maximo' => 'integer',
            'cupo_minimo' => 'integer',
            'inscripciones_abiertas' => 'boolean',
            'fecha_inicio' => 'immutable_date',
            'fecha_finalizacion' => 'immutable_date',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Eventos del modelo
    |--------------------------------------------------------------------------
    */

    protected static function booted(): void
    {
        static::creating(function (Grupo $grupo) {

            if (empty($grupo->uuid)) {
                $grupo->uuid = (string) Str::uuid();
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Identificador público
    |--------------------------------------------------------------------------
    */

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /*
    |--------------------------------------------------------------------------
    | Relaciones
    |--------------------------------------------------------------------------
    */

    public function disponibilidad(): BelongsTo
    {
        return $this->belongsTo(
            Disponibilidad::class,
            'disponibilidad_id'
        );
    }

    public function integrantes(): HasMany
    {
        return $this->hasMany(
            GrupoEstudiante::class,
            'grupo_id'
        );
    }

    public function integrantesActivos(): HasMany
    {
        return $this->integrantes()
            ->where('estado', 'activo');
    }

    public function integrantesEnGracia(): HasMany
    {
        return $this->integrantes()
            ->where('estado', 'en_gracia');
    }

    public function integrantesVigentes(): HasMany
    {
        return $this->integrantes()
            ->whereIn('estado', [
                'activo',
                'en_gracia',
            ]);
    }

    public function encuentros(): HasMany
    {
        return $this->hasMany(
            Encuentro::class,
            'grupo_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Ámbitos de consulta
    |--------------------------------------------------------------------------
    */

    public function scopeBorradores(
        Builder $query
    ): Builder {
        return $query->where(
            'estado',
            self::ESTADO_BORRADOR
        );
    }

    public function scopeEnFormacion(
        Builder $query
    ): Builder {
        return $query->where(
            'estado',
            self::ESTADO_EN_FORMACION
        );
    }

    public function scopeActivos(
        Builder $query
    ): Builder {
        return $query->where(
            'estado',
            self::ESTADO_ACTIVO
        );
    }

    public function scopeSuspendidos(
        Builder $query
    ): Builder {
        return $query->where(
            'estado',
            self::ESTADO_SUSPENDIDO
        );
    }

    public function scopeFinalizados(
        Builder $query
    ): Builder {
        return $query->where(
            'estado',
            self::ESTADO_FINALIZADO
        );
    }

    public function scopeConInscripcionesAbiertas(
        Builder $query
    ): Builder {
        return $query
            ->where('inscripciones_abiertas', true)
            ->whereIn('estado', [
                self::ESTADO_EN_FORMACION,
                self::ESTADO_ACTIVO,
            ]);
    }

    public function scopeDelDia(
        Builder $query,
        int $dia
    ): Builder {
        return $query->where('dia_semana', $dia);
    }

    public function scopeOrdenados(
        Builder $query
    ): Builder {
        return $query
            ->orderBy('dia_semana')
            ->orderBy('hora_inicio')
            ->orderBy('nombre');
    }

    /*
    |--------------------------------------------------------------------------
    | Métodos de estado
    |--------------------------------------------------------------------------
    */

    public function esBorrador(): bool
    {
        return $this->estado === self::ESTADO_BORRADOR;
    }

    public function estaEnFormacion(): bool
    {
        return $this->estado === self::ESTADO_EN_FORMACION;
    }

    public function estaActivo(): bool
    {
        return $this->estado === self::ESTADO_ACTIVO;
    }

    public function estaSuspendido(): bool
    {
        return $this->estado === self::ESTADO_SUSPENDIDO;
    }

    public function estaFinalizado(): bool
    {
        return $this->estado === self::ESTADO_FINALIZADO;
    }

    /*
    |--------------------------------------------------------------------------
    | Control de cupos
    |--------------------------------------------------------------------------
    */

    public function cuposOcupados(): int
    {
        return $this->integrantesVigentes()->count();
    }

    public function cuposDisponibles(): int
    {
        return max(
            0,
            $this->cupo_maximo - $this->cuposOcupados()
        );
    }

    public function tieneCupoDisponible(): bool
    {
        return $this->cuposDisponibles() > 0;
    }

    public function estaCompleto(): bool
    {
        return !$this->tieneCupoDisponible();
    }

    public function alcanzoCupoMinimo(): bool
    {
        return $this->integrantesActivos()->count()
            >= $this->cupo_minimo;
    }

    public function puedeRecibirEstudiantes(): bool
    {
        return $this->inscripciones_abiertas
            && (
                $this->estaEnFormacion()
                || $this->estaActivo()
            )
            && $this->tieneCupoDisponible();
    }

    /*
    |--------------------------------------------------------------------------
    | Horarios
    |--------------------------------------------------------------------------
    */

    public function nombreDia(): string
    {
        return Disponibilidad::DIAS_SEMANA[
            $this->dia_semana
        ] ?? 'Día inválido';
    }

    public function horarioFormateado(): string
    {
        return substr($this->hora_inicio, 0, 5)
            . ' - '
            . substr($this->hora_fin, 0, 5);
    }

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