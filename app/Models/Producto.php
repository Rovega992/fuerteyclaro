<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Producto extends Model
{
    use HasFactory;

    protected $table = 'productos';

    /*
    |--------------------------------------------------------------------------
    | CONSTANTES
    |--------------------------------------------------------------------------
    */

    public const MODALIDAD_GRUPAL = 'grupal';

    public const MODALIDAD_INDIVIDUAL = 'individual';

    public const PAGO_SUSCRIPCION = 'suscripcion';

    public const PAGO_UNICO = 'unico';

    public const INTERVALO_MENSUAL = 'mensual';

    public const INTERVALO_ANUAL = 'anual';

    /*
    |--------------------------------------------------------------------------
    | ASIGNACIÓN MASIVA
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'codigo',
        'slug',
        'nombre_es',
        'nombre_en',
        'descripcion_es',
        'descripcion_en',
        'modalidad',
        'tipo_pago',
        'precio',
        'moneda',
        'cantidad_encuentros',
        'plazo_reserva_dias',
        'intervalo_facturacion',
        'destacado',
        'visible_web',
        'activo',
        'orden',
    ];

    /*
    |--------------------------------------------------------------------------
    | VALORES PREDETERMINADOS
    |--------------------------------------------------------------------------
    */

    protected $attributes = [
        'moneda' => 'USD',
        'plazo_reserva_dias' => 14,
        'destacado' => false,
        'visible_web' => false,
        'activo' => false,
        'orden' => 0,
    ];

    /*
    |--------------------------------------------------------------------------
    | CONVERSIÓN DE TIPOS
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'cantidad_encuentros' => 'integer',
            'plazo_reserva_dias' => 'integer',
            'destacado' => 'boolean',
            'visible_web' => 'boolean',
            'activo' => 'boolean',
            'orden' => 'integer',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | IDENTIFICACIÓN MEDIANTE SLUG
    |--------------------------------------------------------------------------
    */

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
    /*
|--------------------------------------------------------------------------
| RELACIONES
|--------------------------------------------------------------------------
*/

    public function ordenItems(): HasMany
    {
        return $this->hasMany(
            OrdenItem::class,
            'producto_id'
        );
    }

    public function suscripciones(): HasMany
    {
        return $this->hasMany(
            Suscripcion::class,
            'producto_id'
        );
    }

    public function operaciones(): HasMany
    {
        return $this->hasMany(
            PagoOperacion::class,
            'producto_id'
        );
    }
    /*
    |--------------------------------------------------------------------------
    | INTERNACIONALIZACIÓN
    |--------------------------------------------------------------------------
    */

    public function getNombre(?string $idioma = null): string
    {
        $idioma = $idioma ?? app()->getLocale();

        if ($idioma === 'en') {
            return $this->nombre_en ?: $this->nombre_es;
        }

        return $this->nombre_es ?: $this->nombre_en;
    }

    public function getDescripcion(?string $idioma = null): ?string
    {
        $idioma = $idioma ?? app()->getLocale();

        if ($idioma === 'en') {
            return $this->descripcion_en
                ?: $this->descripcion_es;
        }

        return $this->descripcion_es
            ?: $this->descripcion_en;
    }

    /*
    |--------------------------------------------------------------------------
    | MODALIDAD DEL PRODUCTO
    |--------------------------------------------------------------------------
    */

    public function isGrupal(): bool
    {
        return $this->modalidad === self::MODALIDAD_GRUPAL;
    }

    public function isIndividual(): bool
    {
        return $this->modalidad === self::MODALIDAD_INDIVIDUAL;
    }

    /*
    |--------------------------------------------------------------------------
    | TIPO DE PAGO
    |--------------------------------------------------------------------------
    */

    public function isSuscripcion(): bool
    {
        return $this->tipo_pago === self::PAGO_SUSCRIPCION;
    }

    public function isPagoUnico(): bool
    {
        return $this->tipo_pago === self::PAGO_UNICO;
    }

    public function tieneRenovacionAutomatica(): bool
    {
        return $this->isSuscripcion();
    }

    /*
    |--------------------------------------------------------------------------
    | ESTADO Y DISPONIBILIDAD
    |--------------------------------------------------------------------------
    */

    public function isActivo(): bool
    {
        return $this->activo;
    }

    public function isVisibleWeb(): bool
    {
        return $this->visible_web;
    }

    public function isDestacado(): bool
    {
        return $this->destacado;
    }

    public function puedeContratarse(): bool
    {
        return $this->isActivo()
            && $this->isVisibleWeb()
            && $this->cantidad_encuentros > 0
            && $this->plazo_reserva_dias > 0
            && $this->precio > 0;
    }

    /*
    |--------------------------------------------------------------------------
    | CONFIGURACIÓN DE PAYPAL
    |--------------------------------------------------------------------------
    */

    public function tienePlanPayPal(): bool
    {
        return filled($this->paypal_product_id)
            && filled($this->paypal_plan_id);
    }

    /*
    |--------------------------------------------------------------------------
    | FORMATO DEL PRECIO
    |--------------------------------------------------------------------------
    */

    public function getPrecioFormateado(
        ?string $idioma = null
    ): string {
        $idioma = $idioma ?? app()->getLocale();

        $precio = (string) $this->precio;

        [$entero, $decimales] = array_pad(
            explode('.', $precio, 2),
            2,
            '00'
        );

        $separadorMiles = $idioma === 'en' ? ',' : '.';

        $separadorDecimal = $idioma === 'en' ? '.' : ',';

        $entero = preg_replace(
            '/\B(?=(\d{3})+(?!\d))/',
            $separadorMiles,
            $entero
        );

        return $entero
            . $separadorDecimal
            . str_pad($decimales, 2, '0')
            . ' '
            . $this->moneda;
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES DE CONSULTA
    |--------------------------------------------------------------------------
    */

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    public function scopeInactivos(Builder $query): Builder
    {
        return $query->where('activo', false);
    }

    public function scopeVisiblesWeb(Builder $query): Builder
    {
        return $query->where('visible_web', true);
    }

    public function scopeDestacados(Builder $query): Builder
    {
        return $query->where('destacado', true);
    }

    public function scopeContratables(Builder $query): Builder
    {
        return $query
            ->activos()
            ->visiblesWeb()
            ->where('precio', '>', 0)
            ->where('cantidad_encuentros', '>', 0)
            ->where('plazo_reserva_dias', '>', 0);
    }

    public function scopeGrupales(Builder $query): Builder
    {
        return $query->where(
            'modalidad',
            self::MODALIDAD_GRUPAL
        );
    }

    public function scopeIndividuales(Builder $query): Builder
    {
        return $query->where(
            'modalidad',
            self::MODALIDAD_INDIVIDUAL
        );
    }

    public function scopeSuscripciones(Builder $query): Builder
    {
        return $query->where(
            'tipo_pago',
            self::PAGO_SUSCRIPCION
        );
    }

    public function scopePagosUnicos(Builder $query): Builder
    {
        return $query->where(
            'tipo_pago',
            self::PAGO_UNICO
        );
    }

    public function scopeOrdenados(Builder $query): Builder
    {
        return $query
            ->orderBy('orden')
            ->orderBy('id');
    }

    /*
|--------------------------------------------------------------------------
| CONFIGURACIONES COMERCIALES DE PAYPAL
|--------------------------------------------------------------------------
*/

    public function productosPayPal(): HasMany
    {
        return $this->hasMany(
            ProductoPayPal::class,
            'producto_id'
        );
    }

    /*
|--------------------------------------------------------------------------
| CONFIGURACIONES DE LA APLICACIÓN ACTUAL
|--------------------------------------------------------------------------
*/

    public function productosPayPalActuales(): HasMany
    {
        return $this->productosPayPal()
            ->deLaAplicacionActual();
    }

    /*
|--------------------------------------------------------------------------
| CONFIGURACIONES VIGENTES
|--------------------------------------------------------------------------
*/

    public function productosPayPalVigentes(): HasMany
    {
        return $this->productosPayPalActuales()
            ->vigentes();
    }

    /*
|--------------------------------------------------------------------------
| OBTENER CONFIGURACIÓN VIGENTE
|--------------------------------------------------------------------------
*/

    public function getProductoPayPalVigente(): ?ProductoPayPal
    {
        $registros = $this->productosPayPalVigentes()
            ->limit(2)
            ->get();

        /*
    | No seleccionamos arbitrariamente una versión
    | cuando existen múltiples configuraciones vigentes.
    */

        if ($registros->count() > 1) {

            throw new \RuntimeException(
                'Existe más de una configuración vigente '
                    . 'de PayPal para este producto.'
            );
        }

        return $registros->first();
    }

    /*
|--------------------------------------------------------------------------
| OBTENER ÚLTIMA VERSIÓN
|--------------------------------------------------------------------------
*/

    public function getUltimaVersionPayPal(): ?ProductoPayPal
    {
        return $this->productosPayPalActuales()
            ->ultimasVersiones()
            ->first();
    }

    /*
|--------------------------------------------------------------------------
| COMPROBAR CONFIGURACIÓN COMERCIAL
|--------------------------------------------------------------------------
*/

    public function tieneConfiguracionPayPalVigente(): bool
    {
        return $this->getProductoPayPalVigente() !== null;
    }

    public function tienePlanPayPalDisponible(): bool
    {
        if (!$this->isSuscripcion()) {

            return false;
        }

        $registro = $this->getProductoPayPalVigente();

        return $registro !== null
            && $registro->puedeContratarse();
    }

    /*
|--------------------------------------------------------------------------
| OBTENER IDENTIFICADORES EXTERNOS VIGENTES
|--------------------------------------------------------------------------
*/

    public function getPaypalProductIdVigente(): ?string
    {
        $registro = $this->getProductoPayPalVigente();

        if (
            $registro === null
            || !$registro->puedeContratarse()
        ) {

            return null;
        }

        return $registro->paypal_product_id;
    }

    public function getPaypalPlanIdVigente(): ?string
    {
        $registro = $this->getProductoPayPalVigente();

        if (
            $registro === null
            || !$registro->puedeContratarse()
        ) {

            return null;
        }

        return $registro->paypal_plan_id;
    }

    /*
|--------------------------------------------------------------------------
| DISPONIBILIDAD PARA PAGOS MEDIANTE PAYPAL
|--------------------------------------------------------------------------
*/

    public function puedeContratarseConPayPal(): bool
    {
        if (!$this->puedeContratarse()) {

            return false;
        }

        if (!config('paypal.habilitado', false)) {

            return false;
        }

        if (
            !in_array(
                config('paypal.mode'),
                ['sandbox', 'live'],
                true
            )
        ) {

            return false;
        }

        if (
            blank(config('paypal.client_id'))
            || blank(config('paypal.client_secret'))
            || blank(config('paypal.merchant_id'))
        ) {

            return false;
        }

        if (
            $this->moneda !== 'USD'
            || $this->moneda !== config('paypal.business.currency')
        ) {

            return false;
        }

        /*
    | Los pagos individuales utilizan Orders API.
    | No requieren un plan de suscripción externo.
    */

        if ($this->isIndividual() && $this->isPagoUnico()) {

            return true;
        }

        /*
    | Las membresías grupales requieren un plan
    | vigente, activo y comercialmente compatible.
    */

        if ($this->isGrupal() && $this->isSuscripcion()) {

            return $this->tienePlanPayPalDisponible();
        }

        return false;
    }
}
