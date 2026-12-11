<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class CreditoClase extends Model
{
    /*
    |--------------------------------------------------------------------------
    | Tabla
    |--------------------------------------------------------------------------
    */

    protected $table = 'creditos_clases';

    /*
    |--------------------------------------------------------------------------
    | Constantes de estado
    |--------------------------------------------------------------------------
    */

    public const ESTADO_DISPONIBLE = 'disponible';

    public const ESTADO_RESERVADO = 'reservado';

    public const ESTADO_CONSUMIDO = 'consumido';

    public const ESTADO_VENCIDO = 'vencido';

    public const ESTADO_REVOCADO = 'revocado';

    /*
    |--------------------------------------------------------------------------
    | Campos de asignación masiva
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'estudiante_id',
        'orden_item_id',
        'pago_id',
        'numero_credito',
        'encuentro_id',
        'estado',
        'generado_at',
        'vence_at',
        'reservado_at',
        'consumido_at',
        'revocado_at',
        'motivo_revocacion',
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
            'numero_credito' => 'integer',
            'generado_at' => 'immutable_datetime',
            'vence_at' => 'immutable_datetime',
            'reservado_at' => 'immutable_datetime',
            'consumido_at' => 'immutable_datetime',
            'revocado_at' => 'immutable_datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Eventos del modelo
    |--------------------------------------------------------------------------
    */

    protected static function booted(): void
    {
        static::creating(function (CreditoClase $credito) {

            if (empty($credito->uuid)) {
                $credito->uuid = (string) Str::uuid();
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

    public function estudiante(): BelongsTo
    {
        return $this->belongsTo(
            Estudiante::class,
            'estudiante_id'
        );
    }

    public function ordenItem(): BelongsTo
    {
        return $this->belongsTo(
            OrdenItem::class,
            'orden_item_id'
        );
    }

    public function pago(): BelongsTo
    {
        return $this->belongsTo(
            Pago::class,
            'pago_id'
        );
    }

    public function encuentro(): BelongsTo
    {
        return $this->belongsTo(
            Encuentro::class,
            'encuentro_id'
        );
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(
            MovimientoCredito::class,
            'credito_clase_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Ámbitos de consulta por estado
    |--------------------------------------------------------------------------
    */

    public function scopeDisponibles(
        Builder $query
    ): Builder {
        return $query->where(
            'estado',
            self::ESTADO_DISPONIBLE
        );
    }

    public function scopeReservados(
        Builder $query
    ): Builder {
        return $query->where(
            'estado',
            self::ESTADO_RESERVADO
        );
    }

    public function scopeConsumidos(
        Builder $query
    ): Builder {
        return $query->where(
            'estado',
            self::ESTADO_CONSUMIDO
        );
    }

    public function scopeVencidos(
        Builder $query
    ): Builder {
        return $query->where(
            'estado',
            self::ESTADO_VENCIDO
        );
    }

    public function scopeRevocados(
        Builder $query
    ): Builder {
        return $query->where(
            'estado',
            self::ESTADO_REVOCADO
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Ámbitos de consulta por relaciones
    |--------------------------------------------------------------------------
    */

    public function scopeDelEstudiante(
        Builder $query,
        int $estudianteId
    ): Builder {
        return $query->where(
            'estudiante_id',
            $estudianteId
        );
    }

    public function scopeDelPago(
        Builder $query,
        int $pagoId
    ): Builder {
        return $query->where(
            'pago_id',
            $pagoId
        );
    }

    public function scopeDelItem(
        Builder $query,
        int $ordenItemId
    ): Builder {
        return $query->where(
            'orden_item_id',
            $ordenItemId
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Control de vigencia
    |--------------------------------------------------------------------------
    */

    public function scopeDisponiblesVigentes(
        Builder $query
    ): Builder {
        return $query
            ->disponibles()
            ->whereNull('encuentro_id')
            ->where('vence_at', '>', now('UTC'));
    }

    public function scopePendientesDeVencimiento(
        Builder $query
    ): Builder {
        return $query
            ->disponibles()
            ->whereNull('encuentro_id')
            ->where('vence_at', '<=', now('UTC'));
    }

    public function scopeProximosAVencer(
        Builder $query,
        int $dias = 3
    ): Builder {
        if ($dias < 0) {
            throw new \InvalidArgumentException(
                'La cantidad de días no puede ser negativa.'
            );
        }

        $ahora = now('UTC');

        return $query
            ->disponibles()
            ->whereNull('encuentro_id')
            ->where('vence_at', '>', $ahora)
            ->where(
                'vence_at',
                '<=',
                $ahora->copy()->addDays($dias)
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Ordenamiento
    |--------------------------------------------------------------------------
    */

    public function scopePorVencimiento(
        Builder $query
    ): Builder {
        return $query
            ->orderBy('vence_at')
            ->orderBy('generado_at')
            ->orderBy('id');
    }

    public function scopeOrdenados(
        Builder $query
    ): Builder {
        return $query
            ->orderByDesc('generado_at')
            ->orderBy('numero_credito')
            ->orderBy('id');
    }

    /*
    |--------------------------------------------------------------------------
    | Métodos de estado
    |--------------------------------------------------------------------------
    */

    public function estaDisponible(): bool
    {
        return $this->estado
            === self::ESTADO_DISPONIBLE;
    }

    public function estaReservado(): bool
    {
        return $this->estado
            === self::ESTADO_RESERVADO;
    }

    public function estaConsumido(): bool
    {
        return $this->estado
            === self::ESTADO_CONSUMIDO;
    }

    public function estaVencido(): bool
    {
        return $this->estado
            === self::ESTADO_VENCIDO;
    }

    public function estaRevocado(): bool
    {
        return $this->estado
            === self::ESTADO_REVOCADO;
    }

    /*
    |--------------------------------------------------------------------------
    | Métodos de vigencia
    |--------------------------------------------------------------------------
    */

    public function tienePlazoVigente(): bool
    {
        return $this->vence_at->gt(now('UTC'));
    }

    public function tienePlazoVencido(): bool
    {
        return $this->vence_at->lte(now('UTC'));
    }

    public function puedeReservarse(): bool
    {
        return $this->estaDisponible()
            && $this->tienePlazoVigente()
            && !$this->tieneEncuentroAsignado();
    }

    public function requiereVencimiento(): bool
    {
        return $this->estaDisponible()
            && $this->tienePlazoVencido()
            && !$this->tieneEncuentroAsignado();
    }

    public function diasRestantes(): int
    {
        $segundos = now('UTC')
            ->diffInSeconds($this->vence_at, false);

        return max(
            0,
            (int) ceil($segundos / 86400)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Control de encuentros
    |--------------------------------------------------------------------------
    */

    public function tieneEncuentroAsignado(): bool
    {
        return $this->encuentro_id !== null;
    }

    /*
    |--------------------------------------------------------------------------
    | Identificación del producto contratado
    |--------------------------------------------------------------------------
    */

    public function nombreProducto(
        string $idioma = 'es'
    ): string {
        return $idioma === 'en'
            ? $this->ordenItem->nombre_en
            : $this->ordenItem->nombre_es;
    }
}