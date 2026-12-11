<?php

namespace App\Services\PayPal;

use App\Models\Orden;
use App\Models\Pago;
use App\Models\PagoReembolso;
use App\Models\PagoWebhook;
use App\Models\PagoOperacion;
use App\Models\Suscripcion;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class PayPalWebhookProcessorService
{
    public function __construct(
        private readonly PayPalAuthService $auth,
        private readonly PayPalHttpService $http,
        private readonly PayPalOrdenService $ordenes,
        private readonly PayPalSuscripcionService $suscripciones,
        private readonly PayPalPagoService $pagos,
        private readonly PayPalReembolsoService $reembolsos
    ) {}

    public function procesar(PagoWebhook $webhook): PagoWebhook
    {
        if (!$this->http->isHabilitado()) {
            throw new RuntimeException('PayPal está deshabilitado.');
        }
        $evento = DB::transaction(function () use ($webhook) {
            $w = PagoWebhook::query()->lockForUpdate()->findOrFail($webhook->id);
            if (!$w->isVerificado() || !$w->perteneceAlWebhookActual()) {
                throw new RuntimeException('Evento no autorizado.');
            }
            if ($w->isFinalizado() || $w->isProcesando()) return $w;
            if (!$w->puedeProcesarse()) throw new RuntimeException('Evento no disponible para procesamiento.');
            $w->estado = PagoWebhook::ESTADO_PROCESANDO;
            $w->intentos++;
            $w->procesamiento_iniciado_at = now();
            $w->ultimo_intento_at = now();
            $w->save();
            return $w;
        }, 3);
        // Solo el proceso que reclamó el evento puede ejecutar efectos externos.
        if (!$evento->wasChanged('estado') || !$evento->isProcesando()) return $evento;
        try {
            $resultado = $this->despachar($evento);
            return $this->finalizar($evento, $resultado);
        } catch (Throwable $e) {
            DB::transaction(function () use ($evento) {
                $w = PagoWebhook::query()->lockForUpdate()->findOrFail($evento->id);
                if ($w->isProcesando()) {
                    $w->estado = PagoWebhook::ESTADO_FALLIDO;
                    $w->codigo_error = 'PROCESSING_ERROR';
                    $w->mensaje_error = 'El evento requiere conciliación antes de continuar.';
                    $w->save();
                }
            }, 3);
            throw new RuntimeException('No se pudo procesar el evento de PayPal.');
        }
    }

    private function despachar(PagoWebhook $w): array
    {
        $payload = $w->payload;
        if (($payload['id'] ?? null) !== $w->evento_id || ($payload['event_type'] ?? null) !== $w->tipo_evento) {
            throw new RuntimeException('Contenido del evento incompatible.');
        }
        $tipo = $w->tipo_evento;
        if (in_array($tipo, ['CHECKOUT.ORDER.APPROVED', 'PAYMENT.CAPTURE.COMPLETED'], true)) {
            $externa = $this->id($tipo === 'CHECKOUT.ORDER.APPROVED'
                ? data_get($payload, 'resource.id')
                : data_get($payload, 'resource.supplementary_data.related_ids.order_id'));
            $orden = $this->buscarOrden($externa);
            $consulta = $this->ordenes->consultarOrden($orden);
            if (($consulta['paypal_order_id'] ?? null) !== $externa) throw new RuntimeException('Orden externa incompatible.');
            if ($tipo === 'CHECKOUT.ORDER.APPROVED') {

                // Capturar solamente si PayPal confirma que la orden
                // está aprobada y disponible para captura.
                if (($consulta['puede_capturarse'] ?? false) === true) {
                    $consulta = $this->ordenes->capturarOrden($orden);
                }

                // No registrar un pago hasta confirmar su captura.
                if (($consulta['pago_confirmado'] ?? false) !== true) {
                    throw new RuntimeException(
                        'La captura del pago requiere conciliación.'
                    );
                }

                // Registrar el pago mediante el servicio existente.
                $pago = $this->pagos->registrarPagoIndividual($orden);

                return [
                    'orden_id' => $orden->id,
                    'pago_id' => $pago->id,
                ];
            }
            $captura = $this->id(data_get($payload, 'resource.id'));
            if (($consulta['captura']['paypal_capture_id'] ?? null) !== $captura) throw new RuntimeException('Captura incompatible.');
            $pago = $this->pagos->registrarPagoIndividual($orden);
            return ['orden_id' => $orden->id, 'pago_id' => $pago->id];
        }
        if ($tipo === 'PAYMENT.SALE.COMPLETED') {
            $s = $this->buscarSuscripcion($this->id(data_get($payload, 'resource.billing_agreement_id')));
            $fecha = data_get($payload, 'resource.create_time') ?? ($payload['create_time'] ?? null);
            if (!is_string($fecha)) throw new RuntimeException('Fecha de cobro ausente.');
            $pago = $this->pagos->registrarPagoSuscripcion($s, $this->id(data_get($payload, 'resource.id')), $fecha);
            return ['orden_id' => $s->orden_id, 'suscripcion_id' => $s->id, 'pago_id' => $pago->id];
        }
        if (in_array($tipo, [
            'BILLING.SUBSCRIPTION.CREATED',
            'BILLING.SUBSCRIPTION.ACTIVATED',
            'BILLING.SUBSCRIPTION.UPDATED',
            'BILLING.SUBSCRIPTION.CANCELLED',
            'BILLING.SUBSCRIPTION.SUSPENDED',
            'BILLING.SUBSCRIPTION.EXPIRED'
        ], true)) {
            $s = $this->buscarSuscripcion($this->id(data_get($payload, 'resource.id')));
            $this->suscripciones->sincronizarSuscripcion($s);
            return ['orden_id' => $s->orden_id, 'suscripcion_id' => $s->id];
        }
        if (in_array($tipo, ['PAYMENT.CAPTURE.REFUNDED', 'PAYMENT.SALE.REFUNDED'], true)) {
            return $this->procesarReembolso($w);
        }
        if ($tipo === 'BILLING.SUBSCRIPTION.PAYMENT.FAILED') {
            $s = $this->buscarSuscripcion($this->id(data_get($payload, 'resource.id')));
            $this->suscripciones->sincronizarSuscripcion($s);
            return ['orden_id' => $s->orden_id, 'suscripcion_id' => $s->id];
        }
        if (str_contains($tipo, 'REFUND') || str_contains($tipo, 'REVERSED') || str_contains($tipo, 'DENIED')) {
            throw new RuntimeException('Evento financiero pendiente de conciliación.');
        }
        return ['ignorado' => true];
    }

    /** Sincroniza devoluciones vinculadas sin emitir una nueva solicitud de dinero. */
    private function procesarReembolso(PagoWebhook $w): array
    {
        $id = $this->id(data_get($w->payload, 'resource.id'));
        $candidatos = PagoReembolso::query()
            ->where('proveedor', 'paypal')
            ->where('entorno', $this->auth->getMode())
            ->where('merchant_id', config('paypal.merchant_id'))
            ->where(function ($query) use ($id) {
                $query->where('paypal_refund_id', $id)
                    ->orWhereHas('operacion', function ($op) use ($id) {
                        $op->where('proveedor', 'paypal')
                            ->where('entorno', $this->auth->getMode())
                            ->where('merchant_id', config('paypal.merchant_id'))
                            ->where('operacion', 'reembolsar_pago')
                            ->where('estado', 'exitosa')
                            ->where('recurso_externo_id', $id);
                    });
            })->limit(2)->get();
        if ($candidatos->count() !== 1) {
            throw new RuntimeException('Reembolso externo sin vinculación inequívoca; requiere conciliación.');
        }
        $r = $candidatos->first();
        $p = Pago::query()->findOrFail($r->pago_id);
        $esCaptura = $w->tipo_evento === 'PAYMENT.CAPTURE.REFUNDED';
        if (
            !$p->perteneceAlComercioActual() || !$p->tieneVinculacionComercialValida()
            || ($esCaptura ? !$p->isPagoUnico() : !$p->isSuscripcion())
        ) {
            throw new RuntimeException('Pago original incompatible con el evento.');
        }
        if ($esCaptura) {
            $orden = $this->buscarOrden($this->id($p->paypal_order_id));
            if ((int) $orden->id !== (int) $p->orden_id) {
                throw new RuntimeException('Orden original incompatible.');
            }
            $padre = data_get($w->payload, 'resource.supplementary_data.related_ids.capture_id');
        } else {
            $s = $this->buscarSuscripcion($this->id($p->paypal_subscription_id));
            if ((int) $s->id !== (int) $p->suscripcion_id) {
                throw new RuntimeException('Suscripción original incompatible.');
            }
            $padre = data_get($w->payload, 'resource.sale_id');
        }
        if ($padre !== null && $this->id($padre) !== $p->getIdentificadorTransaccion()) {
            throw new RuntimeException('Transacción original incompatible.');
        }
        $r = $this->reembolsos->sincronizarReembolso($r, $id);
        if (!$r->tieneConfirmacion() || !$r->isProcesado()) {
            throw new RuntimeException('Reembolso todavía no confirmado o procesado.');
        }
        return ['orden_id' => $p->orden_id, 'suscripcion_id' => $p->suscripcion_id, 'pago_id' => $p->id];
    }

    private function buscarOrden(string $id): Orden
    {
        $operaciones = PagoOperacion::query()->where('proveedor', 'paypal')
            ->where('entorno', $this->auth->getMode())->where('merchant_id', config('paypal.merchant_id'))
            ->where('operacion', 'crear_orden')->where('estado', 'exitosa')
            ->where('recurso_externo_id', $id)->limit(2)->get();
        if ($operaciones->count() !== 1) throw new RuntimeException('Orden no localizada de forma inequívoca.');
        $op = $operaciones->first();
        $orden = Orden::query()->findOrFail($op->orden_id);
        $clave = hash('sha256', json_encode([
            $this->auth->getMode(),
            config('paypal.merchant_id'),
            $this->auth->getIdentificadorAplicacion(),
            'crear_orden',
            'crear_orden:' . $orden->uuid
        ], JSON_THROW_ON_ERROR));
        if (!$orden->isPagoUnico() || !hash_equals($clave, $op->clave_operacion)) throw new RuntimeException('Orden de otra aplicación.');
        return $orden;
    }

    private function buscarSuscripcion(string $id): Suscripcion
    {
        $s = Suscripcion::query()->where('proveedor', 'paypal')->where('entorno', $this->auth->getMode())
            ->where('merchant_id', config('paypal.merchant_id'))->where('paypal_subscription_id', $id)->firstOrFail();
        if (!$s->perteneceALaAplicacionActual()) throw new RuntimeException('Suscripción de otra aplicación.');
        return $s;
    }

    private function id(mixed $id): string
    {
        if (!is_string($id) || !preg_match('/^[A-Za-z0-9_-]{1,100}$/D', $id)) throw new RuntimeException('Identificador externo inválido.');
        return $id;
    }

    private function finalizar(PagoWebhook $evento, array $resultado): PagoWebhook
    {
        return DB::transaction(function () use ($evento, $resultado) {
            $w = PagoWebhook::query()->lockForUpdate()->findOrFail($evento->id);
            if (!$w->isProcesando()) throw new RuntimeException('Estado de procesamiento incompatible.');
            foreach (['orden_id', 'suscripcion_id', 'pago_id'] as $campo) {
                if (isset($resultado[$campo])) $w->{$campo} = $resultado[$campo];
            }
            $w->estado = ($resultado['ignorado'] ?? false) ? PagoWebhook::ESTADO_IGNORADO : PagoWebhook::ESTADO_PROCESADO;
            $w->procesado_at = now();
            $w->codigo_error = null;
            $w->mensaje_error = null;
            $w->save();
            return $w;
        }, 3);
    }

    public function getConfiguracion(): array
    {
        return [
            'habilitado' => $this->http->isHabilitado(),
            'entorno' => $this->auth->getMode(),
            'procesamiento_webhooks' => true,
            'reintentos_automaticos' => false,
            'activacion_automatica' => false
        ];
    }
}
