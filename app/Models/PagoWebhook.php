<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PagoWebhook extends Model
{
    use HasFactory;

    protected $table = 'pagos_webhooks';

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
    | ESTADOS DE VERIFICACIÓN
    |--------------------------------------------------------------------------
    */

    public const VERIFICACION_PENDIENTE = 'pendiente';

    public const VERIFICACION_VERIFICADO = 'verificado';

    public const VERIFICACION_INVALIDO = 'invalido';

    public const VERIFICACION_ERROR = 'error';

    /*
    |--------------------------------------------------------------------------
    | ESTADOS DE PROCESAMIENTO
    |--------------------------------------------------------------------------
    */

    public const ESTADO_PENDIENTE = 'pendiente';

    public const ESTADO_PROCESANDO = 'procesando';

    public const ESTADO_PROCESADO = 'procesado';

    public const ESTADO_IGNORADO = 'ignorado';

    public const ESTADO_FALLIDO = 'fallido';

    public const ESTADO_RECHAZADO = 'rechazado';

    /*
    |--------------------------------------------------------------------------
    | EVENTOS DE PAGOS INDIVIDUALES
    |--------------------------------------------------------------------------
    */

    public const EVENTO_ORDEN_APROBADA =
        'CHECKOUT.ORDER.APPROVED';

    public const EVENTO_CAPTURA_COMPLETADA =
        'PAYMENT.CAPTURE.COMPLETED';

    public const EVENTO_CAPTURA_PENDIENTE =
        'PAYMENT.CAPTURE.PENDING';

    public const EVENTO_CAPTURA_DENEGADA =
        'PAYMENT.CAPTURE.DENIED';

    public const EVENTO_CAPTURA_REEMBOLSADA =
        'PAYMENT.CAPTURE.REFUNDED';

    public const EVENTO_CAPTURA_REVERTIDA =
        'PAYMENT.CAPTURE.REVERSED';

    /*
    |--------------------------------------------------------------------------
    | EVENTOS DE SUSCRIPCIONES
    |--------------------------------------------------------------------------
    */

    public const EVENTO_SUSCRIPCION_CREADA =
        'BILLING.SUBSCRIPTION.CREATED';

    public const EVENTO_SUSCRIPCION_ACTIVADA =
        'BILLING.SUBSCRIPTION.ACTIVATED';

    public const EVENTO_SUSCRIPCION_ACTUALIZADA =
        'BILLING.SUBSCRIPTION.UPDATED';

    public const EVENTO_SUSCRIPCION_CANCELADA =
        'BILLING.SUBSCRIPTION.CANCELLED';

    public const EVENTO_SUSCRIPCION_SUSPENDIDA =
        'BILLING.SUBSCRIPTION.SUSPENDED';

    public const EVENTO_SUSCRIPCION_VENCIDA =
        'BILLING.SUBSCRIPTION.EXPIRED';

    public const EVENTO_SUSCRIPCION_PAGO_FALLIDO =
        'BILLING.SUBSCRIPTION.PAYMENT.FAILED';

    /*
    |--------------------------------------------------------------------------
    | EVENTOS ECONÓMICOS DE SUSCRIPCIONES
    |--------------------------------------------------------------------------
    */

    public const EVENTO_VENTA_COMPLETADA =
        'PAYMENT.SALE.COMPLETED';

    public const EVENTO_VENTA_REEMBOLSADA =
        'PAYMENT.SALE.REFUNDED';

    public const EVENTO_VENTA_REVERTIDA =
        'PAYMENT.SALE.REVERSED';

    /*
    |--------------------------------------------------------------------------
    | PROTECCIÓN DE ATRIBUTOS
    |--------------------------------------------------------------------------
    */

    protected $guarded = ['*'];

    protected $hidden = [

        'payload',

        'headers',

        'payload_hash',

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

        'estado_verificacion' => self::VERIFICACION_PENDIENTE,

        'estado' => self::ESTADO_PENDIENTE,

        'intentos' => 0,

        'recepciones' => 1,

    ];

    /*
    |--------------------------------------------------------------------------
    | CONVERSIÓN DE ATRIBUTOS
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [

            'payload' => 'array',

            'headers' => 'array',

            'intentos' => 'integer',

            'recepciones' => 'integer',

            'transmission_at' => 'datetime',

            'verificado_at' => 'datetime',

            'evento_creado_at' => 'datetime',

            'recibido_at' => 'datetime',

            'ultima_recepcion_at' => 'datetime',

            'procesamiento_iniciado_at' => 'datetime',

            'ultimo_intento_at' => 'datetime',

            'proximo_intento_at' => 'datetime',

            'procesado_at' => 'datetime',

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | EVENTOS DEL MODELO
    |--------------------------------------------------------------------------
    */

    protected static function booted(): void
    {
        static::creating(function (PagoWebhook $webhook) {

            if (blank($webhook->uuid)) {

                $webhook->uuid = (string) Str::uuid();

            }

            if ($webhook->recibido_at === null) {

                $webhook->recibido_at = now();

            }

            if ($webhook->ultima_recepcion_at === null) {

                $webhook->ultima_recepcion_at =
                    $webhook->recibido_at;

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

    public function suscripcion(): BelongsTo
    {
        return $this->belongsTo(
            Suscripcion::class,
            'suscripcion_id'
        );
    }

    public function pago(): BelongsTo
    {
        return $this->belongsTo(
            Pago::class,
            'pago_id'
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

    public function perteneceAlWebhookActual(): bool
    {
        $webhookId = config('paypal.webhooks.id');

        return $this->perteneceAlComercioActual()
            && filled($webhookId)
            && filled($this->webhook_id)
            && $this->webhook_id === $webhookId;
    }

    /*
    |--------------------------------------------------------------------------
    | ESTADOS DE VERIFICACIÓN
    |--------------------------------------------------------------------------
    */

    public function tieneVerificacionPendiente(): bool
    {
        return $this->estado_verificacion ===
            self::VERIFICACION_PENDIENTE;
    }

    public function isVerificado(): bool
    {
        return $this->estado_verificacion ===
            self::VERIFICACION_VERIFICADO
            && $this->verificado_at !== null;
    }

    public function isInvalido(): bool
    {
        return $this->estado_verificacion ===
            self::VERIFICACION_INVALIDO;
    }

    public function tieneErrorVerificacion(): bool
    {
        return $this->estado_verificacion ===
            self::VERIFICACION_ERROR;
    }

    /*
    |--------------------------------------------------------------------------
    | ESTADOS DE PROCESAMIENTO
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

    public function isProcesado(): bool
    {
        return $this->estado === self::ESTADO_PROCESADO
            && $this->procesado_at !== null;
    }

    public function isIgnorado(): bool
    {
        return $this->estado === self::ESTADO_IGNORADO;
    }

    public function isFallido(): bool
    {
        return $this->estado === self::ESTADO_FALLIDO;
    }

    public function isRechazado(): bool
    {
        return $this->estado === self::ESTADO_RECHAZADO;
    }

    public function isFinalizado(): bool
    {
        return in_array(
            $this->estado,
            [
                self::ESTADO_PROCESADO,
                self::ESTADO_IGNORADO,
                self::ESTADO_RECHAZADO,
            ],
            true
        );
    }

    /*
    |--------------------------------------------------------------------------
    | CLASIFICACIÓN DE EVENTOS
    |--------------------------------------------------------------------------
    */

    public function isEventoOrden(): bool
    {
        return Str::startsWith(
            (string) $this->tipo_evento,
            'CHECKOUT.ORDER.'
        );
    }

    public function isEventoCaptura(): bool
    {
        return Str::startsWith(
            (string) $this->tipo_evento,
            'PAYMENT.CAPTURE.'
        );
    }

    public function isEventoSuscripcion(): bool
    {
        return Str::startsWith(
            (string) $this->tipo_evento,
            'BILLING.SUBSCRIPTION.'
        );
    }

    public function isEventoVenta(): bool
    {
        return Str::startsWith(
            (string) $this->tipo_evento,
            'PAYMENT.SALE.'
        );
    }

    public function isEventoPagoCompletado(): bool
    {
        return in_array(
            $this->tipo_evento,
            [
                self::EVENTO_CAPTURA_COMPLETADA,
                self::EVENTO_VENTA_COMPLETADA,
            ],
            true
        );
    }

    public function isEventoReembolso(): bool
    {
        return in_array(
            $this->tipo_evento,
            [
                self::EVENTO_CAPTURA_REEMBOLSADA,
                self::EVENTO_VENTA_REEMBOLSADA,
            ],
            true
        );
    }

    public function isEventoReversion(): bool
    {
        return in_array(
            $this->tipo_evento,
            [
                self::EVENTO_CAPTURA_REVERTIDA,
                self::EVENTO_VENTA_REVERTIDA,
            ],
            true
        );
    }

    public function isEventoPagoFallido(): bool
    {
        return in_array(
            $this->tipo_evento,
            [
                self::EVENTO_CAPTURA_DENEGADA,
                self::EVENTO_SUSCRIPCION_PAGO_FALLIDO,
            ],
            true
        );
    }

    /*
    |--------------------------------------------------------------------------
    | IDENTIFICADORES Y RELACIONES
    |--------------------------------------------------------------------------
    */

    public function tieneIdentificadorEvento(): bool
    {
        return filled($this->evento_id);
    }

    public function tieneRecursoExterno(): bool
    {
        return filled($this->recurso_id);
    }

    public function tieneOrdenVinculada(): bool
    {
        return $this->orden_id !== null;
    }

    public function tienePagoVinculado(): bool
    {
        return $this->pago_id !== null;
    }

    public function tieneSuscripcionVinculada(): bool
    {
        return $this->suscripcion_id !== null;
    }

    public function isEventoEconomicoSuscripcion(): bool
    {
        return in_array($this->tipo_evento, [
            self::EVENTO_VENTA_COMPLETADA,
            self::EVENTO_VENTA_REEMBOLSADA,
            self::EVENTO_VENTA_REVERTIDA,
        ], true);
    }

    public function esCandidatoAEventoSuscripcion(): bool
    {
        return $this->isEventoSuscripcion()
            || $this->isEventoEconomicoSuscripcion();
    }

    public function tieneVinculacionSuscripcionValida(): bool
    {
        if (!$this->esCandidatoAEventoSuscripcion()
            || !$this->tieneSuscripcionVinculada()
            || !$this->tieneOrdenVinculada()) {
            return false;
        }

        $suscripcion = $this->suscripcion;

        if ($suscripcion === null
            || !$suscripcion->tieneSuscripcionPayPal()
            || !$suscripcion->perteneceALaAplicacionActual()
            || (int) $this->orden_id !== (int) $suscripcion->orden_id
            || $this->proveedor !== $suscripcion->proveedor
            || $this->entorno !== $suscripcion->entorno
            || blank($this->merchant_id)
            || $this->merchant_id !== $suscripcion->merchant_id) {
            return false;
        }

        if ($this->tienePagoVinculado()) {
            $pago = $this->pago;

            if ($pago === null
                || (int) $pago->suscripcion_id !== (int) $suscripcion->id
                || !$pago->requiereSuscripcion()
                || !$pago->tieneVinculacionComercialValida()) {
                return false;
            }
        }

        return true;
    }

    /*
     | Validación local posterior a la vinculación del evento.
     | No sustituye la comprobación del recurso remoto ni de la firma.
     */
    public function puedeProcesarseComoEventoSuscripcion(): bool
    {
        return $this->puedeProcesarse()
            && $this->tieneVinculacionSuscripcionValida();
    }

    public function tienePayload(): bool
    {
        return is_array($this->payload)
            && count($this->payload) > 0;
    }

    /*
    |--------------------------------------------------------------------------
    | CONTROL DE RECEPCIONES
    |--------------------------------------------------------------------------
    */

    public function tieneRecepcionesDuplicadas(): bool
    {
        return $this->recepciones > 1;
    }

    public function getCantidadRecepcionesDuplicadas(): int
    {
        return max(0, $this->recepciones - 1);
    }

    /*
    |--------------------------------------------------------------------------
    | CONTROL DE PROCESAMIENTO
    |--------------------------------------------------------------------------
    |
    | Estos métodos solamente comprueban la elegibilidad.
    | La ejecución efectiva deberá realizarse mediante
    | servicios, transacciones y bloqueos de base de datos.
    |
    */

    public function puedeProcesarse(): bool
    {
        return $this->isPendiente()
            && $this->isVerificado()
            && !$this->isFinalizado()
            && $this->procesado_at === null
            && $this->perteneceAlWebhookActual()
            && $this->tieneIdentificadorEvento()
            && $this->tienePayload();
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

    public function esCandidatoAReintento(): bool
    {
        return $this->isFallido()
            && $this->isVerificado()
            && !$this->isFinalizado()
            && $this->procesado_at === null
            && $this->perteneceAlWebhookActual()
            && $this->tieneIdentificadorEvento()
            && $this->tienePayload()
            && $this->tieneReintentoVencido();
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES - PROVEEDOR Y ENTORNO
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

    public function scopeDelWebhookActual(
        Builder $query
    ): Builder {

        $webhookId = config('paypal.webhooks.id');

        if (blank($webhookId)) {

            return $query->whereRaw('1 = 0');

        }

        return $query->delComercioActual()
            ->where('webhook_id', $webhookId);
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES - VERIFICACIÓN
    |--------------------------------------------------------------------------
    */

    public function scopeVerificados(
        Builder $query
    ): Builder {

        return $query->where(
            'estado_verificacion',
            self::VERIFICACION_VERIFICADO
        )->whereNotNull('verificado_at');
    }

    public function scopeInvalidos(
        Builder $query
    ): Builder {

        return $query->where(
            'estado_verificacion',
            self::VERIFICACION_INVALIDO
        );
    }

    public function scopeConErrorVerificacion(
        Builder $query
    ): Builder {

        return $query->where(
            'estado_verificacion',
            self::VERIFICACION_ERROR
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES - PROCESAMIENTO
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

    public function scopeProcesados(
        Builder $query
    ): Builder {

        return $query->where(
            'estado',
            self::ESTADO_PROCESADO
        )->whereNotNull('procesado_at');
    }

    public function scopeFallidos(
        Builder $query
    ): Builder {

        return $query->where(
            'estado',
            self::ESTADO_FALLIDO
        );
    }

    public function scopeIgnorados(
        Builder $query
    ): Builder {

        return $query->where(
            'estado',
            self::ESTADO_IGNORADO
        );
    }

    public function scopeRechazados(
        Builder $query
    ): Builder {

        return $query->where(
            'estado',
            self::ESTADO_RECHAZADO
        );
    }

    public function scopePendientesDeProcesamiento(
        Builder $query
    ): Builder {

        return $query->pendientes()
            ->verificados()
            ->delWebhookActual()
            ->whereNull('procesado_at')
            ->where('evento_id', '!=', '')
            ->whereNotNull('payload');
    }

    public function scopeCandidatosAReintento(
        Builder $query
    ): Builder {

        return $query->fallidos()
            ->verificados()
            ->delWebhookActual()
            ->whereNull('procesado_at')
            ->where('evento_id', '!=', '')
            ->whereNotNull('payload')
            ->whereNotNull('proximo_intento_at')
            ->where('proximo_intento_at', '<=', now());
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES - TIPOS DE EVENTOS
    |--------------------------------------------------------------------------
    */

    public function scopePorTipoEvento(
        Builder $query,
        string $tipoEvento
    ): Builder {

        return $query->where(
            'tipo_evento',
            $tipoEvento
        );
    }

    public function scopeEventosDePagoCompletado(
        Builder $query
    ): Builder {

        return $query->whereIn('tipo_evento', [
            self::EVENTO_CAPTURA_COMPLETADA,
            self::EVENTO_VENTA_COMPLETADA,
        ]);
    }

    public function scopeEventosDeSuscripcion(
        Builder $query
    ): Builder {

        return $query->where(
            'tipo_evento',
            'like',
            'BILLING.SUBSCRIPTION.%'
        );
    }

    public function scopeEventosDeReembolso(
        Builder $query
    ): Builder {

        return $query->whereIn('tipo_evento', [
            self::EVENTO_CAPTURA_REEMBOLSADA,
            self::EVENTO_VENTA_REEMBOLSADA,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES - IDENTIFICADORES Y RELACIONES
    |--------------------------------------------------------------------------
    */

    public function scopePorEvento(
        Builder $query,
        string $eventoId
    ): Builder {

        return $query->where(
            'evento_id',
            $eventoId
        );
    }

    public function scopePorRecurso(
        Builder $query,
        string $recursoId
    ): Builder {

        return $query->where(
            'recurso_id',
            $recursoId
        );
    }

    public function scopePorOrden(
        Builder $query,
        int $ordenId
    ): Builder {

        return $query->where(
            'orden_id',
            $ordenId
        );
    }

    public function scopePorPago(
        Builder $query,
        int $pagoId
    ): Builder {

        return $query->where(
            'pago_id',
            $pagoId
        );
    }

    public function scopePorSuscripcion(
        Builder $query,
        int $suscripcionId
    ): Builder {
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

    public function scopeCandidatosAEventosSuscripcion(Builder $query): Builder
    {
        return $query->where(function (Builder $query) {
            $query->where('tipo_evento', 'like', 'BILLING.SUBSCRIPTION.%')
                ->orWhereIn('tipo_evento', [
                    self::EVENTO_VENTA_COMPLETADA,
                    self::EVENTO_VENTA_REEMBOLSADA,
                    self::EVENTO_VENTA_REVERTIDA,
                ]);
        });
    }

    public function scopeConRecepcionesDuplicadas(
        Builder $query
    ): Builder {

        return $query->where('recepciones', '>', 1);
    }

    public function scopeRecientes(
        Builder $query
    ): Builder {

        return $query->orderByDesc('recibido_at')
            ->orderByDesc('id');
    }
}