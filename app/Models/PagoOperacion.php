<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PagoOperacion extends Model
{
    use HasFactory;

    protected $table = 'pagos_operaciones';

    /*
    |--------------------------------------------------------------------------
    | PROVEEDORES
    |--------------------------------------------------------------------------
    */

    public const PROVEEDOR_PAYPAL = 'paypal';

    /*
    |--------------------------------------------------------------------------
    | ENTORNOS
    |--------------------------------------------------------------------------
    */

    public const ENTORNO_SANDBOX = 'sandbox';

    public const ENTORNO_LIVE = 'live';

    /*
    |--------------------------------------------------------------------------
    | TIPOS DE OPERACIÓN
    |--------------------------------------------------------------------------
    */

    public const OPERACION_CREAR_ORDEN = 'crear_orden';

    public const OPERACION_CAPTURAR_ORDEN = 'capturar_orden';

    public const OPERACION_CONSULTAR_ORDEN = 'consultar_orden';

    public const OPERACION_CREAR_PRODUCTO = 'crear_producto';

    public const OPERACION_CREAR_PLAN = 'crear_plan';

    public const OPERACION_CREAR_SUSCRIPCION = 'crear_suscripcion';

    public const OPERACION_CONSULTAR_SUSCRIPCION = 'consultar_suscripcion';

    public const OPERACION_CANCELAR_SUSCRIPCION = 'cancelar_suscripcion';

    public const OPERACION_REEMBOLSAR_PAGO = 'reembolsar_pago';

    /*
    |--------------------------------------------------------------------------
    | ESTADOS
    |--------------------------------------------------------------------------
    */

    public const ESTADO_PENDIENTE = 'pendiente';

    public const ESTADO_PROCESANDO = 'procesando';

    public const ESTADO_EXITOSA = 'exitosa';

    public const ESTADO_FALLIDA = 'fallida';

    public const ESTADO_INDETERMINADA = 'indeterminada';

    public const ESTADO_CANCELADA = 'cancelada';

    /*
    |--------------------------------------------------------------------------
    | PROTECCIÓN DE ATRIBUTOS
    |--------------------------------------------------------------------------
    */

    protected $guarded = ['*'];

    protected $hidden = [

        'clave_idempotencia',

        'clave_operacion',

        'solicitud',

        'respuesta',

        'mensaje_error',

        'observaciones',

    ];

    /*
    |--------------------------------------------------------------------------
    | VALORES PREDETERMINADOS
    |--------------------------------------------------------------------------
    */

    protected $attributes = [

        'proveedor' => self::PROVEEDOR_PAYPAL,

        'estado' => self::ESTADO_PENDIENTE,

        'intentos' => 0,

    ];

    /*
    |--------------------------------------------------------------------------
    | CONVERSIÓN DE ATRIBUTOS
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [

            'solicitud' => 'array',

            'respuesta' => 'array',

            'codigo_http' => 'integer',

            'intentos' => 'integer',

            'iniciada_at' => 'datetime',

            'ultimo_intento_at' => 'datetime',

            'finalizada_at' => 'datetime',

            'proximo_intento_at' => 'datetime',

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | EVENTOS DEL MODELO
    |--------------------------------------------------------------------------
    */

    protected static function booted(): void
    {
        static::creating(function (PagoOperacion $operacion) {

            if (blank($operacion->uuid)) {

                $operacion->uuid = (string) Str::uuid();

            }

            if (blank($operacion->clave_idempotencia)) {

                $operacion->clave_idempotencia =
                    (string) Str::uuid();

            }

        });
    }

    /*
    |--------------------------------------------------------------------------
    | IDENTIFICADOR PÚBLICO
    |--------------------------------------------------------------------------
    */

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /*
    |--------------------------------------------------------------------------
    | RELACIONES
    |--------------------------------------------------------------------------
    */

    public function orden(): BelongsTo
    {
        return $this->belongsTo(
            Orden::class,
            'orden_id'
        );
    }

    public function pago(): BelongsTo
    {
        return $this->belongsTo(
            Pago::class,
            'pago_id'
        );
    }

    public function suscripcion(): BelongsTo
    {
        return $this->belongsTo(Suscripcion::class, 'suscripcion_id');
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(
            Producto::class,
            'producto_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | PROVEEDOR Y ENTORNO
    |--------------------------------------------------------------------------
    */

    public function isPayPal(): bool
    {
        return $this->proveedor === self::PROVEEDOR_PAYPAL;
    }

    public function isSandbox(): bool
    {
        return $this->entorno === self::ENTORNO_SANDBOX;
    }

    public function isLive(): bool
    {
        return $this->entorno === self::ENTORNO_LIVE;
    }

    public function perteneceAlEntornoActual(): bool
    {
        return $this->isPayPal()
            && $this->entorno === config('paypal.mode');
    }

    public function perteneceAlComercioActual(): bool
    {
        $merchantId = config('paypal.merchant_id');

        return $this->perteneceAlEntornoActual()
            && filled($merchantId)
            && filled($this->merchant_id)
            && $this->merchant_id === $merchantId;
    }

    /*
    |--------------------------------------------------------------------------
    | COMPROBACIÓN DE ESTADOS
    |--------------------------------------------------------------------------
    */

    public function isPendiente(): bool
    {
        return $this->estado === self::ESTADO_PENDIENTE;
    }

    public function isProcesando(): bool
    {
        return $this->estado === self::ESTADO_PROCESANDO;
    }

    public function isExitosa(): bool
    {
        return $this->estado === self::ESTADO_EXITOSA;
    }

    public function isFallida(): bool
    {
        return $this->estado === self::ESTADO_FALLIDA;
    }

    public function isIndeterminada(): bool
    {
        return $this->estado === self::ESTADO_INDETERMINADA;
    }

    public function isCancelada(): bool
    {
        return $this->estado === self::ESTADO_CANCELADA;
    }

    public function isFinalizada(): bool
    {
        return $this->finalizada_at !== null;
    }

    /*
    |--------------------------------------------------------------------------
    | TIPOS DE OPERACIÓN
    |--------------------------------------------------------------------------
    */

    public function isCreacionOrden(): bool
    {
        return $this->operacion === self::OPERACION_CREAR_ORDEN;
    }

    public function isCapturaOrden(): bool
    {
        return $this->operacion === self::OPERACION_CAPTURAR_ORDEN;
    }

    public function isCreacionSuscripcion(): bool
    {
        return $this->operacion ===
            self::OPERACION_CREAR_SUSCRIPCION;
    }

    public function isCancelacionSuscripcion(): bool
    {
        return $this->operacion ===
            self::OPERACION_CANCELAR_SUSCRIPCION;
    }

    public function isReembolso(): bool
    {
        return $this->operacion ===
            self::OPERACION_REEMBOLSAR_PAGO;
    }

    /*
    |--------------------------------------------------------------------------
    | MÉTODOS HTTP
    |--------------------------------------------------------------------------
    */

    public function isConsulta(): bool
    {
        return strtoupper((string) $this->metodo_http) === 'GET';
    }

    public function isPost(): bool
    {
        return strtoupper((string) $this->metodo_http) === 'POST';
    }

    public function modificaRecurso(): bool
    {
        return in_array(
            strtoupper((string) $this->metodo_http),
            [
                'POST',
                'PUT',
                'PATCH',
                'DELETE',
            ],
            true
        );
    }

    /*
    |--------------------------------------------------------------------------
    | RESPUESTAS HTTP
    |--------------------------------------------------------------------------
    */

    public function tieneRespuestaHttp(): bool
    {
        return $this->codigo_http !== null;
    }

    public function tieneRespuestaHttpExitosa(): bool
    {
        return $this->tieneRespuestaHttp()
            && $this->codigo_http >= 200
            && $this->codigo_http < 300;
    }

    public function tieneErrorCliente(): bool
    {
        return $this->tieneRespuestaHttp()
            && $this->codigo_http >= 400
            && $this->codigo_http < 500;
    }

    public function tieneErrorServidor(): bool
    {
        return $this->tieneRespuestaHttp()
            && $this->codigo_http >= 500
            && $this->codigo_http < 600;
    }

    public function tieneLimiteSolicitudes(): bool
    {
        return $this->codigo_http === 429;
    }

    /*
    |--------------------------------------------------------------------------
    | IDENTIFICADORES EXTERNOS
    |--------------------------------------------------------------------------
    */

    public function tieneRecursoExterno(): bool
    {
        return filled($this->recurso_externo_id);
    }

    public function tieneClaveIdempotencia(): bool
    {
        return filled($this->clave_idempotencia);
    }

    public function tieneDebugId(): bool
    {
        return filled($this->paypal_debug_id);
    }

    /*
    |--------------------------------------------------------------------------
    | CONTROL DE EJECUCIÓN
    |--------------------------------------------------------------------------
    */

    public function puedeIniciarse(): bool
    {
        return $this->isPendiente()
            && !$this->isFinalizada()
            && $this->intentos === 0
            && $this->perteneceAlComercioActual()
            && $this->tieneClaveIdempotencia()
            && filled($this->clave_operacion);
    }

    public function tieneReintentoProgramado(): bool
    {
        return $this->proximo_intento_at !== null;
    }

    public function tieneReintentoVencido(): bool
    {
        return $this->tieneReintentoProgramado()
            && $this->proximo_intento_at->lte(now());
    }

    public function requiereConciliacion(): bool
    {
        return $this->isIndeterminada();
    }

    /*
    |--------------------------------------------------------------------------
    | CANDIDATOS A REINTENTO
    |--------------------------------------------------------------------------
    |
    | Este método no autoriza una nueva solicitud a PayPal.
    | El servicio deberá verificar previamente el estado
    | remoto, los límites y la vigencia de la idempotencia.
    |
    */

    public function esCandidataAReintento(): bool
    {
        return in_array(
            $this->estado,
            [
                self::ESTADO_FALLIDA,
                self::ESTADO_INDETERMINADA,
            ],
            true
        )
            && !$this->isFinalizada()
            && $this->perteneceAlComercioActual()
            && $this->tieneClaveIdempotencia()
            && $this->tieneReintentoVencido();
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES - PROVEEDORES Y ENTORNOS
    |--------------------------------------------------------------------------
    */

    public function scopePayPal(Builder $query): Builder
    {
        return $query->where(
            'proveedor',
            self::PROVEEDOR_PAYPAL
        );
    }

    public function scopeSandbox(Builder $query): Builder
    {
        return $query->where(
            'entorno',
            self::ENTORNO_SANDBOX
        );
    }

    public function scopeLive(Builder $query): Builder
    {
        return $query->where(
            'entorno',
            self::ENTORNO_LIVE
        );
    }

    public function scopeDelEntornoActual(
        Builder $query
    ): Builder {

        return $query->paypal()
            ->where(
                'entorno',
                config('paypal.mode')
            );
    }

    public function scopeDelComercioActual(
        Builder $query
    ): Builder {

        $merchantId = config('paypal.merchant_id');

        if (blank($merchantId)) {

            return $query->whereRaw('1 = 0');

        }

        return $query->delEntornoActual()
            ->where('merchant_id', $merchantId);
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES - ESTADOS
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

    public function scopeProcesando(
        Builder $query
    ): Builder {

        return $query->where(
            'estado',
            self::ESTADO_PROCESANDO
        );
    }

    public function scopeExitosas(
        Builder $query
    ): Builder {

        return $query->where(
            'estado',
            self::ESTADO_EXITOSA
        );
    }

    public function scopeFallidas(
        Builder $query
    ): Builder {

        return $query->where(
            'estado',
            self::ESTADO_FALLIDA
        );
    }

    public function scopeIndeterminadas(
        Builder $query
    ): Builder {

        return $query->where(
            'estado',
            self::ESTADO_INDETERMINADA
        );
    }

    public function scopeCanceladas(
        Builder $query
    ): Builder {

        return $query->where(
            'estado',
            self::ESTADO_CANCELADA
        );
    }

    public function scopeFinalizadas(
        Builder $query
    ): Builder {

        return $query->whereNotNull('finalizada_at');
    }

    public function scopePendientesDeConciliacion(
        Builder $query
    ): Builder {

        return $query->indeterminadas()
            ->delComercioActual()
            ->whereNull('finalizada_at');
    }

    public function scopeCandidatasAReintento(
        Builder $query
    ): Builder {

        return $query->delComercioActual()
            ->whereIn('estado', [
                self::ESTADO_FALLIDA,
                self::ESTADO_INDETERMINADA,
            ])
            ->whereNull('finalizada_at')
            ->whereNotNull('clave_idempotencia')
            ->where('clave_idempotencia', '!=', '')
            ->whereNotNull('proximo_intento_at')
            ->where('proximo_intento_at', '<=', now());
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES - RELACIONES Y OPERACIONES
    |--------------------------------------------------------------------------
    */

    public function scopePorOrden(
        Builder $query,
        int $ordenId
    ): Builder {

        return $query->where('orden_id', $ordenId);
    }

    public function scopePorPago(
        Builder $query,
        int $pagoId
    ): Builder {

        return $query->where('pago_id', $pagoId);
    }

    public function scopePorProducto(
        Builder $query,
        int $productoId
    ): Builder {

        return $query->where('producto_id', $productoId);
    }

    public function scopePorOperacion(
        Builder $query,
        string $operacion
    ): Builder {

        return $query->where('operacion', $operacion);
    }

    public function scopePorClaveOperacion(
        Builder $query,
        string $clave
    ): Builder {

        return $query->where('clave_operacion', $clave);
    }

    public function scopePorRecursoExterno(
        Builder $query,
        string $recursoId
    ): Builder {

        return $query->where(
            'recurso_externo_id',
            $recursoId
        );
    }

    public function scopeRecientes(
        Builder $query
    ): Builder {

        return $query->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    /*
    |--------------------------------------------------------------------------
    | VINCULACIÓN CON SUSCRIPCIONES
    |--------------------------------------------------------------------------
    */

    public function isConsultaSuscripcion(): bool
    {
        return $this->operacion === self::OPERACION_CONSULTAR_SUSCRIPCION;
    }

    public function requiereSuscripcion(): bool
    {
        return $this->isCreacionSuscripcion()
            || $this->isConsultaSuscripcion()
            || $this->isCancelacionSuscripcion();
    }

    public function tieneSuscripcionVinculada(): bool
    {
        return $this->suscripcion_id !== null;
    }

    public function tieneVinculacionSuscripcionValida(): bool
    {
        if (!$this->tieneSuscripcionVinculada()) {
            return !$this->requiereSuscripcion();
        }

        $suscripcion = $this->suscripcion;

        if ($suscripcion === null
            || $this->proveedor !== $suscripcion->proveedor
            || $this->entorno !== $suscripcion->entorno
            || blank($this->merchant_id)
            || $this->merchant_id !== $suscripcion->merchant_id
            || $this->orden_id === null
            || (int) $this->orden_id !== (int) $suscripcion->orden_id
        ) {
            return false;
        }

        if ($this->producto_id !== null
            && (int) $this->producto_id !== (int) $suscripcion->producto_id
        ) {
            return false;
        }

        if ($this->pago_id !== null) {
            $pago = $this->pago;

            if ($pago === null
                || (int) $pago->suscripcion_id !== (int) $suscripcion->id
                || !$pago->tieneVinculacionComercialValida()
            ) {
                return false;
            }
        }

        return true;
    }

    public function puedeIniciarseComoOperacionSuscripcion(): bool
    {
        if (!$this->requiereSuscripcion()
            || !$this->puedeIniciarse()
            || !$this->tieneVinculacionSuscripcionValida()
            || !$this->suscripcion->perteneceALaAplicacionActual()
        ) {
            return false;
        }

        if ($this->isCreacionSuscripcion()) {
            return $this->isPost()
                && $this->suscripcion->isCreando()
                && blank($this->suscripcion->paypal_subscription_id);
        }

        if ($this->isConsultaSuscripcion()) {
            return $this->isConsulta()
                && $this->suscripcion->puedeSincronizarse();
        }

        return $this->isPost()
            && $this->suscripcion->tieneSuscripcionPayPal()
            && $this->suscripcion->tieneCancelacionPendiente();
    }

    public function scopePorSuscripcion(Builder $query, int $suscripcionId): Builder
    {
        return $query->where('suscripcion_id', $suscripcionId);
    }

    public function scopeConSuscripcion(Builder $query): Builder
    {
        return $query->whereNotNull('suscripcion_id');
    }

    public function scopeSinSuscripcion(Builder $query): Builder
    {
        return $query->whereNull('suscripcion_id');
    }

    public function scopeOperacionesSuscripcion(Builder $query): Builder
    {
        return $query->whereIn('operacion', [
            self::OPERACION_CREAR_SUSCRIPCION,
            self::OPERACION_CONSULTAR_SUSCRIPCION,
            self::OPERACION_CANCELAR_SUSCRIPCION,
        ]);
    }
}