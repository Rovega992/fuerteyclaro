<?php

namespace App\Services\PayPal;

use App\Models\PagoOperacion;
use App\Models\PagoReembolso;
use App\Models\PagoWebhook;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PayPalConciliacionService
{
    public function __construct(
        private readonly PayPalReembolsoService $reembolsos,
        private readonly PayPalSuscripcionService $suscripciones,
        private readonly PayPalPagoService $pagos,
        private readonly PayPalWebhookProcessorService $webhooks
    ) {}

    /** Inventario paginado, sin solicitudes externas ni modificaciones. */
    public function pendientes(int $limite = 100, int $desdeId = 0): array
    {
        $this->validarConfiguracion();
        $limite = max(1, min(500, $limite));
        $operaciones = PagoOperacion::query()->delComercioActual()
            ->whereIn('estado', ['indeterminada', 'procesando'])
            ->where('id', '>', $desdeId)->orderBy('id')->limit($limite)->get();
        $reembolsos = PagoReembolso::query()->delComercioActual()
            ->pendientesDeConciliacion()->where('id', '>', $desdeId)
            ->orderBy('id')->limit($limite)->get();
        $eventos = PagoWebhook::query()->delWebhookActual()->verificados()
            ->whereIn('estado', ['pendiente', 'fallido', 'procesando'])
            ->where('id', '>', $desdeId)->orderBy('id')->limit($limite)->get();
        return [
            'operaciones' => $operaciones->map(fn ($o) => ['id' => $o->id, 'uuid' => $o->uuid, 'operacion' => $o->operacion, 'estado' => $o->estado])->all(),
            'reembolsos' => $reembolsos->map(fn ($r) => ['id' => $r->id, 'uuid' => $r->uuid, 'estado' => $r->estado])->all(),
            'webhooks' => $eventos->map(fn ($w) => ['id' => $w->id, 'uuid' => $w->uuid, 'estado' => $w->estado])->all(),
        ];
    }

    /** Solo consulta recursos existentes; nunca repite un POST financiero. */
    public function conciliarOperacion(PagoOperacion $operacion): array
    {
        $this->validarHabilitacion();
        $o = PagoOperacion::query()->findOrFail($operacion->id);
        if (!$o->perteneceAlComercioActual()) throw new RuntimeException('Operación de otro comercio.');
        if ($o->isProcesando()) return $this->manual('OPERACION_EN_CURSO');
        if ($o->isCapturaOrden() && $o->orden && ($o->isIndeterminada() || $o->isExitosa())) {
            $pago = $this->pagos->registrarPagoIndividual($o->orden);
            return ['resultado' => 'pago_verificado', 'pago_uuid' => $pago->uuid];
        }
        if (($o->isCreacionSuscripcion() || $o->isCancelacionSuscripcion()) && $o->suscripcion && ($o->isIndeterminada() || $o->isExitosa())) {
            if (!$o->suscripcion->tieneSuscripcionPayPal() && !$o->isExitosa()) return $this->manual('SUSCRIPCION_SIN_IDENTIFICADOR');
            $this->suscripciones->recuperarSuscripcion($o->suscripcion);
            return ['resultado' => 'suscripcion_sincronizada'];
        }
        if ($o->isReembolso()) {
            $r = PagoReembolso::query()->where('pago_operacion_id', $o->id)->sole();
            return $this->conciliarReembolso($r);
        }
        return $this->manual('OPERACION_SIN_RECUPERACION_AUTOMATICA');
    }

    public function conciliarReembolso(PagoReembolso $reembolso): array
    {
        $this->validarHabilitacion();
        $r = PagoReembolso::query()->findOrFail($reembolso->id);
        if (!$r->perteneceAlComercioActual()) throw new RuntimeException('Reembolso de otro comercio.');
        if ($r->tieneConfirmacion()) return ['resultado' => 'ya_confirmado', 'estado' => $r->estado];
        if ($r->isProcesando() || $r->operacion?->isProcesando()) return $this->manual('REEMBOLSO_EN_CURSO');
        if (!$r->tieneIdentificadorPayPal() && (!$r->operacion?->isExitosa() || blank($r->operacion->recurso_externo_id))) return $this->manual('REEMBOLSO_SIN_IDENTIFICADOR');
        $r = $this->reembolsos->sincronizarReembolso($r);
        return ['resultado' => 'reembolso_consultado', 'estado' => $r->estado];
    }

    /** Reintento explícito de un evento verificado que terminó con error. */
    public function conciliarWebhook(PagoWebhook $webhook): array
    {
        $this->validarHabilitacion();
        $w = DB::transaction(function () use ($webhook) {
            $w = PagoWebhook::query()->lockForUpdate()->findOrFail($webhook->id);
            if (!$w->isVerificado() || !$w->perteneceAlWebhookActual()) throw new RuntimeException('Evento no autorizado.');
            if ($w->isFallido()) {
                // Solo eventos con manejadores de consulta y registro idempotente.
                if (!in_array($w->tipo_evento, ['CHECKOUT.ORDER.APPROVED', 'PAYMENT.CAPTURE.COMPLETED', 'PAYMENT.SALE.COMPLETED'], true)) return $w;
                if ($w->intentos >= 5) return $w;
                $w->estado = PagoWebhook::ESTADO_PENDIENTE;
                $w->procesamiento_iniciado_at = null;
                $w->proximo_intento_at = null;
                $w->save();
            }
            return $w;
        }, 3);
        if ($w->isFinalizado()) return ['resultado' => 'ya_finalizado', 'estado' => $w->estado];
        if (!$w->isPendiente()) return $this->manual('EVENTO_NO_DISPONIBLE');
        $w = $this->webhooks->procesar($w);
        return ['resultado' => $w->isFinalizado() ? 'evento_finalizado' : 'evento_no_finalizado', 'estado' => $w->estado];
    }

    private function manual(string $codigo): array
    {
        return ['resultado' => 'revision_manual', 'codigo' => $codigo];
    }

    private function validarConfiguracion(): void
    {
        if (!in_array(config('paypal.mode'), ['sandbox', 'live'], true) || blank(config('paypal.merchant_id'))) throw new RuntimeException('Comercio PayPal no configurado.');
    }

    private function validarHabilitacion(): void
    {
        $this->validarConfiguracion();
        if (!config('paypal.habilitado')) throw new RuntimeException('PayPal está deshabilitado.');
    }
}
