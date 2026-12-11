<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class PagoReembolso extends Model
{
    use HasFactory;

    protected $table = 'pagos_reembolsos';

    public const PROVEEDOR_PAYPAL = 'paypal';
    public const ENTORNO_SANDBOX = 'sandbox';
    public const ENTORNO_LIVE = 'live';
    public const ORIGEN_ADMINISTRACION = 'administracion';
    public const ORIGEN_PAYPAL = 'paypal';
    public const ESTADO_PENDIENTE = 'pendiente';
    public const ESTADO_PROCESANDO = 'procesando';
    public const ESTADO_COMPLETADO = 'completado';
    public const ESTADO_FALLIDO = 'fallido';
    public const ESTADO_CANCELADO = 'cancelado';
    public const ESTADO_INDETERMINADO = 'indeterminado';

    // Los servicios financieros asignan los atributos explícitamente.
    protected $guarded = ['*'];

    protected $attributes = [
        'proveedor' => self::PROVEEDOR_PAYPAL,
        'moneda' => 'USD',
        'origen' => self::ORIGEN_PAYPAL,
        'estado' => self::ESTADO_PENDIENTE,
    ];

    protected function casts(): array
    {
        return [
            'importe' => 'decimal:2',
            'solicitado_at' => 'datetime',
            'confirmado_at' => 'datetime',
            'procesado_at' => 'datetime',
            'fallido_at' => 'datetime',
            'cancelado_at' => 'datetime',
            'sincronizado_at' => 'datetime',
            'estado_proveedor_actualizado_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (PagoReembolso $reembolso) {
            if (blank($reembolso->uuid)) {
                $reembolso->uuid = (string) Str::uuid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function pago(): BelongsTo
    {
        return $this->belongsTo(Pago::class, 'pago_id');
    }

    public function operacion(): BelongsTo
    {
        return $this->belongsTo(PagoOperacion::class, 'pago_operacion_id');
    }

    public function solicitante(): BelongsTo
    {
        return $this->belongsTo(User::class, 'solicitado_por');
    }
    /*
|--------------------------------------------------------------------------
| RELACIONES ACADÉMICAS
|--------------------------------------------------------------------------
*/

    public function movimientosCreditos(): HasMany
    {
        return $this->hasMany(
            MovimientoCredito::class,
            'pago_reembolso_id'
        );
    }


    public function periodosMembresias(): HasMany
    {
        return $this->hasMany(
            PeriodoMembresia::class,
            'pago_reembolso_id'
        );
    }

    public function isPayPal(): bool
    {
        return $this->proveedor === self::PROVEEDOR_PAYPAL;
    }

    public function perteneceAlEntornoActual(): bool
    {
        return $this->isPayPal() && $this->entorno === config('paypal.mode');
    }

    public function perteneceAlComercioActual(): bool
    {
        $merchantId = config('paypal.merchant_id');

        return $this->perteneceAlEntornoActual()
            && filled($merchantId)
            && $this->merchant_id === $merchantId;
    }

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
    public function isIndeterminado(): bool
    {
        return $this->estado === self::ESTADO_INDETERMINADO;
    }

    public function tieneIdentificadorPayPal(): bool
    {
        return filled($this->paypal_refund_id);
    }

    public function tieneConfirmacion(): bool
    {
        return $this->isCompletado()
            && $this->confirmado_at !== null
            && $this->tieneIdentificadorPayPal();
    }

    public function isProcesado(): bool
    {
        return $this->procesado_at !== null;
    }

    public function requiereConciliacion(): bool
    {
        return $this->isIndeterminado() || $this->isProcesando()
            || ($this->isPendiente() && $this->tieneIdentificadorPayPal());
    }

    public function tieneVinculacionComercialValida(): bool
    {
        $pago = $this->pago;

        return $pago !== null
            && $pago->proveedor === $this->proveedor
            && $pago->entorno === $this->entorno
            && filled($this->merchant_id)
            && $pago->merchant_id === $this->merchant_id
            && $pago->moneda === $this->moneda;
    }

    // Comparación exacta para DECIMAL(12,2), sin aritmética de punto flotante.
    private static function centavos(?string $importe): ?int
    {
        if ($importe === null || !preg_match('/^([0-9]{1,10})\.([0-9]{2})$/D', $importe, $partes)) {
            return null;
        }

        return (int) $partes[1] * 100 + (int) $partes[2];
    }

    public function tieneImporteValido(): bool
    {
        $importe = self::centavos($this->importe);
        $original = self::centavos($this->pago?->importe);

        return $importe !== null && $original !== null
            && $importe > 0 && $importe <= $original;
    }

    // Precondiciones informativas; el servicio debe revalidarlas bajo bloqueo.
    public function puedeProcesarse(): bool
    {
        return $this->tieneConfirmacion()
            && !$this->isProcesado()
            && $this->perteneceAlComercioActual()
            && $this->tieneVinculacionComercialValida()
            && $this->tieneImporteValido()
            && $this->pago->tieneConfirmacion()
            && !$this->pago->isRevertido();
    }

    /*
|--------------------------------------------------------------------------
| CONTROL DE CONSECUENCIAS ACADÉMICAS
|--------------------------------------------------------------------------
*/

    public function cumpleCondicionesBasicasAcademicas(): bool
    {
        return $this->exists
            && $this->tieneConfirmacion()
            && $this->perteneceAlComercioActual()
            && $this->tieneVinculacionComercialValida()
            && $this->tieneImporteValido()
            && $this->pago->tieneConfirmacion()
            && !(app()->environment('production')
                && $this->entorno !== self::ENTORNO_LIVE);
    }


    public function correspondeAPagoIndividual(): bool
    {
        return $this->pago !== null
            && $this->pago->isPagoUnico();
    }


    public function correspondeAPagoMembresia(): bool
    {
        return $this->pago !== null
            && $this->pago->isSuscripcion();
    }


    public function esReembolsoTotal(): bool
    {
        if (
            !$this->tieneConfirmacion()
            || !$this->tieneImporteValido()
        ) {

            return false;
        }

        return self::centavos($this->importe)
            === self::centavos($this->pago->importe);
    }


    public function esReembolsoParcial(): bool
    {
        if (
            !$this->tieneConfirmacion()
            || !$this->tieneImporteValido()
        ) {

            return false;
        }

        return self::centavos($this->importe)
            < self::centavos($this->pago->importe);
    }


    public function cantidadMovimientosCreditos(): int
    {
        return $this->movimientosCreditos()->count();
    }


    public function cantidadCreditosRevocados(): int
    {
        return $this->movimientosCreditos()
            ->where('tipo', MovimientoCredito::TIPO_REVOCACION)
            ->distinct()
            ->count('credito_clase_id');
    }


    public function cantidadPeriodosRevocados(): int
    {
        return $this->periodosMembresias()
            ->revocados()
            ->count();
    }


    public function tieneMovimientosCreditos(): bool
    {
        return $this->movimientosCreditos()->exists();
    }


    public function tienePeriodosRevocados(): bool
    {
        return $this->periodosMembresias()
            ->revocados()
            ->exists();
    }


    public function tieneConsecuenciasAcademicasRegistradas(): bool
    {
        return $this->tieneMovimientosCreditos()
            || $this->tienePeriodosRevocados();
    }

    public function scopeDelComercioActual(Builder $query): Builder
    {
        $merchantId = config('paypal.merchant_id');
        $entorno = config('paypal.mode');

        if (blank($merchantId) || !in_array($entorno, ['sandbox', 'live'], true)) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where('proveedor', self::PROVEEDOR_PAYPAL)
            ->where('entorno', $entorno)->where('merchant_id', $merchantId);
    }

    public function scopePorPago(Builder $query, int $pagoId): Builder
    {
        return $query->where('pago_id', $pagoId);
    }

    public function scopeCompletados(Builder $query): Builder
    {
        return $query->where('estado', self::ESTADO_COMPLETADO);
    }

    public function scopePendientesDeProcesamiento(Builder $query): Builder
    {
        return $query->completados()->whereNotNull('confirmado_at')
            ->whereNotNull('paypal_refund_id')->whereNull('procesado_at');
    }

    public function scopePendientesDeConciliacion(Builder $query): Builder
    {
        return $query->where(function (Builder $query) {
            $query->whereIn('estado', [self::ESTADO_INDETERMINADO, self::ESTADO_PROCESANDO])
                ->orWhere(function (Builder $query) {
                    $query->where('estado', self::ESTADO_PENDIENTE)->whereNotNull('paypal_refund_id');
                });
        });
    }
}
