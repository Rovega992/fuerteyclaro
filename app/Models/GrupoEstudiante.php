<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GrupoEstudiante extends Model
{
    /*
    |--------------------------------------------------------------------------
    | Tabla
    |--------------------------------------------------------------------------
    */

    protected $table = 'grupo_estudiantes';

    /*
    |--------------------------------------------------------------------------
    | Constantes de estado
    |--------------------------------------------------------------------------
    */

    public const ESTADO_ACTIVO = 'activo';

    public const ESTADO_EN_GRACIA = 'en_gracia';

    public const ESTADO_FINALIZADO = 'finalizado';

    /*
    |--------------------------------------------------------------------------
    | Constantes de origen
    |--------------------------------------------------------------------------
    */

    public const ORIGEN_ESTUDIANTE = 'estudiante';

    public const ORIGEN_ADMINISTRACION = 'administracion';

    /*
    |--------------------------------------------------------------------------
    | Motivos de egreso
    |--------------------------------------------------------------------------
    */

    public const MOTIVO_CAMBIO_GRUPO = 'cambio_grupo';

    public const MOTIVO_GRACIA_VENCIDA = 'gracia_vencida';

    public const MOTIVO_BAJA_ADMINISTRATIVA = 'baja_administrativa';

    public const MOTIVO_GRUPO_FINALIZADO = 'grupo_finalizado';

    public const MOTIVO_OTRO = 'otro';

    /*
    |--------------------------------------------------------------------------
    | Campos de asignación masiva
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'grupo_id',
        'estudiante_id',
        'estado',
        'origen',
        'fecha_ingreso',
        'fecha_egreso',
        'gracia_inicio_at',
        'gracia_fin_at',
        'motivo_egreso',
        'asignado_por',
        'desvinculado_por',
        'observaciones',
    ];

    /*
    |--------------------------------------------------------------------------
    | Atributos internos
    |--------------------------------------------------------------------------
    */

    protected $hidden = [
        'estudiante_vigente_id',
    ];

    /*
    |--------------------------------------------------------------------------
    | Conversión de atributos
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [
            'fecha_ingreso' => 'immutable_datetime',
            'fecha_egreso' => 'immutable_datetime',
            'gracia_inicio_at' => 'immutable_datetime',
            'gracia_fin_at' => 'immutable_datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relaciones
    |--------------------------------------------------------------------------
    */

    public function grupo(): BelongsTo
    {
        return $this->belongsTo(
            Grupo::class,
            'grupo_id'
        );
    }

    public function estudiante(): BelongsTo
    {
        return $this->belongsTo(
            Estudiante::class,
            'estudiante_id'
        );
    }

    public function usuarioAsignacion(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'asignado_por'
        );
    }

    public function usuarioDesvinculacion(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'desvinculado_por'
        );
    }

    public function participaciones(): HasMany
    {
        return $this->hasMany(
            EncuentroEstudiante::class,
            'grupo_estudiante_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Ámbitos de consulta
    |--------------------------------------------------------------------------
    */

    public function scopeActivos(
        Builder $query
    ): Builder {
        return $query->where(
            'estado',
            self::ESTADO_ACTIVO
        );
    }

    public function scopeEnGracia(
        Builder $query
    ): Builder {
        return $query->where(
            'estado',
            self::ESTADO_EN_GRACIA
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

    public function scopeVigentes(
        Builder $query
    ): Builder {
        return $query->whereIn('estado', [
            self::ESTADO_ACTIVO,
            self::ESTADO_EN_GRACIA,
        ]);
    }

    public function scopeDelGrupo(
        Builder $query,
        int $grupoId
    ): Builder {
        return $query->where(
            'grupo_id',
            $grupoId
        );
    }

    public function scopeDelEstudiante(
        Builder $query,
        int $estudianteId
    ): Builder {
        return $query->where(
            'estudiante_id',
            $estudianteId
        );
    }

    public function scopeGraciaVencida(
        Builder $query
    ): Builder {
        return $query
            ->where('estado', self::ESTADO_EN_GRACIA)
            ->whereNotNull('gracia_fin_at')
            ->where('gracia_fin_at', '<=', now('UTC'));
    }

    public function scopeGraciaVigente(
        Builder $query
    ): Builder {
        $ahora = now('UTC');

        return $query
            ->where('estado', self::ESTADO_EN_GRACIA)
            ->whereNotNull('gracia_inicio_at')
            ->whereNotNull('gracia_fin_at')
            ->where('gracia_inicio_at', '<=', $ahora)
            ->where('gracia_fin_at', '>', $ahora);
    }

    public function scopeOrdenados(
        Builder $query
    ): Builder {
        return $query
            ->orderByDesc('fecha_ingreso')
            ->orderByDesc('id');
    }

    /*
    |--------------------------------------------------------------------------
    | Métodos de estado
    |--------------------------------------------------------------------------
    */

    public function estaActivo(): bool
    {
        return $this->estado === self::ESTADO_ACTIVO;
    }

    public function estaEnGracia(): bool
    {
        return $this->estado === self::ESTADO_EN_GRACIA;
    }

    public function estaFinalizado(): bool
    {
        return $this->estado === self::ESTADO_FINALIZADO;
    }

    public function tienePertenenciaVigente(): bool
    {
        return $this->estaActivo()
            || $this->estaEnGracia();
    }

    public function ocupaCupo(): bool
    {
        return $this->tienePertenenciaVigente();
    }

    /*
    |--------------------------------------------------------------------------
    | Período de gracia
    |--------------------------------------------------------------------------
    */

    public function tieneGraciaVigente(): bool
    {
        $ahora = now('UTC');

        return $this->estaEnGracia()
            && $this->gracia_inicio_at !== null
            && $this->gracia_fin_at !== null
            && $this->gracia_inicio_at->lte($ahora)
            && $this->gracia_fin_at->gt($ahora);
    }

    public function tieneGraciaVencida(): bool
    {
        return $this->estaEnGracia()
            && $this->gracia_fin_at !== null
            && $this->gracia_fin_at->lte(now('UTC'));
    }

    public function diasGraciaRestantes(): int
    {
        if (!$this->tieneGraciaVigente()) {
            return 0;
        }

        $segundosRestantes = now('UTC')
            ->diffInSeconds($this->gracia_fin_at);

        return max(
            0,
            (int) ceil($segundosRestantes / 86400)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Antigüedad dentro del grupo
    |--------------------------------------------------------------------------
    */

    public function diasPertenencia(): int
    {
        $fechaFin = $this->fecha_egreso
            ?? now('UTC');

        return max(
            0,
            (int) $this->fecha_ingreso
                ->diffInDays($fechaFin)
        );
    }
}