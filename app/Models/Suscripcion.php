<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use Carbon\CarbonInterface;
use Carbon\CarbonImmutable;

class Suscripcion extends Model
{
    use HasFactory;

    protected $table = 'suscripciones';

    /*
    |--------------------------------------------------------------------------
    | CONSTANTES
    |--------------------------------------------------------------------------
    */

    public const PROVEEDOR_PAYPAL = 'paypal';

    public const ENTORNO_SANDBOX = 'sandbox';

    public const ENTORNO_LIVE = 'live';

    public const INTERVALO_MENSUAL = 'mensual';

    public const INTERVALO_ANUAL = 'anual';

    public const ESTADO_PENDIENTE = 'pendiente';

    public const ESTADO_CREANDO = 'creando';

    public const ESTADO_PENDIENTE_APROBACION = 'pendiente_aprobacion';

    public const ESTADO_APROBADA = 'aprobada';

    public const ESTADO_ACTIVA = 'activa';

    public const ESTADO_SUSPENDIDA = 'suspendida';

    public const ESTADO_CANCELADA = 'cancelada';

    public const ESTADO_VENCIDA = 'vencida';

    public const ESTADO_ERROR = 'error';

    /*
    |--------------------------------------------------------------------------
    | ESTADOS EXTERNOS DE PAYPAL
    |--------------------------------------------------------------------------
    */

    public const PAYPAL_APPROVAL_PENDING = 'APPROVAL_PENDING';

    public const PAYPAL_APPROVED = 'APPROVED';

    public const PAYPAL_ACTIVE = 'ACTIVE';

    public const PAYPAL_SUSPENDED = 'SUSPENDED';

    public const PAYPAL_CANCELLED = 'CANCELLED';

    public const PAYPAL_EXPIRED = 'EXPIRED';

    /*
    |--------------------------------------------------------------------------
    | PROTECCIÓN DE ATRIBUTOS
    |--------------------------------------------------------------------------
    */

    protected $guarded = ['*'];

    protected $hidden = [

        'aplicacion_id',

        'paypal_payer_id',

        'motivo_estado_proveedor',

        'mensaje_error',

        'observaciones',

        'motivo_cancelacion',

    ];

    /*
    |--------------------------------------------------------------------------
    | VALORES PREDETERMINADOS
    |--------------------------------------------------------------------------
    */

    protected $attributes = [

        'proveedor' => self::PROVEEDOR_PAYPAL,

        'moneda' => 'USD',

        'plazo_reserva_dias' => 14,

        'intervalo_facturacion' => self::INTERVALO_MENSUAL,

        'intervalo_cantidad' => 1,

        'renovacion_automatica' => true,

        'estado' => self::ESTADO_PENDIENTE,

        'ciclos_completados' => 0,

        'pagos_fallidos' => 0,

        'saldo_pendiente' => '0.00',

    ];

    /*
    |--------------------------------------------------------------------------
    | CONVERSIÓN DE ATRIBUTOS
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [

            'precio' => 'decimal:2',

            'saldo_pendiente' => 'decimal:2',

            'cantidad_encuentros' => 'integer',

            'plazo_reserva_dias' => 'integer',

            'intervalo_cantidad' => 'integer',

            'renovacion_automatica' => 'boolean',

            'ciclos_completados' => 'integer',

            'pagos_fallidos' => 'integer',

            'estado_proveedor_actualizado_at' => 'datetime',

            'creada_paypal_at' => 'datetime',

            'aprobada_at' => 'datetime',

            'inicio_at' => 'datetime',

            'activada_at' => 'datetime',

            'suspendida_at' => 'datetime',

            'cancelada_at' => 'datetime',

            'vencida_at' => 'datetime',

            'primer_pago_at' => 'datetime',

            'ultimo_pago_at' => 'datetime',

            'proximo_cobro_at' => 'datetime',

            'cancelacion_solicitada_at' => 'datetime',

            'sincronizado_at' => 'datetime',

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | EVENTOS DEL MODELO
    |--------------------------------------------------------------------------
    */

    protected static function booted(): void
    {
        static::creating(function (Suscripcion $suscripcion) {

            if (blank($suscripcion->uuid)) {

                $suscripcion->uuid = (string) Str::uuid();
            }
        });
    }

    /*
    |--------------------------------------------------------------------------
    | IDENTIFICADOR PARA RUTAS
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

    public function ordenItem(): BelongsTo
    {
        return $this->belongsTo(
            OrdenItem::class,
            'orden_item_id'
        );
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'user_id'
        );
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(
            Producto::class,
            'producto_id'
        );
    }

    public function productoPayPal(): BelongsTo
    {
        return $this->belongsTo(
            ProductoPayPal::class,
            'producto_paypal_id'
        );
    }

    public function cancelacionSolicitadaPor(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'cancelacion_solicitada_por'
        );
    }

    /*
|--------------------------------------------------------------------------
| RELACIONES FINANCIERAS
|--------------------------------------------------------------------------
*/

    public function pagos(): HasMany
    {
        return $this->hasMany(
            Pago::class,
            'suscripcion_id'
        );
    }

    public function operaciones(): HasMany
    {
        return $this->hasMany(
            PagoOperacion::class,
            'suscripcion_id'
        );
    }

    public function webhooks(): HasMany
    {
        return $this->hasMany(
            PagoWebhook::class,
            'suscripcion_id'
        );
    }

    /*
|--------------------------------------------------------------------------
| CONSULTAS FINANCIERAS
|--------------------------------------------------------------------------
*/

    public function pagosConfirmados(): HasMany
    {
        return $this->pagos()

            ->where('proveedor', $this->proveedor)

            ->where('entorno', $this->entorno)

            ->where('merchant_id', $this->merchant_id)

            ->where('orden_id', $this->orden_id)

            ->where(
                'paypal_subscription_id',
                $this->paypal_subscription_id
            )

            ->whereNotNull('paypal_subscription_id')

            ->whereNotNull('confirmado_at')

            ->whereIn('estado', [

                'completado',

                'reembolsado_parcialmente',

                'reembolsado',

                'revertido',

            ]);
    }

    public function pagosIniciales(): HasMany
    {
        return $this->pagos()
            ->where('tipo', 'suscripcion_inicial');
    }

    public function pagosRenovaciones(): HasMany
    {
        return $this->pagos()
            ->where('tipo', 'suscripcion_renovacion');
    }

    public function getPrimerPagoConfirmado(): ?Pago
    {
        return $this->pagosConfirmados()

            ->where('tipo', 'suscripcion_inicial')

            ->orderBy('confirmado_at')

            ->orderBy('id')

            ->first();
    }

    public function getUltimoPagoConfirmado(): ?Pago
    {
        return $this->pagosConfirmados()

            ->orderByDesc('confirmado_at')

            ->orderByDesc('id')

            ->first();
    }

    public function getCantidadPagosConfirmados(): int
    {
        return $this->pagosConfirmados()->count();
    }

    public function getCantidadRenovacionesConfirmadas(): int
    {
        return $this->pagosConfirmados()

            ->where('tipo', 'suscripcion_renovacion')

            ->count();
    }

    /*
|--------------------------------------------------------------------------
| RELACIONES ACADÉMICAS
|--------------------------------------------------------------------------
*/

    public function periodosMembresias(): HasMany
    {
        return $this->hasMany(
            PeriodoMembresia::class,
            'suscripcion_id'
        );
    }


    public function periodosMembresiasVigentes(): HasMany
    {
        return $this->periodosMembresias()
            ->conCoberturaActual();
    }


    public function periodosMembresiasFuturos(): HasMany
    {
        return $this->periodosMembresias()
            ->futuros()
            ->cronologicos();
    }


    public function periodosMembresiasVencidos(): HasMany
    {
        return $this->periodosMembresias()
            ->noRevocados()
            ->where('fin_at', '<=', now('UTC'))
            ->recientes();
    }


    public function periodosMembresiasRevocados(): HasMany
    {
        return $this->periodosMembresias()
            ->revocados()
            ->recientes();
    }


    /*
|--------------------------------------------------------------------------
| CONSULTAS ACADÉMICAS
|--------------------------------------------------------------------------
*/

    public function tienePeriodosMembresiasGenerados(): bool
    {
        return $this->periodosMembresias()->exists();
    }


    public function cantidadPeriodosMembresiasGenerados(): int
    {
        return $this->periodosMembresias()->count();
    }


    public function cantidadPeriodosNoRevocados(): int
    {
        return $this->periodosMembresias()
            ->noRevocados()
            ->count();
    }


    public function tieneCoberturaAcademicaActual(): bool
    {
        return $this->periodosMembresiasVigentes()
            ->exists();
    }


    public function tieneCoberturaAcademicaEn(
        CarbonInterface $fecha
    ): bool {
        return $this->periodosMembresias()
            ->conCoberturaEn($fecha)
            ->exists();
    }


    public function obtenerPeriodoMembresiaVigente(): ?PeriodoMembresia
    {
        return $this->periodosMembresiasVigentes()
            ->orderByDesc('fin_at')
            ->orderByDesc('id')
            ->first();
    }


    public function obtenerPrimerPeriodoMembresia(): ?PeriodoMembresia
    {
        return $this->periodosMembresias()
            ->cronologicos()
            ->first();
    }


    public function obtenerUltimoPeriodoMembresia(): ?PeriodoMembresia
    {
        return $this->periodosMembresias()
            ->recientes()
            ->first();
    }


    public function obtenerProximoPeriodoMembresia(): ?PeriodoMembresia
    {
        return $this->periodosMembresiasFuturos()
            ->first();
    }


    public function obtenerUltimoPeriodoNoRevocado(): ?PeriodoMembresia
    {
        return $this->periodosMembresias()
            ->noRevocados()
            ->orderByDesc('fin_at')
            ->orderByDesc('id')
            ->first();
    }


    public function obtenerFinCoberturaActual(): ?CarbonImmutable
    {
        $periodo = $this->obtenerPeriodoMembresiaVigente();

        return $periodo?->fin_at;
    }


    public function obtenerUltimoFinCobertura(): ?CarbonImmutable
    {
        $periodo = $this->obtenerUltimoPeriodoNoRevocado();

        return $periodo?->fin_at;
    }


    public function diasRestantesCoberturaActual(): int
    {
        $periodo = $this->obtenerPeriodoMembresiaVigente();

        return $periodo?->diasRestantes() ?? 0;
    }
    /*
    |--------------------------------------------------------------------------
    | NOMBRE SEGÚN IDIOMA
    |--------------------------------------------------------------------------
    */

    public function getNombre(
        ?string $idioma = null
    ): string {

        $idioma = $idioma ?? app()->getLocale();

        if ($idioma === 'en') {

            return filled($this->nombre_en)
                ? $this->nombre_en
                : $this->nombre_es;
        }

        return filled($this->nombre_es)
            ? $this->nombre_es
            : $this->nombre_en;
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
        $entorno = config('paypal.mode');

        return $this->isPayPal()

            && in_array(
                $entorno,
                [
                    self::ENTORNO_SANDBOX,
                    self::ENTORNO_LIVE,
                ],
                true
            )

            && $this->entorno === $entorno;
    }

    public function perteneceAlComercioActual(): bool
    {
        $merchantId = config('paypal.merchant_id');

        return $this->perteneceAlEntornoActual()

            && is_string($merchantId)

            && filled($merchantId)

            && $this->merchant_id === $merchantId;
    }

    public function perteneceALaAplicacionActual(): bool
    {
        $clientId = config('paypal.client_id');

        if (
            !is_string($clientId)
            || blank($clientId)
            || blank($this->aplicacion_id)
        ) {

            return false;
        }

        return $this->perteneceAlComercioActual()

            && hash_equals(

                $this->aplicacion_id,

                hash('sha256', trim($clientId))

            );
    }

    /*
    |--------------------------------------------------------------------------
    | ESTADOS LOCALES
    |--------------------------------------------------------------------------
    */

    public function isPendiente(): bool
    {
        return $this->estado === self::ESTADO_PENDIENTE;
    }

    public function isCreando(): bool
    {
        return $this->estado === self::ESTADO_CREANDO;
    }

    public function isPendienteAprobacion(): bool
    {
        return $this->estado
            === self::ESTADO_PENDIENTE_APROBACION;
    }

    public function isAprobada(): bool
    {
        return $this->estado === self::ESTADO_APROBADA;
    }

    public function isActiva(): bool
    {
        return $this->estado === self::ESTADO_ACTIVA;
    }

    public function isSuspendida(): bool
    {
        return $this->estado === self::ESTADO_SUSPENDIDA;
    }

    public function isCancelada(): bool
    {
        return $this->estado === self::ESTADO_CANCELADA;
    }

    public function isVencida(): bool
    {
        return $this->estado === self::ESTADO_VENCIDA;
    }

    public function tieneError(): bool
    {
        return $this->estado === self::ESTADO_ERROR;
    }

    public function isFinalizada(): bool
    {
        return $this->isCancelada()
            || $this->isVencida();
    }

    public function isEnContratacion(): bool
    {
        return $this->isPendiente()

            || $this->isCreando()

            || $this->isPendienteAprobacion()

            || $this->isAprobada();
    }

    /*
    |--------------------------------------------------------------------------
    | ESTADOS EXTERNOS
    |--------------------------------------------------------------------------
    */

    public function isActivaEnPayPal(): bool
    {
        return $this->estado_proveedor
            === self::PAYPAL_ACTIVE;
    }

    public function isSuspendidaEnPayPal(): bool
    {
        return $this->estado_proveedor
            === self::PAYPAL_SUSPENDED;
    }

    public function isCanceladaEnPayPal(): bool
    {
        return $this->estado_proveedor
            === self::PAYPAL_CANCELLED;
    }

    public function isVencidaEnPayPal(): bool
    {
        return $this->estado_proveedor
            === self::PAYPAL_EXPIRED;
    }

    /*
    |--------------------------------------------------------------------------
    | IDENTIFICADORES EXTERNOS
    |--------------------------------------------------------------------------
    */

    public function tieneProductoPayPal(): bool
    {
        return filled($this->paypal_product_id);
    }

    public function tienePlanPayPal(): bool
    {
        return filled($this->paypal_plan_id);
    }

    public function tieneSuscripcionPayPal(): bool
    {
        return is_string($this->paypal_subscription_id)

            && preg_match(

                '/^I-[A-Za-z0-9]{1,98}$/D',

                $this->paypal_subscription_id

            ) === 1;
    }

    public function tienePagadorPayPal(): bool
    {
        return filled($this->paypal_payer_id);
    }

    public function tieneIdentificadoresCompletos(): bool
    {
        return $this->tieneProductoPayPal()

            && $this->tienePlanPayPal()

            && $this->tieneSuscripcionPayPal();
    }

    /*
    |--------------------------------------------------------------------------
    | VINCULACIÓN CON EL ESTUDIANTE
    |--------------------------------------------------------------------------
    */

    public function tieneUsuarioVinculado(): bool
    {
        return $this->user_id !== null;
    }

    public function tieneEstudianteHabilitado(): bool
    {
        return $this->tieneUsuarioVinculado()

            && $this->user !== null

            && $this->user->isEstudianteActivo()

            && $this->user->hasVerifiedEmail();
    }

    /*
    |--------------------------------------------------------------------------
    | FACTURACIÓN
    |--------------------------------------------------------------------------
    */

    public function isFacturacionMensual(): bool
    {
        return $this->intervalo_facturacion
            === self::INTERVALO_MENSUAL;
    }

    public function isFacturacionAnual(): bool
    {
        return $this->intervalo_facturacion
            === self::INTERVALO_ANUAL;
    }

    public function tieneRenovacionAutomatica(): bool
    {
        return $this->renovacion_automatica === true;
    }

    public function tieneFacturacionActiva(): bool
    {
        return $this->isActiva()

            && $this->isActivaEnPayPal()

            && $this->tieneRenovacionAutomatica()

            && $this->tieneSuscripcionPayPal();
    }

    public function tienePrimerPagoRegistrado(): bool
    {
        return $this->primer_pago_at !== null;
    }

    public function tienePagosFallidos(): bool
    {
        return $this->pagos_fallidos > 0;
    }

    public function tieneSaldoPendiente(): bool
    {
        return preg_match(

            '/[1-9]/',

            (string) $this->saldo_pendiente

        ) === 1

            && !str_starts_with(
                (string) $this->saldo_pendiente,
                '-'
            );
    }

    public function tieneProximoCobro(): bool
    {
        return $this->tieneFacturacionActiva()

            && $this->proximo_cobro_at !== null;
    }

    public function tieneCobroPendienteDeRevision(): bool
    {
        return $this->tieneProximoCobro()

            && $this->proximo_cobro_at->isPast();
    }

    /*
    |--------------------------------------------------------------------------
    | CONDICIONES COMERCIALES
    |--------------------------------------------------------------------------
    */

    public function tieneCondicionesComercialesValidas(): bool
    {
        $precio = (string) $this->precio;

        return preg_match(

            '/^[0-9]{1,10}\.[0-9]{2}$/D',

            $precio

        ) === 1

            && preg_match('/[1-9]/', $precio) === 1

            && $this->moneda === 'USD'

            && $this->cantidad_encuentros > 0

            && $this->plazo_reserva_dias > 0

            && $this->isFacturacionMensual()

            && $this->intervalo_cantidad === 1

            && $this->tieneRenovacionAutomatica()

            && filled($this->nombre_es)

            && filled($this->nombre_en);
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDAR RELACIONES COMERCIALES
    |--------------------------------------------------------------------------
    */

    public function tieneRelacionesComercialesValidas(): bool
    {
        $orden = $this->orden;

        $item = $this->ordenItem;

        $producto = $this->producto;

        $plan = $this->productoPayPal;

        if (
            $orden === null
            || $item === null
            || $producto === null
            || $plan === null
        ) {

            return false;
        }

        if (
            (int) $item->orden_id !== (int) $orden->id

            || (int) $item->producto_id !== (int) $producto->id

            || (int) $plan->producto_id !== (int) $producto->id
        ) {

            return false;
        }

        if (
            !$orden->isSuscripcion()

            || !$item->isSuscripcion()

            || !$item->isGrupal()

            || !$producto->isSuscripcion()

            || !$producto->isGrupal()

            || $item->cantidad !== 1
        ) {

            return false;
        }

        if (
            $orden->user_id !== null

            && (int) $orden->user_id !== (int) $this->user_id
        ) {

            return false;
        }

        if (
            $plan->proveedor !== $this->proveedor

            || $plan->entorno !== $this->entorno

            || $plan->merchant_id !== $this->merchant_id

            || $plan->aplicacion_id !== $this->aplicacion_id
        ) {

            return false;
        }

        if (
            $plan->paypal_product_id !== $this->paypal_product_id

            || $plan->paypal_plan_id !== $this->paypal_plan_id
        ) {

            return false;
        }

        if (
            filled($item->paypal_product_id)

            && $item->paypal_product_id !== $this->paypal_product_id
        ) {

            return false;
        }

        if (
            filled($item->paypal_plan_id)

            && $item->paypal_plan_id !== $this->paypal_plan_id
        ) {

            return false;
        }

        return true;
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDAR CONDICIONES CONTRATADAS
    |--------------------------------------------------------------------------
    |
    | Comparamos con la orden original y la versión
    | histórica del plan, no con el precio actual
    | del catálogo comercial.
    |
    */

    public function coincideConCondicionesContratadas(): bool
    {
        if (
            !$this->tieneCondicionesComercialesValidas()

            || !$this->tieneRelacionesComercialesValidas()
        ) {

            return false;
        }

        $orden = $this->orden;

        $item = $this->ordenItem;

        $plan = $this->productoPayPal;

        return (string) $this->precio
            === (string) $orden->total

            && (string) $this->precio
            === (string) $item->total

            && (string) $this->precio
            === (string) $item->precio_unitario

            && (string) $this->precio
            === (string) $plan->precio

            && $this->moneda === $orden->moneda

            && $this->moneda === $item->moneda

            && $this->moneda === $plan->moneda

            && $this->cantidad_encuentros
            === $item->cantidad_encuentros

            && $this->cantidad_encuentros
            === $item->total_encuentros

            && $this->cantidad_encuentros
            === $plan->cantidad_encuentros

            && $this->plazo_reserva_dias
            === $item->plazo_reserva_dias

            && $this->plazo_reserva_dias
            === $plan->plazo_reserva_dias

            && $this->intervalo_facturacion
            === $item->intervalo_facturacion

            && $this->intervalo_facturacion
            === $plan->intervalo_facturacion

            && $this->intervalo_cantidad
            === $plan->intervalo_cantidad

            && $this->renovacion_automatica
            === $plan->renovacion_automatica;
    }

    /*
    |--------------------------------------------------------------------------
    | DISPONIBILIDAD PARA CREACIÓN EXTERNA
    |--------------------------------------------------------------------------
    */

    public function puedeCrearseEnPayPal(): bool
    {
        if (
            !$this->exists

            || !$this->isPendiente()

            || filled($this->paypal_subscription_id)

            || !$this->perteneceALaAplicacionActual()

            || !$this->coincideConCondicionesContratadas()
        ) {

            return false;
        }

        return $this->orden->puedePagarse()

            && $this->orden->items()->count() === 1

            && $this->productoPayPal->puedeContratarse();
    }

    /*
    |--------------------------------------------------------------------------
    | DISPONIBILIDAD PARA APROBACIÓN
    |--------------------------------------------------------------------------
    */

    public function puedeSolicitarAprobacion(): bool
    {
        return $this->isPendienteAprobacion()

            && $this->estado_proveedor
            === self::PAYPAL_APPROVAL_PENDING

            && $this->tieneSuscripcionPayPal()

            && $this->perteneceALaAplicacionActual()

            && !$this->tienePrimerPagoRegistrado()

            && $this->cancelacion_solicitada_at === null

            && $this->orden !== null

            && (
                $this->orden->puedePagarse()
                || $this->orden->isProcesando()
            );
    }

    /*
    |--------------------------------------------------------------------------
    | DISPONIBILIDAD PARA SINCRONIZACIÓN
    |--------------------------------------------------------------------------
    */

    public function puedeSincronizarse(): bool
    {
        return $this->tieneSuscripcionPayPal()

            && $this->perteneceALaAplicacionActual();
    }

    /*
    |--------------------------------------------------------------------------
    | CANCELACIÓN
    |--------------------------------------------------------------------------
    */

    public function tieneCancelacionSolicitada(): bool
    {
        return $this->cancelacion_solicitada_at !== null;
    }

    public function tieneCancelacionPendiente(): bool
    {
        return $this->tieneCancelacionSolicitada()

            && !$this->isFinalizada()

            && !$this->isCanceladaEnPayPal()

            && !$this->isVencidaEnPayPal();
    }

    public function puedeSolicitarCancelacion(): bool
    {
        return $this->perteneceALaAplicacionActual()

            && $this->tieneSuscripcionPayPal()

            && !$this->isFinalizada()

            && !$this->tieneCancelacionSolicitada()

            && in_array(

                $this->estado,

                [

                    self::ESTADO_APROBADA,

                    self::ESTADO_ACTIVA,

                    self::ESTADO_SUSPENDIDA,

                ],

                true

            )

            && in_array(

                $this->estado_proveedor,

                [

                    self::PAYPAL_APPROVED,

                    self::PAYPAL_ACTIVE,

                    self::PAYPAL_SUSPENDED,

                ],

                true

            );
    }

    /*
    |--------------------------------------------------------------------------
    | FORMATO DE IMPORTES
    |--------------------------------------------------------------------------
    */

    public function getPrecioFormateado(
        ?string $idioma = null
    ): string {

        $idioma = $idioma ?? app()->getLocale();

        return $this->moneda . ' ' . number_format(

            (float) $this->precio,

            2,

            $idioma === 'es' ? ',' : '.',

            $idioma === 'es' ? '.' : ','

        );
    }

    public function getSaldoPendienteFormateado(
        ?string $idioma = null
    ): string {

        $idioma = $idioma ?? app()->getLocale();

        return $this->moneda . ' ' . number_format(

            (float) $this->saldo_pendiente,

            2,

            $idioma === 'es' ? ',' : '.',

            $idioma === 'es' ? '.' : ','

        );
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES: PROVEEDOR Y ENTORNO
    |--------------------------------------------------------------------------
    */

    public function scopePayPal(
        Builder $query
    ): Builder {

        return $query->where(
            'proveedor',
            self::PROVEEDOR_PAYPAL
        );
    }

    public function scopeSandbox(
        Builder $query
    ): Builder {

        return $query->where(
            'entorno',
            self::ENTORNO_SANDBOX
        );
    }

    public function scopeLive(
        Builder $query
    ): Builder {

        return $query->where(
            'entorno',
            self::ENTORNO_LIVE
        );
    }

    public function scopeDelEntornoActual(
        Builder $query
    ): Builder {

        $entorno = config('paypal.mode');

        if (
            !in_array(

                $entorno,

                [
                    self::ENTORNO_SANDBOX,
                    self::ENTORNO_LIVE,
                ],

                true

            )
        ) {

            return $query->whereRaw('1 = 0');
        }

        return $query
            ->payPal()
            ->where('entorno', $entorno);
    }

    public function scopeDelComercioActual(
        Builder $query
    ): Builder {

        $merchantId = config('paypal.merchant_id');

        if (
            !is_string($merchantId)
            || blank($merchantId)
        ) {

            return $query->whereRaw('1 = 0');
        }

        return $query

            ->delEntornoActual()

            ->where('merchant_id', $merchantId);
    }

    public function scopeDeLaAplicacionActual(
        Builder $query
    ): Builder {

        $clientId = config('paypal.client_id');

        if (
            !is_string($clientId)
            || blank($clientId)
        ) {

            return $query->whereRaw('1 = 0');
        }

        return $query

            ->delComercioActual()

            ->where(

                'aplicacion_id',

                hash('sha256', trim($clientId))

            );
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES: ESTADOS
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

    public function scopePendientesAprobacion(
        Builder $query
    ): Builder {

        return $query->where(
            'estado',
            self::ESTADO_PENDIENTE_APROBACION
        );
    }

    public function scopeAprobadas(
        Builder $query
    ): Builder {

        return $query->where(
            'estado',
            self::ESTADO_APROBADA
        );
    }

    public function scopeActivas(
        Builder $query
    ): Builder {

        return $query->where(
            'estado',
            self::ESTADO_ACTIVA
        );
    }

    public function scopeSuspendidas(
        Builder $query
    ): Builder {

        return $query->where(
            'estado',
            self::ESTADO_SUSPENDIDA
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

    public function scopeVencidas(
        Builder $query
    ): Builder {

        return $query->where(
            'estado',
            self::ESTADO_VENCIDA
        );
    }

    public function scopeConError(
        Builder $query
    ): Builder {

        return $query->where(
            'estado',
            self::ESTADO_ERROR
        );
    }

    public function scopeFinalizadas(
        Builder $query
    ): Builder {

        return $query->whereIn(

            'estado',

            [

                self::ESTADO_CANCELADA,

                self::ESTADO_VENCIDA,

            ]

        );
    }

    public function scopeNoFinalizadas(
        Builder $query
    ): Builder {

        return $query->whereNotIn(

            'estado',

            [

                self::ESTADO_CANCELADA,

                self::ESTADO_VENCIDA,

            ]

        );
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES: RELACIONES
    |--------------------------------------------------------------------------
    */

    public function scopePorUsuario(
        Builder $query,
        int $userId
    ): Builder {

        return $query->where(
            'user_id',
            $userId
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

    public function scopePorProducto(
        Builder $query,
        int $productoId
    ): Builder {

        return $query->where(
            'producto_id',
            $productoId
        );
    }

    public function scopePorProductoPayPal(
        Builder $query,
        int $productoPayPalId
    ): Builder {

        return $query->where(
            'producto_paypal_id',
            $productoPayPalId
        );
    }

    public function scopeConUsuario(
        Builder $query
    ): Builder {

        return $query->whereNotNull('user_id');
    }

    public function scopeSinUsuario(
        Builder $query
    ): Builder {

        return $query->whereNull('user_id');
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES: IDENTIFICADORES EXTERNOS
    |--------------------------------------------------------------------------
    */

    public function scopeConSuscripcionPayPal(
        Builder $query
    ): Builder {

        return $query

            ->whereNotNull('paypal_subscription_id')

            ->where('paypal_subscription_id', '<>', '');
    }

    public function scopePorSuscripcionPayPal(
        Builder $query,
        string $paypalSubscriptionId
    ): Builder {

        return $query->where(

            'paypal_subscription_id',

            $paypalSubscriptionId

        );
    }

    public function scopePorPlanPayPal(
        Builder $query,
        string $paypalPlanId
    ): Builder {

        return $query->where(

            'paypal_plan_id',

            $paypalPlanId

        );
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES: FACTURACIÓN
    |--------------------------------------------------------------------------
    */

    public function scopeConFacturacionActiva(
        Builder $query
    ): Builder {

        return $query

            ->activas()

            ->conSuscripcionPayPal()

            ->where(
                'estado_proveedor',
                self::PAYPAL_ACTIVE
            )

            ->where('renovacion_automatica', true);
    }

    public function scopeConPrimerPagoRegistrado(
        Builder $query
    ): Builder {

        return $query->whereNotNull('primer_pago_at');
    }

    public function scopeSinPrimerPagoRegistrado(
        Builder $query
    ): Builder {

        return $query->whereNull('primer_pago_at');
    }

    public function scopeConPagosFallidos(
        Builder $query
    ): Builder {

        return $query->where('pagos_fallidos', '>', 0);
    }

    public function scopeConSaldoPendiente(
        Builder $query
    ): Builder {

        return $query->where('saldo_pendiente', '>', 0);
    }

    public function scopeCobrosPendientesDeRevision(
        Builder $query
    ): Builder {

        return $query

            ->conFacturacionActiva()

            ->whereNotNull('proximo_cobro_at')

            ->where('proximo_cobro_at', '<', now());
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES: CANCELACIONES
    |--------------------------------------------------------------------------
    */

    public function scopeConCancelacionSolicitada(
        Builder $query
    ): Builder {

        return $query->whereNotNull(
            'cancelacion_solicitada_at'
        );
    }

    public function scopeConCancelacionPendiente(
        Builder $query
    ): Builder {

        return $query

            ->noFinalizadas()

            ->conCancelacionSolicitada()

            ->where(function (Builder $query) {

                $query

                    ->whereNull('estado_proveedor')

                    ->orWhereNotIn(

                        'estado_proveedor',

                        [

                            self::PAYPAL_CANCELLED,

                            self::PAYPAL_EXPIRED,

                        ]

                    );
            });
    }

    /*
|--------------------------------------------------------------------------
| SCOPES: COBERTURA ACADÉMICA
|--------------------------------------------------------------------------
*/

    public function scopeConCoberturaAcademica(
        Builder $query
    ): Builder {
        return $query->whereHas(
            'periodosMembresiasVigentes'
        );
    }


    public function scopeSinCoberturaAcademica(
        Builder $query
    ): Builder {
        return $query->whereDoesntHave(
            'periodosMembresiasVigentes'
        );
    }


    public function scopeConPeriodosMembresias(
        Builder $query
    ): Builder {
        return $query->whereHas(
            'periodosMembresias'
        );
    }


    public function scopeSinPeriodosMembresias(
        Builder $query
    ): Builder {
        return $query->whereDoesntHave(
            'periodosMembresias'
        );
    }


    public function scopeConPeriodosMembresiasFuturos(
        Builder $query
    ): Builder {
        return $query->whereHas(
            'periodosMembresiasFuturos'
        );
    }


    public function scopeConCoberturaAcademicaEn(
        Builder $query,
        CarbonInterface $fecha
    ): Builder {
        return $query->whereHas(
            'periodosMembresias',
            fn(Builder $periodos) => $periodos
                ->conCoberturaEn($fecha)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES: ORDENAMIENTO
    |--------------------------------------------------------------------------
    */

    public function scopeRecientes(
        Builder $query
    ): Builder {

        return $query

            ->orderByDesc('created_at')

            ->orderByDesc('id');
    }

    public function scopePorProximoCobro(
        Builder $query
    ): Builder {

        return $query

            ->orderByRaw('proximo_cobro_at IS NULL')

            ->orderBy('proximo_cobro_at')

            ->orderBy('id');
    }
}
