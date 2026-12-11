<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class ProductoPayPal extends Model
{
    use HasFactory;

    protected $table = 'productos_paypal';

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

    public const ESTADO_CREANDO_PRODUCTO = 'creando_producto';

    public const ESTADO_PRODUCTO_CREADO = 'producto_creado';

    public const ESTADO_CREANDO_PLAN = 'creando_plan';

    public const ESTADO_ACTIVO = 'activo';

    public const ESTADO_INACTIVO = 'inactivo';

    public const ESTADO_ERROR = 'error';

    public const ESTADO_ARCHIVADO = 'archivado';

    /*
    |--------------------------------------------------------------------------
    | PROTECCIÓN DE ATRIBUTOS
    |--------------------------------------------------------------------------
    |
    | Los registros serán administrados exclusivamente
    | mediante los servicios internos de PayPal.
    |
    */

    protected $guarded = ['*'];

    protected $hidden = [

        'aplicacion_id',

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

        'version' => 1,

        'moneda' => 'USD',

        'plazo_reserva_dias' => 14,

        'intervalo_facturacion' => self::INTERVALO_MENSUAL,

        'intervalo_cantidad' => 1,

        'renovacion_automatica' => true,

        'estado' => self::ESTADO_PENDIENTE,

        'vigente' => false,

    ];

    /*
    |--------------------------------------------------------------------------
    | CONVERSIÓN DE ATRIBUTOS
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [

            'version' => 'integer',

            'precio' => 'decimal:2',

            'cantidad_encuentros' => 'integer',

            'plazo_reserva_dias' => 'integer',

            'intervalo_cantidad' => 'integer',

            'renovacion_automatica' => 'boolean',

            'vigente' => 'boolean',

            'producto_creado_at' => 'datetime',

            'plan_creado_at' => 'datetime',

            'activado_at' => 'datetime',

            'desactivado_at' => 'datetime',

            'sincronizado_at' => 'datetime',

            'archivado_at' => 'datetime',

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | EVENTOS DEL MODELO
    |--------------------------------------------------------------------------
    */

    protected static function booted(): void
    {
        static::creating(function (ProductoPayPal $registro) {

            if (blank($registro->uuid)) {

                $registro->uuid = (string) Str::uuid();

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

    public function producto(): BelongsTo
    {
        return $this->belongsTo(
            Producto::class,
            'producto_id'
        );
    }

    public function suscripciones(): HasMany
    {
        return $this->hasMany(
            Suscripcion::class,
            'producto_paypal_id'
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

    /*
    |--------------------------------------------------------------------------
    | IDENTIFICACIÓN COMERCIAL
    |--------------------------------------------------------------------------
    */

    public function perteneceAlComercioActual(): bool
    {
        $merchantId = config('paypal.merchant_id');

        return $this->perteneceAlEntornoActual()
            && is_string($merchantId)
            && filled($merchantId)
            && filled($this->merchant_id)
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
    | ESTADOS
    |--------------------------------------------------------------------------
    */

    public function isPendiente(): bool
    {
        return $this->estado === self::ESTADO_PENDIENTE;
    }

    public function isCreandoProducto(): bool
    {
        return $this->estado === self::ESTADO_CREANDO_PRODUCTO;
    }

    public function isProductoCreado(): bool
    {
        return $this->estado === self::ESTADO_PRODUCTO_CREADO;
    }

    public function isCreandoPlan(): bool
    {
        return $this->estado === self::ESTADO_CREANDO_PLAN;
    }

    public function isActivo(): bool
    {
        return $this->estado === self::ESTADO_ACTIVO;
    }

    public function isInactivo(): bool
    {
        return $this->estado === self::ESTADO_INACTIVO;
    }

    public function tieneError(): bool
    {
        return $this->estado === self::ESTADO_ERROR;
    }

    public function isArchivado(): bool
    {
        return $this->estado === self::ESTADO_ARCHIVADO;
    }

    public function isVigente(): bool
    {
        return $this->vigente === true;
    }

    public function isEnCreacion(): bool
    {
        return $this->isCreandoProducto()
            || $this->isCreandoPlan();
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

    public function tieneIdentificadoresCompletos(): bool
    {
        return $this->tieneProductoPayPal()
            && $this->tienePlanPayPal();
    }

    public function tienePlanPayPalActivo(): bool
    {
        return $this->tienePlanPayPal()
            && $this->estado_plan_paypal === 'ACTIVE';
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

    public function getIntervalUnitPayPal(): string
    {
        return match ($this->intervalo_facturacion) {

            self::INTERVALO_MENSUAL => 'MONTH',

            self::INTERVALO_ANUAL => 'YEAR',

            default => throw new \RuntimeException(
                'El intervalo de facturación no es válido.'
            ),

        };
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDACIÓN COMERCIAL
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

            && $this->tieneRenovacionAutomatica();
    }

    /*
    |--------------------------------------------------------------------------
    | COMPARAR CON EL PRODUCTO LOCAL
    |--------------------------------------------------------------------------
    |
    | Si se modifican las condiciones del producto local,
    | el plan anterior no debe utilizarse automáticamente
    | para nuevas contrataciones.
    |
    */

    public function coincideConProductoLocal(): bool
    {
        $producto = $this->producto;

        if ($producto === null) {

            return false;

        }

        return $producto->isGrupal()

            && $producto->isSuscripcion()

            && (string) $producto->precio
                === (string) $this->precio

            && $producto->moneda
                === $this->moneda

            && $producto->cantidad_encuentros
                === $this->cantidad_encuentros

            && $producto->plazo_reserva_dias
                === $this->plazo_reserva_dias

            && $producto->intervalo_facturacion
                === $this->intervalo_facturacion;
    }

    /*
    |--------------------------------------------------------------------------
    | DISPONIBILIDAD PARA CREAR RECURSOS EXTERNOS
    |--------------------------------------------------------------------------
    */

    public function puedeCrearseProducto(): bool
    {
        return $this->isPendiente()

            && !$this->tieneProductoPayPal()

            && !$this->tienePlanPayPal()

            && !$this->isVigente()

            && $this->perteneceALaAplicacionActual()

            && $this->tieneCondicionesComercialesValidas()

            && $this->coincideConProductoLocal();
    }

    public function puedeCrearsePlan(): bool
    {
        return $this->isProductoCreado()

            && $this->tieneProductoPayPal()

            && !$this->tienePlanPayPal()

            && !$this->isVigente()

            && $this->perteneceALaAplicacionActual()

            && $this->tieneCondicionesComercialesValidas()

            && $this->coincideConProductoLocal();
    }

    /*
    |--------------------------------------------------------------------------
    | DISPONIBILIDAD PARA NUEVAS SUSCRIPCIONES
    |--------------------------------------------------------------------------
    */

    public function puedeContratarse(): bool
    {
        return $this->isActivo()

            && $this->isVigente()

            && $this->perteneceALaAplicacionActual()

            && $this->tieneIdentificadoresCompletos()

            && $this->tienePlanPayPalActivo()

            && $this->tieneCondicionesComercialesValidas()

            && $this->coincideConProductoLocal()

            && $this->producto?->puedeContratarse() === true;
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

        $precio = number_format(
            (float) $this->precio,
            2,
            $idioma === 'es' ? ',' : '.',
            $idioma === 'es' ? '.' : ','
        );

        return $this->moneda . ' ' . $precio;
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

    public function scopeActivos(
        Builder $query
    ): Builder {

        return $query->where(
            'estado',
            self::ESTADO_ACTIVO
        );
    }

    public function scopeInactivos(
        Builder $query
    ): Builder {

        return $query->where(
            'estado',
            self::ESTADO_INACTIVO
        );
    }

    public function scopeArchivados(
        Builder $query
    ): Builder {

        return $query->where(
            'estado',
            self::ESTADO_ARCHIVADO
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

    public function scopeVigentes(
        Builder $query
    ): Builder {

        return $query->where('vigente', true);
    }

    public function scopeNoVigentes(
        Builder $query
    ): Builder {

        return $query->where('vigente', false);
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES: IDENTIFICADORES EXTERNOS
    |--------------------------------------------------------------------------
    */

    public function scopeConProductoPayPal(
        Builder $query
    ): Builder {

        return $query
            ->whereNotNull('paypal_product_id')
            ->where('paypal_product_id', '<>', '');
    }

    public function scopeConPlanPayPal(
        Builder $query
    ): Builder {

        return $query
            ->whereNotNull('paypal_plan_id')
            ->where('paypal_plan_id', '<>', '');
    }

    public function scopeConPlanActivo(
        Builder $query
    ): Builder {

        return $query
            ->conPlanPayPal()
            ->where('estado_plan_paypal', 'ACTIVE');
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES: CONSULTAS COMERCIALES
    |--------------------------------------------------------------------------
    */

    public function scopePorProducto(
        Builder $query,
        int $productoId
    ): Builder {

        return $query->where(
            'producto_id',
            $productoId
        );
    }

    public function scopePorVersion(
        Builder $query,
        int $version
    ): Builder {

        return $query->where(
            'version',
            $version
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

    public function scopePorProductoPayPal(
        Builder $query,
        string $paypalProductId
    ): Builder {

        return $query->where(
            'paypal_product_id',
            $paypalProductId
        );
    }

    public function scopeCandidatosAContratacion(
        Builder $query
    ): Builder {

        return $query

            ->deLaAplicacionActual()

            ->activos()

            ->vigentes()

            ->conProductoPayPal()

            ->conPlanActivo()

            ->where('precio', '>', 0)

            ->where('moneda', 'USD')

            ->where('cantidad_encuentros', '>', 0)

            ->where('plazo_reserva_dias', '>', 0)

            ->where(
                'intervalo_facturacion',
                self::INTERVALO_MENSUAL
            )

            ->where('intervalo_cantidad', 1)

            ->where('renovacion_automatica', true)

            ->whereHas('producto', function (Builder $query) {

                $query
                    ->where('activo', true)
                    ->where('visible_web', true)
                    ->where('modalidad', 'grupal')
                    ->where('tipo_pago', 'suscripcion');

            });
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES: ORDENAMIENTO
    |--------------------------------------------------------------------------
    */

    public function scopeUltimasVersiones(
        Builder $query
    ): Builder {

        return $query
            ->orderByDesc('version')
            ->orderByDesc('id');
    }

    public function scopeRecientes(
        Builder $query
    ): Builder {

        return $query
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }
}