<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PeriodoMembresia extends Model
{
    /*
    |--------------------------------------------------------------------------
    | Tabla
    |--------------------------------------------------------------------------
    */

    protected $table = 'periodos_membresias';

    /*
    |--------------------------------------------------------------------------
    | Constantes de estado
    |--------------------------------------------------------------------------
    */

    public const ESTADO_PENDIENTE = 'pendiente';

    public const ESTADO_VIGENTE = 'vigente';

    public const ESTADO_VENCIDO = 'vencido';

    public const ESTADO_REVOCADO = 'revocado';

    /*
    |--------------------------------------------------------------------------
    | Constantes de tipo
    |--------------------------------------------------------------------------
    */

    public const TIPO_INICIAL = 'inicial';

    public const TIPO_RENOVACION = 'renovacion';

    /*
    |--------------------------------------------------------------------------
    | Intervalos de facturación
    |--------------------------------------------------------------------------
    */

    public const INTERVALO_MENSUAL = 'mensual';

    public const INTERVALO_ANUAL = 'anual';

    /*
    |--------------------------------------------------------------------------
    | Campos de asignación masiva
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'estudiante_id',
        'suscripcion_id',
        'orden_item_id',
        'pago_id',
        'tipo',
        'intervalo_facturacion',
        'intervalo_cantidad',
        'inicio_at',
        'fin_at',
        'estado',
        'generado_at',
        'revocado_at',
        'revocado_por',
        'pago_reembolso_id',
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
            'intervalo_cantidad' => 'integer',
            'inicio_at' => 'immutable_datetime',
            'fin_at' => 'immutable_datetime',
            'generado_at' => 'immutable_datetime',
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
        static::creating(function (PeriodoMembresia $periodo) {

            if (empty($periodo->uuid)) {
                $periodo->uuid = (string) Str::uuid();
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

    public function suscripcion(): BelongsTo
    {
        return $this->belongsTo(
            Suscripcion::class,
            'suscripcion_id'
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

    public function usuarioRevocacion(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'revocado_por'
        );
    }

    public function pagoReembolso(): BelongsTo
    {
        return $this->belongsTo(
            PagoReembolso::class,
            'pago_reembolso_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Ámbitos de consulta por estado
    |--------------------------------------------------------------------------
    */

    public function scopePendientes(
        Builder $query
    ): Builder {
        return $query->where(
            'estado',
            self::ESTADO_PENDIENTE
        );
    }

    public function scopeVigentes(
        Builder $query
    ): Builder {
        return $query->where(
            'estado',
            self::ESTADO_VIGENTE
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

    public function scopeNoRevocados(
        Builder $query
    ): Builder {
        return $query->where(
            'estado',
            '!=',
            self::ESTADO_REVOCADO
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Ámbitos de consulta por tipo
    |--------------------------------------------------------------------------
    */

    public function scopeIniciales(
        Builder $query
    ): Builder {
        return $query->where(
            'tipo',
            self::TIPO_INICIAL
        );
    }

    public function scopeRenovaciones(
        Builder $query
    ): Builder {
        return $query->where(
            'tipo',
            self::TIPO_RENOVACION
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

    public function scopeDeSuscripcion(
        Builder $query,
        int $suscripcionId
    ): Builder {
        return $query->where(
            'suscripcion_id',
            $suscripcionId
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

    /*
    |--------------------------------------------------------------------------
    | Cobertura temporal
    |--------------------------------------------------------------------------
    */

    public function scopeConCoberturaEn(
        Builder $query,
        CarbonInterface $fecha
    ): Builder {
        $fechaUtc = $fecha->copy()->utc();

        return $query
            ->noRevocados()
            ->where('inicio_at', '<=', $fechaUtc)
            ->where('fin_at', '>', $fechaUtc);
    }

    public function scopeConCoberturaActual(
        Builder $query
    ): Builder {
        return $query->conCoberturaEn(
            now('UTC')
        );
    }

    public function scopeFuturos(
        Builder $query
    ): Builder {
        return $query
            ->noRevocados()
            ->where('inicio_at', '>', now('UTC'));
    }

    public function scopeSuperpuestos(
        Builder $query,
        CarbonInterface $inicio,
        CarbonInterface $fin
    ): Builder {
        return $query
            ->noRevocados()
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

    /*
    |--------------------------------------------------------------------------
    | Actualización de estados
    |--------------------------------------------------------------------------
    */

    public function scopePendientesDeActivacion(
        Builder $query
    ): Builder {
        $ahora = now('UTC');

        return $query
            ->pendientes()
            ->where('inicio_at', '<=', $ahora)
            ->where('fin_at', '>', $ahora);
    }

    public function scopePendientesDeVencimiento(
        Builder $query
    ): Builder {
        return $query
            ->whereIn('estado', [
                self::ESTADO_PENDIENTE,
                self::ESTADO_VIGENTE,
            ])
            ->where('fin_at', '<=', now('UTC'));
    }

    /*
    |--------------------------------------------------------------------------
    | Ordenamiento
    |--------------------------------------------------------------------------
    */

    public function scopeCronologicos(
        Builder $query
    ): Builder {
        return $query
            ->orderBy('inicio_at')
            ->orderBy('id');
    }

    public function scopeRecientes(
        Builder $query
    ): Builder {
        return $query
            ->orderByDesc('inicio_at')
            ->orderByDesc('id');
    }

    /*
    |--------------------------------------------------------------------------
    | Métodos de estado
    |--------------------------------------------------------------------------
    */

    public function estaPendiente(): bool
    {
        return $this->estado
            === self::ESTADO_PENDIENTE;
    }

    public function estaVigente(): bool
    {
        return $this->estado
            === self::ESTADO_VIGENTE;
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
    | Métodos de tipo
    |--------------------------------------------------------------------------
    */

    public function esInicial(): bool
    {
        return $this->tipo
            === self::TIPO_INICIAL;
    }

    public function esRenovacion(): bool
    {
        return $this->tipo
            === self::TIPO_RENOVACION;
    }

    public function esMensual(): bool
    {
        return $this->intervalo_facturacion
            === self::INTERVALO_MENSUAL;
    }

    public function esAnual(): bool
    {
        return $this->intervalo_facturacion
            === self::INTERVALO_ANUAL;
    }

    /*
    |--------------------------------------------------------------------------
    | Métodos temporales
    |--------------------------------------------------------------------------
    */

    public function haComenzado(): bool
    {
        return $this->inicio_at->lte(
            now('UTC')
        );
    }

    public function haFinalizado(): bool
    {
        return $this->fin_at->lte(
            now('UTC')
        );
    }

    public function esFuturo(): bool
    {
        return $this->inicio_at->gt(
            now('UTC')
        );
    }

    public function cubreFecha(
        CarbonInterface $fecha
    ): bool {
        return !$this->estaRevocado()
            && $this->inicio_at->lte($fecha)
            && $this->fin_at->gt($fecha);
    }

    public function tieneCoberturaActual(): bool
    {
        return $this->cubreFecha(
            now('UTC')
        );
    }

    public function seSuperponeCon(
        CarbonInterface $inicio,
        CarbonInterface $fin
    ): bool {
        return !$this->estaRevocado()
            && $this->inicio_at->lt($fin)
            && $this->fin_at->gt($inicio);
    }

    /*
    |--------------------------------------------------------------------------
    | Control de cobertura de encuentros
    |--------------------------------------------------------------------------
    */

    public function cubreEncuentro(
        Encuentro $encuentro
    ): bool {
        return $encuentro->esGrupal()
            && $this->cubreFecha(
                $encuentro->inicio_at
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Duración del período
    |--------------------------------------------------------------------------
    */

    public function duracionDias(): int
    {
        return max(
            0,
            (int) $this->inicio_at
                ->diffInDays($this->fin_at)
        );
    }

    public function diasRestantes(): int
    {
        $ahora = now('UTC');

        if (!$this->cubreFecha($ahora)) {
            return 0;
        }

        $segundos = $ahora
            ->diffInSeconds($this->fin_at, false);

        return max(
            0,
            (int) ceil($segundos / 86400)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Estado temporal calculado
    |--------------------------------------------------------------------------
    */

    public function obtenerEstadoTemporal(): string
    {
        if ($this->estaRevocado()) {
            return self::ESTADO_REVOCADO;
        }

        $ahora = now('UTC');

        if ($this->fin_at->lte($ahora)) {
            return self::ESTADO_VENCIDO;
        }

        if ($this->inicio_at->gt($ahora)) {
            return self::ESTADO_PENDIENTE;
        }

        return self::ESTADO_VIGENTE;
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