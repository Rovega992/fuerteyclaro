<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Pago extends Model
{
    use HasFactory;

    protected $table = 'pagos';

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
    | TIPOS DE PAGO
    |--------------------------------------------------------------------------
    */

    public const TIPO_UNICO = 'unico';

    public const TIPO_SUSCRIPCION_INICIAL = 'suscripcion_inicial';

    public const TIPO_SUSCRIPCION_RENOVACION = 'suscripcion_renovacion';

    /*
    |--------------------------------------------------------------------------
    | ESTADOS
    |--------------------------------------------------------------------------
    */

    public const ESTADO_PENDIENTE = 'pendiente';

    public const ESTADO_PROCESANDO = 'procesando';

    public const ESTADO_COMPLETADO = 'completado';

    public const ESTADO_FALLIDO = 'fallido';

    public const ESTADO_CANCELADO = 'cancelado';

    public const ESTADO_REEMBOLSADO = 'reembolsado';

    public const ESTADO_REEMBOLSADO_PARCIALMENTE =
    'reembolsado_parcialmente';

    public const ESTADO_REVERTIDO = 'revertido';

    /*
    |--------------------------------------------------------------------------
    | PROTECCIÓN DE ATRIBUTOS
    |--------------------------------------------------------------------------
    |
    | Los registros financieros no admitirán asignación masiva.
    | Los servicios deberán asignar explícitamente cada atributo.
    |
    */

    protected $guarded = ['*'];

    /*
    |--------------------------------------------------------------------------
    | VALORES PREDETERMINADOS
    |--------------------------------------------------------------------------
    */

    protected $attributes = [

        'proveedor' => self::PROVEEDOR_PAYPAL,

        'estado' => self::ESTADO_PENDIENTE,

        'moneda' => 'USD',

        'importe_reembolsado' => '0.00',

    ];

    /*
    |--------------------------------------------------------------------------
    | CONVERSIÓN DE ATRIBUTOS
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [

            'importe' => 'decimal:2',

            'comision' => 'decimal:2',

            'importe_neto' => 'decimal:2',

            'importe_reembolsado' => 'decimal:2',

            'confirmado_at' => 'datetime',

            'procesado_at' => 'datetime',

            'fallido_at' => 'datetime',

            'cancelado_at' => 'datetime',

            'reembolsado_at' => 'datetime',

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | EVENTOS DEL MODELO
    |--------------------------------------------------------------------------
    */

    protected static function booted(): void
    {
        static::creating(function (Pago $pago) {

            if (blank($pago->uuid)) {

                $pago->uuid = (string) Str::uuid();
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

    public function user(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'user_id'
        );
    }

    public function suscripcion(): BelongsTo
    {
        return $this->belongsTo(
            Suscripcion::class,
            'suscripcion_id'
        );
    }

    public function operaciones(): HasMany
    {
        return $this->hasMany(
            PagoOperacion::class,
            'pago_id'
        );
    }

    public function webhooks(): HasMany
    {
        return $this->hasMany(
            PagoWebhook::class,
            'pago_id'
        );
    }

    public function reembolsos(): HasMany
    {
        return $this->hasMany(PagoReembolso::class, 'pago_id');
    }

    public function reembolsosConfirmados(): HasMany
    {
        return $this->reembolsos()
            ->where('estado', PagoReembolso::ESTADO_COMPLETADO)
            ->whereNotNull('confirmado_at')
            ->whereNotNull('paypal_refund_id')
            ->where('paypal_refund_id', '!=', '');
    }

    /*
|--------------------------------------------------------------------------
| RELACIONES ACADÉMICAS
|--------------------------------------------------------------------------
*/

    public function creditosClases(): HasMany
    {
        return $this->hasMany(
            CreditoClase::class,
            'pago_id'
        );
    }


    public function periodoMembresia(): HasOne
    {
        return $this->hasOne(
            PeriodoMembresia::class,
            'pago_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | REEMBOLSOS
    |--------------------------------------------------------------------------
    */

    private static function importeACentavos(string $importe): int
    {
        if (!preg_match('/^([0-9]{1,10})(?:\.([0-9]{1,2}))?$/D', $importe, $partes)) {
            throw new \InvalidArgumentException('Importe monetario inválido.');
        }

        return (int) $partes[1] * 100
            + (int) str_pad($partes[2] ?? '', 2, '0');
    }

    private static function centavosAImporte(int $centavos): string
    {
        return sprintf('%d.%02d', intdiv($centavos, 100), $centavos % 100);
    }

    public function getTotalReembolsado(): string
    {
        $total = 0;

        foreach ($this->reembolsosConfirmados()->pluck('importe') as $importe) {
            $total += self::importeACentavos((string) $importe);
        }

        return self::centavosAImporte($total);
    }

    public function getSaldoReembolsable(): string
    {
        if (!$this->tieneConfirmacion() || $this->isRevertido() || $this->isReembolsado()) {
            return '0.00';
        }

        $original = self::importeACentavos((string) $this->importe);
        $confirmado = self::importeACentavos($this->getTotalReembolsado());
        $acumulado = self::importeACentavos((string) $this->importe_reembolsado);
        $reservado = 0;

        foreach (
            $this->reembolsos()->whereIn('estado', [
                PagoReembolso::ESTADO_PENDIENTE,
                PagoReembolso::ESTADO_PROCESANDO,
                PagoReembolso::ESTADO_INDETERMINADO,
            ])->pluck('importe') as $importe
        ) {
            $reservado += self::importeACentavos((string) $importe);
        }

        return self::centavosAImporte(max(0, $original - max($confirmado, $acumulado) - $reservado));
    }

    public function puedeSolicitarReembolso(?string $importe = null): bool
    {
        if (
            !$this->exists
            || !($this->isCompletado() || $this->isReembolsadoParcialmente())
            || !$this->tieneConfirmacion()
            || !$this->perteneceAlComercioActual()
            || !$this->tieneIdentificadorTransaccion()
            || !$this->tieneVinculacionComercialValida()
            || ($this->isSuscripcion() && !$this->suscripcion->perteneceALaAplicacionActual())
        ) {
            return false;
        }

        try {
            $saldo = self::importeACentavos($this->getSaldoReembolsable());
            $solicitado = $importe === null ? $saldo : self::importeACentavos($importe);

            return $solicitado > 0 && $solicitado <= $saldo;
        } catch (\InvalidArgumentException $exception) {
            return false;
        }
    }

    public function tieneReembolsosConfirmados(): bool
    {
        return $this->reembolsosConfirmados()->exists();
    }

    public function getSaldoReembolsableFormateado(?string $idioma = null): string
    {
        return $this->formatearImporte($this->getSaldoReembolsable(), $idioma);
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
    | TIPOS DE PAGO
    |--------------------------------------------------------------------------
    */

    public function isPagoUnico(): bool
    {
        return $this->tipo === self::TIPO_UNICO;
    }

    public function isSuscripcionInicial(): bool
    {
        return $this->tipo === self::TIPO_SUSCRIPCION_INICIAL;
    }

    public function isRenovacion(): bool
    {
        return $this->tipo === self::TIPO_SUSCRIPCION_RENOVACION;
    }

    public function isSuscripcion(): bool
    {
        return in_array(
            $this->tipo,
            [
                self::TIPO_SUSCRIPCION_INICIAL,
                self::TIPO_SUSCRIPCION_RENOVACION,
            ],
            true
        );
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

    public function isCompletado(): bool
    {
        return $this->estado === self::ESTADO_COMPLETADO;
    }

    public function isFallido(): bool
    {
        return $this->estado === self::ESTADO_FALLIDO;
    }

    public function isCancelado(): bool
    {
        return $this->estado === self::ESTADO_CANCELADO;
    }

    public function isReembolsado(): bool
    {
        return $this->estado === self::ESTADO_REEMBOLSADO;
    }

    public function isReembolsadoParcialmente(): bool
    {
        return $this->estado ===
            self::ESTADO_REEMBOLSADO_PARCIALMENTE;
    }

    public function isRevertido(): bool
    {
        return $this->estado === self::ESTADO_REVERTIDO;
    }

    /*
    |--------------------------------------------------------------------------
    | CONFIRMACIÓN Y PROCESAMIENTO
    |--------------------------------------------------------------------------
    */

    public function tieneConfirmacion(): bool
    {
        return $this->confirmado_at !== null
            && in_array(
                $this->estado,
                [
                    self::ESTADO_COMPLETADO,
                    self::ESTADO_REEMBOLSADO,
                    self::ESTADO_REEMBOLSADO_PARCIALMENTE,
                    self::ESTADO_REVERTIDO,
                ],
                true
            );
    }

    public function isProcesado(): bool
    {
        return $this->procesado_at !== null;
    }

    public function tieneIdentificadorTransaccion(): bool
    {
        if ($this->isPagoUnico()) {

            return filled($this->paypal_capture_id);
        }

        if ($this->isSuscripcion()) {

            return filled($this->paypal_subscription_id)
                && filled($this->paypal_transaction_id);
        }

        return false;
    }

    public function puedeProcesarse(): bool
    {
        return $this->isCompletado()
            && $this->tieneConfirmacion()
            && !$this->isProcesado()
            && $this->perteneceAlComercioActual()
            && $this->tieneIdentificadorTransaccion()
            && (float) $this->importe > 0
            && (float) $this->importe_reembolsado === 0.0;
    }

    public function tieneUsuarioVinculado(): bool
    {
        return $this->user_id !== null;
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDACIONES DE SUSCRIPCIONES
    |--------------------------------------------------------------------------
    */

    public function tieneSuscripcionVinculada(): bool
    {
        return $this->suscripcion_id !== null;
    }

    public function requiereSuscripcion(): bool
    {
        return $this->isSuscripcion();
    }

    public function tieneVinculacionComercialValida(): bool
    {
        if ($this->isPagoUnico()) {
            return !$this->tieneSuscripcionVinculada()
                && blank($this->paypal_subscription_id);
        }

        if (
            !$this->requiereSuscripcion()
            || !$this->tieneSuscripcionVinculada()
        ) {
            return false;
        }

        $suscripcion = $this->suscripcion;

        if ($suscripcion === null) {
            return false;
        }

        if (
            (int) $this->orden_id !== (int) $suscripcion->orden_id
            || $this->proveedor !== $suscripcion->proveedor
            || $this->entorno !== $suscripcion->entorno
            || blank($this->merchant_id)
            || $this->merchant_id !== $suscripcion->merchant_id
        ) {
            return false;
        }

        if (
            !$suscripcion->tieneSuscripcionPayPal()
            || $this->paypal_subscription_id !== $suscripcion->paypal_subscription_id
        ) {
            return false;
        }

        if (
            $this->user_id !== null
            && ($suscripcion->user_id === null
                || (int) $this->user_id !== (int) $suscripcion->user_id)
        ) {
            return false;
        }

        return true;
    }

    public function coincideConImporteSuscripcion(): bool
    {
        if (
            !$this->requiereSuscripcion()
            || !$this->tieneVinculacionComercialValida()
        ) {
            return false;
        }

        $suscripcion = $this->suscripcion;

        return $suscripcion->tieneCondicionesComercialesValidas()
            && $this->moneda === $suscripcion->moneda
            && (string) $this->importe === (string) $suscripcion->precio;
    }

    public function puedeProcesarseComoPagoSuscripcion(): bool
    {
        return $this->requiereSuscripcion()
            && $this->puedeProcesarse()
            && $this->tieneVinculacionComercialValida()
            && $this->coincideConImporteSuscripcion()
            && $this->suscripcion->perteneceALaAplicacionActual()
            && $this->suscripcion->coincideConCondicionesContratadas();
    }

    /*
|--------------------------------------------------------------------------
| DERECHOS ACADÉMICOS
|--------------------------------------------------------------------------
*/

    public function cumpleCondicionesBasicasAcademicas(): bool
    {
        if (
            !$this->exists
            || !$this->isCompletado()
            || !$this->tieneConfirmacion()
            || !$this->perteneceAlComercioActual()
            || !$this->tieneIdentificadorTransaccion()
            || !$this->tieneVinculacionComercialValida()
            || !$this->tieneUsuarioVinculado()
            || (app()->environment('production') && !$this->isLive())
        ) {

            return false;
        }

        if ($this->moneda !== 'USD') {
            return false;
        }

        try {

            if (
                self::importeACentavos((string) $this->importe) <= 0
                || self::importeACentavos((string) $this->importe_reembolsado) !== 0
            ) {

                return false;
            }
        } catch (\InvalidArgumentException $exception) {

            return false;
        }

        if ($this->tieneReembolsosConfirmados()) {
            return false;
        }

        return true;
    }


    public function puedeGenerarCreditosIndividuales(): bool
    {
        if (
            !$this->isPagoUnico()
            || !$this->cumpleCondicionesBasicasAcademicas()
        ) {

            return false;
        }

        $orden = $this->orden;

        return $orden !== null
            && $orden->isPagoUnico()
            && $orden->tienePagoConfirmado()
            && (int) $orden->user_id === (int) $this->user_id
            && $orden->moneda === $this->moneda
            && (string) $orden->total === (string) $this->importe;
    }


    public function puedeGenerarPeriodoMembresia(): bool
    {
        if (
            !$this->isSuscripcion()
            || !$this->cumpleCondicionesBasicasAcademicas()
            || !$this->coincideConImporteSuscripcion()
        ) {

            return false;
        }

        $orden = $this->orden;
        $suscripcion = $this->suscripcion;

        return $orden !== null
            && $suscripcion !== null
            && $orden->isSuscripcion()
            && $orden->tienePagoConfirmado()
            && (int) $orden->user_id === (int) $this->user_id
            && $suscripcion->perteneceALaAplicacionActual()
            && $suscripcion->coincideConCondicionesContratadas();
    }


    public function cantidadCreditosGenerados(): int
    {
        return $this->creditosClases()->count();
    }


    public function tieneCreditosGenerados(): bool
    {
        return $this->creditosClases()->exists();
    }


    public function tienePeriodoMembresiaGenerado(): bool
    {
        return $this->periodoMembresia()->exists();
    }


    public function tieneDerechosAcademicosGenerados(): bool
    {
        if ($this->isPagoUnico()) {
            return $this->tieneCreditosGenerados();
        }

        if ($this->isSuscripcion()) {
            return $this->tienePeriodoMembresiaGenerado();
        }

        return false;
    }

    /*
    |--------------------------------------------------------------------------
    | IDENTIFICADORES DE PAYPAL
    |--------------------------------------------------------------------------
    */

    public function tieneOrdenPayPal(): bool
    {
        return filled($this->paypal_order_id);
    }

    public function tieneCapturaPayPal(): bool
    {
        return filled($this->paypal_capture_id);
    }

    public function tieneSuscripcionPayPal(): bool
    {
        return filled($this->paypal_subscription_id);
    }

    public function getIdentificadorTransaccion(): ?string
    {
        if ($this->isPagoUnico()) {

            return $this->paypal_capture_id;
        }

        if ($this->isSuscripcion()) {

            return $this->paypal_transaction_id;
        }

        return null;
    }

    /*
    |--------------------------------------------------------------------------
    | IMPORTES FORMATEADOS
    |--------------------------------------------------------------------------
    */

    public function getImporteFormateado(
        ?string $idioma = null
    ): string {

        return $this->formatearImporte(
            $this->importe,
            $idioma
        );
    }

    public function getComisionFormateada(
        ?string $idioma = null
    ): ?string {

        if ($this->comision === null) {

            return null;
        }

        return $this->formatearImporte(
            $this->comision,
            $idioma
        );
    }

    public function getImporteNetoFormateado(
        ?string $idioma = null
    ): ?string {

        if ($this->importe_neto === null) {

            return null;
        }

        return $this->formatearImporte(
            $this->importe_neto,
            $idioma
        );
    }

    public function getImporteReembolsadoFormateado(
        ?string $idioma = null
    ): string {

        return $this->formatearImporte(
            $this->importe_reembolsado,
            $idioma
        );
    }

    private function formatearImporte(
        string $importe,
        ?string $idioma = null
    ): string {

        $idioma = $idioma ?? app()->getLocale();

        $esIngles = $idioma === 'en';

        return $this->moneda . ' ' . number_format(
            (float) $importe,
            2,
            $esIngles ? '.' : ',',
            $esIngles ? ',' : '.'
        );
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
    | SCOPES - TIPOS DE PAGO
    |--------------------------------------------------------------------------
    */

    public function scopePagosUnicos(
        Builder $query
    ): Builder {

        return $query->where(
            'tipo',
            self::TIPO_UNICO
        );
    }

    public function scopeSuscripciones(
        Builder $query
    ): Builder {

        return $query->whereIn(
            'tipo',
            [
                self::TIPO_SUSCRIPCION_INICIAL,
                self::TIPO_SUSCRIPCION_RENOVACION,
            ]
        );
    }

    public function scopeSuscripcionesIniciales(
        Builder $query
    ): Builder {

        return $query->where(
            'tipo',
            self::TIPO_SUSCRIPCION_INICIAL
        );
    }

    public function scopeRenovaciones(
        Builder $query
    ): Builder {

        return $query->where(
            'tipo',
            self::TIPO_SUSCRIPCION_RENOVACION
        );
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

    public function scopeCompletados(
        Builder $query
    ): Builder {

        return $query->where(
            'estado',
            self::ESTADO_COMPLETADO
        );
    }

    public function scopeFallidos(
        Builder $query
    ): Builder {

        return $query->where(
            'estado',
            self::ESTADO_FALLIDO
        );
    }

    public function scopeReembolsados(
        Builder $query
    ): Builder {

        return $query->whereIn(
            'estado',
            [
                self::ESTADO_REEMBOLSADO,
                self::ESTADO_REEMBOLSADO_PARCIALMENTE,
            ]
        );
    }

    public function scopeProcesados(
        Builder $query
    ): Builder {

        return $query->whereNotNull('procesado_at');
    }

    public function scopePendientesDeProcesamiento(
        Builder $query
    ): Builder {

        return $query->completados()
            ->delComercioActual()
            ->whereNotNull('confirmado_at')
            ->whereNull('procesado_at')
            ->where('importe', '>', 0)
            ->where('importe_reembolsado', 0)
            ->where(function (Builder $query) {

                $query->where(function (Builder $query) {

                    $query->where('tipo', self::TIPO_UNICO)
                        ->whereNotNull('paypal_capture_id')
                        ->where('paypal_capture_id', '!=', '');
                })->orWhere(function (Builder $query) {

                    $query->whereIn('tipo', [
                        self::TIPO_SUSCRIPCION_INICIAL,
                        self::TIPO_SUSCRIPCION_RENOVACION,
                    ])
                        ->whereNotNull('paypal_subscription_id')
                        ->where('paypal_subscription_id', '!=', '')
                        ->whereNotNull('paypal_transaction_id')
                        ->where('paypal_transaction_id', '!=', '');
                });
            });
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES - RELACIONES Y ORDENAMIENTO
    |--------------------------------------------------------------------------
    */

    public function scopePorUsuario(
        Builder $query,
        int $userId
    ): Builder {

        return $query->where('user_id', $userId);
    }

    public function scopePorOrden(
        Builder $query,
        int $ordenId
    ): Builder {

        return $query->where('orden_id', $ordenId);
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

    public function scopePagosRecurrentes(Builder $query): Builder
    {
        return $this->scopeSuscripciones($query);
    }

    public function scopePorSuscripcionPayPal(
        Builder $query,
        string $subscriptionId
    ): Builder {

        return $query->where(
            'paypal_subscription_id',
            $subscriptionId
        );
    }

    public function scopeRecientes(
        Builder $query
    ): Builder {

        return $query->orderByDesc('created_at')
            ->orderByDesc('id');
    }
}
