<?php

namespace App\Services\PayPal;

use App\Models\Orden;
use App\Models\Pago;
use App\Models\Suscripcion;
use App\Services\PostPagoContratacionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Carbon;
use RuntimeException;
use Throwable;

class PayPalPagoService
{
    public function __construct(
        private readonly PayPalAuthService $auth,
        private readonly PayPalHttpService $http,
        private readonly PayPalOrdenService $ordenes,
        private readonly PayPalSuscripcionService $suscripciones
    ) {}

    /** Consulta independiente de la orden; nunca confía en el importe del navegador. */
    public function registrarPagoIndividual(Orden $orden): Pago
    {
        $this->validarConfiguracion();
        $resultado = $this->ordenes->consultarOrden($orden);
        $captura = $resultado['captura'] ?? [];
        if (($resultado['pago_confirmado'] ?? false) !== true) {
            throw new RuntimeException('La captura no está confirmada.');
        }
        $id = $this->identificador($captura['paypal_capture_id'] ?? null);
        $externa = $this->identificador($resultado['paypal_order_id'] ?? null);
        $fecha = $this->fecha($captura['fecha_creacion'] ?? null);
        $pago = DB::transaction(function () use ($orden, $resultado, $captura, $id, $externa, $fecha) {
            $o = Orden::query()->lockForUpdate()->findOrFail($orden->id);
            if (
                !$o->isPagoUnico() || $o->items()->count() !== 1
                || !$o->items()->where('modalidad', 'individual')->where('tipo_pago', 'unico')->exists()
                || ($resultado['orden_uuid'] ?? null) !== $o->uuid
                || ($resultado['merchant_id'] ?? null) !== config('paypal.merchant_id')
                || ($resultado['entorno'] ?? null) !== $this->auth->getMode()
            ) {
                throw new RuntimeException('La captura no corresponde a la orden.');
            }
            $this->validarImporte($captura['importe'] ?? null, $captura['moneda'] ?? null, $o->total, $o->moneda);
            $p = $this->buscarTransaccion($id);
            if ($p) {
                $this->validarExistente($p, $o, null, $id);
                if ($p->paypal_order_id !== $externa) throw new RuntimeException('Orden externa incompatible.');
                $this->completarImportes($p, $captura['comision'] ?? null, $captura['moneda_comision'] ?? null, $captura['importe_neto'] ?? null, $captura['moneda_importe_neto'] ?? null);
                if ($p->isDirty()) $p->save();
                return $p;
            }
            if (
                !in_array($o->estado, ['pendiente', 'procesando'], true)
                || Pago::query()->where('orden_id', $o->id)->whereNotNull('confirmado_at')->exists()
            ) {
                throw new RuntimeException('La orden requiere conciliación manual.');
            }
            $p = $this->nuevoPago($o, null, Pago::TIPO_UNICO, $fecha);
            $p->paypal_order_id = $externa;
            $p->paypal_capture_id = $id;
            $p->paypal_transaction_id = $id;
            $this->completarImportes($p, $captura['comision'] ?? null, $captura['moneda_comision'] ?? null, $captura['importe_neto'] ?? null, $captura['moneda_importe_neto'] ?? null);
            $p->save();
            $this->confirmarOrden($o, $fecha);
            return $p;
        }, 3);

        $this->procesarDespuesDelPago($pago);

        return $pago;
    }

    /** Busca el cobro en el historial oficial de la suscripción. No concede encuentros. */
    public function registrarPagoSuscripcion(Suscripcion $suscripcion, string $transaccionId, string $fechaEvento): Pago
    {
        $this->validarConfiguracion();
        $id = $this->identificador($transaccionId);
        $s = Suscripcion::query()->findOrFail($suscripcion->id);
        if (!$s->perteneceALaAplicacionActual() || !$s->tieneSuscripcionPayPal()) {
            throw new RuntimeException('Suscripción externa incompatible.');
        }
        $this->suscripciones->consultarSuscripcion($s);
        $fecha = $this->fecha($fechaEvento);
        $response = $this->http->get('/v1/billing/subscriptions/' . $this->identificador($s->paypal_subscription_id) . '/transactions', [
            'start_time' => $fecha->copy()->subDay()->utc()->format('Y-m-d\TH:i:s\Z'),
            'end_time' => $fecha->copy()->addDay()->utc()->format('Y-m-d\TH:i:s\Z'),
        ]);
        if (!$response->successful()) throw new RuntimeException('No se pudo consultar el cobro recurrente.');
        $coincidencias = collect($response->json('transactions', []))->filter(fn($t) => is_array($t) && ($t['id'] ?? null) === $id)->values();
        if ($coincidencias->count() !== 1) throw new RuntimeException('Cobro no localizado; requiere conciliación.');
        $t = $coincidencias->first();
        if (($t['status'] ?? null) !== 'COMPLETED') throw new RuntimeException('Cobro recurrente no confirmado.');
        $fecha = $this->fecha($t['time'] ?? null);
        $pago = DB::transaction(function () use ($s, $id, $t, $fecha) {
            $o = Orden::query()->lockForUpdate()->findOrFail($s->orden_id);
            $actual = Suscripcion::query()->lockForUpdate()->findOrFail($s->id);
            if (
                !$actual->perteneceALaAplicacionActual() || $actual->paypal_subscription_id !== $s->paypal_subscription_id
                || !$actual->coincideConCondicionesContratadas() || !$o->isSuscripcion()
            ) {
                throw new RuntimeException('Condiciones de suscripción incompatibles.');
            }
            $this->validarImporte(data_get($t, 'amount_with_breakdown.gross_amount.value'), data_get($t, 'amount_with_breakdown.gross_amount.currency_code'), $actual->precio, $actual->moneda);
            $p = $this->buscarTransaccion($id);
            if ($p) {
                $this->validarExistente($p, $o, $actual, $id);
                $this->completarImportes($p, data_get($t, 'amount_with_breakdown.fee_amount.value'), data_get($t, 'amount_with_breakdown.fee_amount.currency_code'), data_get($t, 'amount_with_breakdown.net_amount.value'), data_get($t, 'amount_with_breakdown.net_amount.currency_code'));
                if ($p->isDirty()) $p->save();
                return $p;
            }
            $previo = Pago::query()->where('suscripcion_id', $actual->id)->whereNotNull('confirmado_at')->orderByDesc('confirmado_at')->first();
            if ($previo && $fecha->lte($previo->confirmado_at)) throw new RuntimeException('Cobro fuera de secuencia; requiere conciliación.');
            if (!$previo && !in_array($o->estado, ['pendiente', 'procesando'], true)) throw new RuntimeException('Primer cobro requiere conciliación.');
            if ($previo && $o->estado !== 'pagada') throw new RuntimeException('Renovación requiere conciliación.');
            $p = $this->nuevoPago($o, $actual, $previo ? Pago::TIPO_SUSCRIPCION_RENOVACION : Pago::TIPO_SUSCRIPCION_INICIAL, $fecha);
            $p->paypal_subscription_id = $actual->paypal_subscription_id;
            $p->paypal_transaction_id = $id;
            $this->completarImportes($p, data_get($t, 'amount_with_breakdown.fee_amount.value'), data_get($t, 'amount_with_breakdown.fee_amount.currency_code'), data_get($t, 'amount_with_breakdown.net_amount.value'), data_get($t, 'amount_with_breakdown.net_amount.currency_code'));
            $p->save();
            if (!$previo) {
                $this->confirmarOrden($o, $fecha);
                $actual->primer_pago_at = $fecha;
            }
            $actual->ultimo_pago_at = $fecha;
            $actual->save();
            return $p;
        }, 3);

        $this->procesarDespuesDelPago($pago);

        return $pago;
    }

    /** Ejecuta la contratación solo después del commit financiero definitivo. */
    private function procesarDespuesDelPago(Pago $pago): void
    {
        if (
            !config('contratacion.activacion.automatica', false)
            || !in_array($pago->tipo, [
                Pago::TIPO_UNICO,
                Pago::TIPO_SUSCRIPCION_INICIAL,
                Pago::TIPO_SUSCRIPCION_RENOVACION,
            ], true)
            || $pago->estado !== Pago::ESTADO_COMPLETADO
            || !$pago->tieneConfirmacion()
            || $pago->importe_reembolsado > 0
        ) {
            return;
        }

        $pagoId = $pago->id;
        $procesar = static function () use ($pagoId): void {
            try {
                $resultado = app(PostPagoContratacionService::class)->reprocesar($pagoId);

                if (!empty($resultado['pendiente']) || !empty($resultado['fallido'])) {
                    Log::warning('Contratación posterior al pago pendiente de atención.', [
                        'pago_id' => $pagoId,
                        'estado' => $resultado['estado'],
                        'motivo' => $resultado['motivo'] ?? null,
                    ]);
                }
            } catch (Throwable $exception) {
                // Un error comercial o de correo no invalida el pago confirmado.
                try {
                    Log::error('No se pudo procesar la contratación posterior al pago.', [
                        'pago_id' => $pagoId,
                        'tipo_error' => get_class($exception),
                    ]);
                } catch (Throwable) {
                    // Tampoco propagar un fallo del sistema de logs.
                }
            }
        };

        if (DB::transactionLevel() > 0) {
            DB::afterCommit($procesar);
        } else {
            $procesar();
        }
    }

    /** Completa únicamente datos financieros faltantes, sin alterar el estado del pago. */
    private function completarImportes(Pago $p, mixed $comision, mixed $monedaComision, mixed $neto, mixed $monedaNeto): void
    {
        $bruto = $this->centavos($p->importe);
        $fee = $this->importeOpcional($comision, $monedaComision, $p->moneda, $bruto);
        $net = $this->importeOpcional($neto, $monedaNeto, $p->moneda, $bruto);
        $feeActual = $p->comision === null ? $fee : $this->centavos($p->comision, true);
        $netActual = $p->importe_neto === null ? $net : $this->centavos($p->importe_neto, true);

        if (($fee !== null && $feeActual !== $fee) || ($net !== null && $netActual !== $net)
            || ($feeActual !== null && $netActual !== null && $feeActual + $netActual !== $bruto)
        ) {
            throw new RuntimeException('Desglose financiero incompatible; requiere conciliación.');
        }

        if ($p->comision === null && $fee !== null) $p->comision = $comision;
        if ($p->importe_neto === null && $net !== null) $p->importe_neto = $neto;
    }

    private function importeOpcional(mixed $valor, mixed $moneda, string $esperada, int $bruto): ?int
    {
        if ($valor === null && $moneda === null) return null;
        if ($moneda !== $esperada) throw new RuntimeException('Moneda del desglose financiero incompatible.');
        $importe = $this->centavos($valor, true);
        if ($importe > $bruto) throw new RuntimeException('Desglose financiero inválido.');
        return $importe;
    }

    private function nuevoPago(Orden $o, ?Suscripcion $s, string $tipo, Carbon $fecha): Pago
    {
        $p = new Pago();
        $p->orden_id = $o->id;
        $p->suscripcion_id = $s?->id;
        $p->user_id = $s ? $s->user_id : $o->user_id;
        $p->proveedor = 'paypal';
        $p->entorno = $this->auth->getMode();
        $p->merchant_id = config('paypal.merchant_id');
        $p->tipo = $tipo;
        $p->importe = $s ? $s->precio : $o->total;
        $p->moneda = $s ? $s->moneda : $o->moneda;
        $p->estado = Pago::ESTADO_COMPLETADO;
        $p->estado_proveedor = 'COMPLETED';
        $p->confirmado_at = $fecha;
        return $p;
    }

    private function buscarTransaccion(string $id): ?Pago
    {
        $registros = Pago::query()->where('proveedor', 'paypal')->where('entorno', $this->auth->getMode())
            ->where(fn($q) => $q->where('paypal_transaction_id', $id)->orWhere('paypal_capture_id', $id))->lockForUpdate()->get();
        if ($registros->count() > 1) throw new RuntimeException('Identificador financiero duplicado.');
        return $registros->first();
    }

    private function validarExistente(Pago $p, Orden $o, ?Suscripcion $s, string $id): void
    {
        if (
            !$p->perteneceAlComercioActual() || $p->orden_id !== $o->id || $p->suscripcion_id !== $s?->id
            || !$p->tieneConfirmacion() || ($s && $p->paypal_subscription_id !== $s->paypal_subscription_id)
            || (!$s && $p->paypal_capture_id !== $id)
        ) throw new RuntimeException('Transacción existente incompatible.');
        $this->validarImporte($p->importe, $p->moneda, $s ? $s->precio : $o->total, $s ? $s->moneda : $o->moneda);
    }

    private function confirmarOrden(Orden $o, Carbon $fecha): void
    {
        $o->estado = Orden::ESTADO_PAGADA;
        $o->pagada_at = $fecha;
        $o->save();
    }

    private function validarImporte(mixed $valor, mixed $moneda, mixed $esperado, mixed $monedaEsperada): void
    {
        if ($moneda !== 'USD' || $moneda !== $monedaEsperada || $this->centavos($valor) !== $this->centavos($esperado)) {
            throw new RuntimeException('Importe o moneda incompatible.');
        }
    }

    private function centavos(mixed $valor, bool $permitirCero = false): int
    {
        if (!is_string($valor) || !preg_match('/^([0-9]{1,10})(?:\.([0-9]{1,2}))?$/D', $valor, $m)) throw new RuntimeException('Importe inválido.');
        $n = (int) $m[1] * 100 + (int) str_pad($m[2] ?? '', 2, '0');
        if (!$permitirCero && $n <= 0) throw new RuntimeException('Importe inválido.');
        return $n;
    }

    private function identificador(mixed $id): string
    {
        if (!is_string($id) || !preg_match('/^[A-Za-z0-9_-]{1,100}$/D', $id)) throw new RuntimeException('Identificador externo inválido.');
        return $id;
    }

    private function fecha(mixed $fecha): Carbon
    {
        if (!is_string($fecha) || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/D', $fecha)) throw new RuntimeException('Fecha externa inválida.');
        return Carbon::parse($fecha)->utc();
    }

    private function validarConfiguracion(): void
    {
        if (!$this->http->isHabilitado() || !$this->auth->tieneCredenciales() || !$this->http->tieneComercioConfigurado()) throw new RuntimeException('PayPal no está configurado o habilitado.');
    }

    public function getConfiguracion(): array
    {
        return [
            'habilitado' => $this->http->isHabilitado(),
            'entorno' => $this->auth->getMode(),
            'credenciales_configuradas' => $this->auth->tieneCredenciales(),
            'comercio_configurado' => $this->http->tieneComercioConfigurado(),
            'activacion_automatica' => (bool) config('contratacion.activacion.automatica', false),
        ];
    }
}
