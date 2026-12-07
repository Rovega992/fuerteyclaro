<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrdenItem extends Model
{
    use HasFactory;

    protected $table = 'orden_items';

    /*
    |--------------------------------------------------------------------------
    | MODALIDADES
    |--------------------------------------------------------------------------
    */

    public const MODALIDAD_GRUPAL = 'grupal';

    public const MODALIDAD_INDIVIDUAL = 'individual';

    /*
    |--------------------------------------------------------------------------
    | TIPOS DE PAGO
    |--------------------------------------------------------------------------
    */

    public const PAGO_SUSCRIPCION = 'suscripcion';

    public const PAGO_UNICO = 'unico';

    /*
    |--------------------------------------------------------------------------
    | INTERVALOS DE FACTURACIÓN
    |--------------------------------------------------------------------------
    */

    public const INTERVALO_MENSUAL = 'mensual';

    public const INTERVALO_ANUAL = 'anual';

    /*
    |--------------------------------------------------------------------------
    | ASIGNACIÓN MASIVA
    |--------------------------------------------------------------------------
    |
    | Los datos comerciales deberán asignarse exclusivamente
    | desde el servicio interno de contratación.
    |
    */

    protected $guarded = ['*'];

    /*
    |--------------------------------------------------------------------------
    | VALORES PREDETERMINADOS
    |--------------------------------------------------------------------------
    */

    protected $attributes = [

        'cantidad' => 1,

        'plazo_reserva_dias' => 14,

        'descuento' => '0.00',

        'moneda' => 'USD',

    ];

    /*
    |--------------------------------------------------------------------------
    | CONVERSIÓN DE ATRIBUTOS
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [

            'cantidad' => 'integer',

            'cantidad_encuentros' => 'integer',

            'total_encuentros' => 'integer',

            'plazo_reserva_dias' => 'integer',

            'precio_unitario' => 'decimal:2',

            'subtotal' => 'decimal:2',

            'descuento' => 'decimal:2',

            'total' => 'decimal:2',

        ];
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

    public function producto(): BelongsTo
    {
        return $this->belongsTo(
            Producto::class,
            'producto_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | INTERNACIONALIZACIÓN
    |--------------------------------------------------------------------------
    */

    public function getNombre(
        ?string $idioma = null
    ): string {

        $idioma = $idioma ?? app()->getLocale();

        if ($idioma === 'en') {

            return $this->nombre_en
                ?: $this->nombre_es;

        }

        return $this->nombre_es
            ?: $this->nombre_en;
    }

    public function getDescripcion(
        ?string $idioma = null
    ): ?string {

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
    | MODALIDAD DEL SERVICIO
    |--------------------------------------------------------------------------
    */

    public function isGrupal(): bool
    {
        return $this->modalidad ===
            self::MODALIDAD_GRUPAL;
    }

    public function isIndividual(): bool
    {
        return $this->modalidad ===
            self::MODALIDAD_INDIVIDUAL;
    }

    /*
    |--------------------------------------------------------------------------
    | TIPO DE CONTRATACIÓN
    |--------------------------------------------------------------------------
    */

    public function isSuscripcion(): bool
    {
        return $this->tipo_pago ===
            self::PAGO_SUSCRIPCION;
    }

    public function isPagoUnico(): bool
    {
        return $this->tipo_pago ===
            self::PAGO_UNICO;
    }

    public function tieneRenovacionAutomatica(): bool
    {
        return $this->isSuscripcion();
    }

    public function isFacturacionMensual(): bool
    {
        return $this->isSuscripcion()
            && $this->intervalo_facturacion ===
                self::INTERVALO_MENSUAL;
    }

    public function isFacturacionAnual(): bool
    {
        return $this->isSuscripcion()
            && $this->intervalo_facturacion ===
                self::INTERVALO_ANUAL;
    }

    /*
    |--------------------------------------------------------------------------
    | IDENTIFICACIÓN DEL SERVICIO
    |--------------------------------------------------------------------------
    */

    public function isMembresiaGrupal(): bool
    {
        return $this->isGrupal()
            && $this->isSuscripcion();
    }

    public function isClaseIndividual(): bool
    {
        return $this->isIndividual()
            && $this->isPagoUnico()
            && $this->total_encuentros === 1;
    }

    public function isPaqueteIndividual(): bool
    {
        return $this->isIndividual()
            && $this->isPagoUnico()
            && $this->total_encuentros > 1;
    }

    /*
    |--------------------------------------------------------------------------
    | REFERENCIAS DE PAYPAL
    |--------------------------------------------------------------------------
    */

    public function tienePlanPayPal(): bool
    {
        return filled($this->paypal_product_id)
            && filled($this->paypal_plan_id);
    }

    /*
    |--------------------------------------------------------------------------
    | PLAZO PARA REALIZAR RESERVAS
    |--------------------------------------------------------------------------
    |
    | El plazo comienza a partir de la confirmación
    | efectiva del pago.
    |
    | Para las renovaciones de membresías se utilizará
    | posteriormente la fecha de pago de cada período.
    |
    */

    public function getFechaLimiteReserva():
        ?\Illuminate\Support\Carbon
    {
        $orden = $this->orden;

        if (!$orden || !$orden->tienePagoConfirmado()) {

            return null;

        }

        return $orden->pagada_at
            ->copy()
            ->addDays($this->plazo_reserva_dias);
    }

    /*
    |--------------------------------------------------------------------------
    | FORMATO DE IMPORTES
    |--------------------------------------------------------------------------
    */

    public function getPrecioUnitarioFormateado(
        ?string $idioma = null
    ): string {

        return $this->formatearImporte(
            (string) $this->precio_unitario,
            $idioma
        );
    }

    public function getSubtotalFormateado(
        ?string $idioma = null
    ): string {

        return $this->formatearImporte(
            (string) $this->subtotal,
            $idioma
        );
    }

    public function getDescuentoFormateado(
        ?string $idioma = null
    ): string {

        return $this->formatearImporte(
            (string) $this->descuento,
            $idioma
        );
    }

    public function getTotalFormateado(
        ?string $idioma = null
    ): string {

        return $this->formatearImporte(
            (string) $this->total,
            $idioma
        );
    }

    private function formatearImporte(
        string $importe,
        ?string $idioma = null
    ): string {

        $idioma = $idioma ?? app()->getLocale();

        [$entero, $decimal] = array_pad(
            explode('.', $importe, 2),
            2,
            '00'
        );

        $separadorMiles = $idioma === 'en'
            ? ','
            : '.';

        $separadorDecimal = $idioma === 'en'
            ? '.'
            : ',';

        $entero = preg_replace(
            '/\B(?=(\d{3})+(?!\d))/',
            $separadorMiles,
            $entero
        );

        return $entero
            . $separadorDecimal
            . str_pad($decimal, 2, '0')
            . ' '
            . $this->moneda;
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES DE CONSULTA
    |--------------------------------------------------------------------------
    */

    public function scopeGrupales(
        Builder $query
    ): Builder {

        return $query->where(
            'modalidad',
            self::MODALIDAD_GRUPAL
        );
    }

    public function scopeIndividuales(
        Builder $query
    ): Builder {

        return $query->where(
            'modalidad',
            self::MODALIDAD_INDIVIDUAL
        );
    }

    public function scopeSuscripciones(
        Builder $query
    ): Builder {

        return $query->where(
            'tipo_pago',
            self::PAGO_SUSCRIPCION
        );
    }

    public function scopePagosUnicos(
        Builder $query
    ): Builder {

        return $query->where(
            'tipo_pago',
            self::PAGO_UNICO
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

    public function scopePorCodigo(
        Builder $query,
        string $codigo
    ): Builder {

        return $query->where(
            'producto_codigo',
            $codigo
        );
    }

    public function scopeDeOrdenesPagadas(
        Builder $query
    ): Builder {

        return $query->whereHas(
            'orden',
            function (Builder $query) {

                $query->where(
                    'estado',
                    Orden::ESTADO_PAGADA
                )
                ->whereNotNull('pagada_at');

            }
        );
    }
}