<?php

namespace App\Services\PayPal;

use App\Models\Orden;
use App\Models\Pago;
use App\Models\PagoOperacion;
use App\Models\PagoReembolso;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class PayPalReembolsoService
{
    public function __construct(
        private readonly PayPalHttpService $http,
        private readonly PayPalOperacionService $operaciones
    ) {}

    /** Reserva el importe y registra la operación antes de comunicarse con PayPal. */
    public function solicitarReembolso(Pago $pago, User $usuario, string $importe, string $claveSolicitud, ?string $motivo = null): PagoReembolso
    {
        $this->validarHabilitacion();
        if (!$usuario->exists || !$usuario->isAdmin() || !$usuario->isActivo() || !Str::isUuid($claveSolicitud)) {
            throw new RuntimeException('Solicitud de reembolso no autorizada o inválida.');
        }
        $importe = $this->decimal($this->centavos($importe));
        return DB::transaction(function () use ($pago, $usuario, $importe, $claveSolicitud, $motivo) {
            $p = Pago::query()->lockForUpdate()->findOrFail($pago->id);
            $existente = PagoReembolso::query()->where('uuid', $claveSolicitud)->first();
            if ($existente) {
                if ((int) $existente->pago_id !== (int) $p->id || (int) $existente->solicitado_por !== (int) $usuario->id || $existente->importe !== $importe || !$existente->perteneceAlComercioActual()) {
                    throw new RuntimeException('La clave de solicitud ya está utilizada.');
                }
                return $existente;
            }
            if (!$p->puedeSolicitarReembolso($importe)) {
                throw new RuntimeException('El pago no admite el importe solicitado.');
            }
            $r = new PagoReembolso;
            $r->uuid = $claveSolicitud;
            $r->pago_id = $p->id;
            $r->solicitado_por = $usuario->id;
            $r->proveedor = $p->proveedor;
            $r->entorno = $p->entorno;
            $r->merchant_id = $p->merchant_id;
            $r->importe = $importe;
            $r->moneda = $p->moneda;
            $r->origen = PagoReembolso::ORIGEN_ADMINISTRACION;
            $r->motivo = $motivo;
            $r->solicitado_at = now();
            $op = $this->operaciones->registrar(PagoOperacion::OPERACION_REEMBOLSAR_PAGO, 'POST', $this->endpoint($p), 'reembolso:' . $r->uuid, $this->datos($p, $importe), $p->orden, $p, null, $p->suscripcion);
            $r->pago_operacion_id = $op->id;
            $r->save();
            return $r;
        }, 3);
    }

    public function ejecutarReembolso(PagoReembolso $reembolso): PagoReembolso
    {
        $this->validarHabilitacion();
        $r = DB::transaction(function () use ($reembolso) {
            $p = Pago::query()->lockForUpdate()->findOrFail($reembolso->pago_id);
            $r = PagoReembolso::query()->lockForUpdate()->findOrFail($reembolso->id);
            if (!$r->isPendiente() || !$r->perteneceAlComercioActual() || !$r->tieneVinculacionComercialValida() || !$r->tieneImporteValido() || !$p->tieneConfirmacion() || $p->isRevertido() || $p->isReembolsado() || !$r->operacion?->puedeIniciarse()) {
                throw new RuntimeException('El reembolso no está disponible para ejecución.');
            }
            $r->estado = PagoReembolso::ESTADO_PROCESANDO;
            $r->save();
            return $r;
        }, 3);
        try {
            $op = $this->operaciones->ejecutar($r->operacion, $this->datos($r->pago, $r->importe), true);
            if (!$op->isExitosa() || blank($op->recurso_externo_id)) {
                throw new RuntimeException('Resultado pendiente de conciliación.');
            }
            // El identificador proviene de la respuesta a nuestra propia operación.
            return $this->sincronizarReembolso($r, $op->recurso_externo_id);
        } catch (Throwable $e) {
            DB::transaction(function () use ($r) {
                Pago::query()->lockForUpdate()->findOrFail($r->pago_id);
                $actual = PagoReembolso::query()->lockForUpdate()->findOrFail($r->id);
                if ($actual->isProcesando()) {
                    $actual->estado = PagoReembolso::ESTADO_INDETERMINADO;
                    $actual->codigo_error = 'CONCILIACION_REQUERIDA';
                    $actual->save();
                }
            });
            throw new RuntimeException('El reembolso requiere conciliación; no vuelva a ejecutarlo.');
        }
    }

    /** Solo admite identificadores ya vinculados o provenientes de la operación propia. */
    public function sincronizarReembolso(PagoReembolso $reembolso, ?string $refundId = null): PagoReembolso
    {
        $this->validarHabilitacion();
        $r = PagoReembolso::query()->findOrFail($reembolso->id);
        $id = $refundId ?? $r->paypal_refund_id ?? $r->operacion?->recurso_externo_id;
        if (!$r->perteneceAlComercioActual() || !$r->tieneVinculacionComercialValida() || !is_string($id) || !preg_match('/^[A-Za-z0-9_-]{1,100}$/D', $id) || ($r->paypal_refund_id !== $id && (!$r->operacion?->isExitosa() || $r->operacion->recurso_externo_id !== $id))) {
            throw new RuntimeException('Identificador de devolución no vinculado.');
        }
        $base = $r->pago->isPagoUnico() ? '/v2/payments/refunds/' : '/v1/payments/refund/';
        $response = $this->http->get($base . $id);
        if (!$response->successful()) {
            throw new RuntimeException('No fue posible consultar el reembolso.');
        }
        $d = $response->json();
        $v2 = $r->pago->isPagoUnico();
        if (($d['id'] ?? null) !== $id || ($d['amount'][$v2 ? 'currency_code' : 'currency'] ?? null) !== $r->moneda || $this->centavos((string) ($d['amount'][$v2 ? 'value' : 'total'] ?? '')) !== $this->centavos($r->importe)) {
            throw new RuntimeException('La devolución externa no coincide con la registrada.');
        }
        if (!$v2 && ($d['sale_id'] ?? null) !== $r->pago->paypal_transaction_id) {
            throw new RuntimeException('La venta original no coincide.');
        }
        $estado = strtoupper((string) ($d[$v2 ? 'status' : 'state'] ?? ''));
        return DB::transaction(function () use ($r, $id, $estado, $d) {
            $p = Pago::query()->lockForUpdate()->findOrFail($r->pago_id);
            $a = PagoReembolso::query()->lockForUpdate()->findOrFail($r->id);
            if ($a->tieneConfirmacion()) {
                $this->sincronizarEstadoOrden($p);

                return $a;
            }
            $a->paypal_refund_id = $id;
            $a->estado_proveedor = $estado;
            $a->sincronizado_at = now();
            if ($estado === 'COMPLETED') {
                $total = $this->centavos($p->getTotalReembolsado());
                if ($total !== $this->centavos($p->importe_reembolsado) || $p->isRevertido() || !$p->tieneConfirmacion() || $total + $this->centavos($a->importe) > $this->centavos($p->importe)) {
                    throw new RuntimeException('El saldo requiere conciliación manual.');
                }
                $total += $this->centavos($a->importe);
                $a->estado = PagoReembolso::ESTADO_COMPLETADO;
                $a->confirmado_at = Carbon::parse($d['update_time'] ?? $d['create_time'] ?? now())->utc();
                $a->procesado_at = now();
                $p->importe_reembolsado = $this->decimal($total);
                $p->estado = $total === $this->centavos($p->importe) ? Pago::ESTADO_REEMBOLSADO : Pago::ESTADO_REEMBOLSADO_PARCIALMENTE;
                $p->reembolsado_at = $a->confirmado_at;
                $p->save();

                $this->sincronizarEstadoOrden($p);
            } elseif (in_array($estado, ['FAILED', 'CANCELLED'], true)) {
                $a->estado = $estado === 'FAILED' ? PagoReembolso::ESTADO_FALLIDO : PagoReembolso::ESTADO_CANCELADO;
                $a->{$estado === 'FAILED' ? 'fallido_at' : 'cancelado_at'} = now();
            } else {
                $a->estado = PagoReembolso::ESTADO_INDETERMINADO;
            }
            $a->save();
            return $a;
        }, 3);
    }
    /**
     * Sincroniza el estado de la orden según el reembolso
     * de su pago original.
     *
     * Los reembolsos de renovaciones no modifican
     * el estado de la contratación inicial.
     */
    private function sincronizarEstadoOrden(Pago $p): void
    {
        if (!in_array($p->tipo, ['unico', 'suscripcion_inicial'], true)) {
            return;
        }

        if (!$p->tieneConfirmacion() || $p->isRevertido()) {
            return;
        }

        $orden = Orden::query()
            ->lockForUpdate()
            ->findOrFail($p->orden_id);

        if (!in_array($orden->estado, [
            Orden::ESTADO_PAGADA,
            Orden::ESTADO_REEMBOLSADA_PARCIALMENTE,
            Orden::ESTADO_REEMBOLSADA,
        ], true)) {
            throw new RuntimeException(
                'El estado de la orden requiere conciliación manual.'
            );
        }

        $importePago = $this->centavos($p->importe);
        $importeOrden = $this->centavos($orden->total);
        $reembolsado = $this->centavos($p->importe_reembolsado);

        if (
            $p->moneda !== $orden->moneda
            || $importePago !== $importeOrden
            || $reembolsado > $importePago
        ) {
            throw new RuntimeException(
                'Los importes de la orden requieren conciliación manual.'
            );
        }

        if ($reembolsado === 0) {
            return;
        }

        $nuevoEstado = $reembolsado === $importePago
            ? Orden::ESTADO_REEMBOLSADA
            : Orden::ESTADO_REEMBOLSADA_PARCIALMENTE;

        if (
            $orden->estado === Orden::ESTADO_REEMBOLSADA
            && $nuevoEstado !== Orden::ESTADO_REEMBOLSADA
        ) {
            throw new RuntimeException(
                'El estado del reembolso requiere conciliación manual.'
            );
        }

        if ($orden->estado !== $nuevoEstado) {
            $orden->estado = $nuevoEstado;
            $orden->save();
        }
    }
    private function endpoint(Pago $p): string
    {
        $id = $p->getIdentificadorTransaccion();
        if (!is_string($id) || !preg_match('/^[A-Za-z0-9_-]{1,100}$/D', $id)) throw new RuntimeException('Transacción inválida.');
        return ($p->isPagoUnico() ? '/v2/payments/captures/' : '/v1/payments/sale/') . $id . '/refund';
    }

    private function datos(Pago $p, string $importe): array
    {
        return ['amount' => $p->isPagoUnico() ? ['value' => $importe, 'currency_code' => $p->moneda] : ['total' => $importe, 'currency' => $p->moneda]];
    }

    private function centavos(string $importe): int
    {
        if (!preg_match('/^([0-9]{1,10})(?:\.([0-9]{1,2}))?$/D', $importe, $m)) throw new RuntimeException('Importe inválido.');
        return (int) $m[1] * 100 + (int) str_pad($m[2] ?? '', 2, '0');
    }

    private function decimal(int $centavos): string
    {
        return sprintf('%d.%02d', intdiv($centavos, 100), $centavos % 100);
    }

    private function validarHabilitacion(): void
    {
        if (!config('paypal.habilitado') || blank(config('paypal.merchant_id'))) throw new RuntimeException('PayPal no está habilitado.');
    }
}
