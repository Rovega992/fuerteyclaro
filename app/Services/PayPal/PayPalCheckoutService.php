<?php

namespace App\Services\PayPal;

use App\Models\Orden;
use RuntimeException;

class PayPalCheckoutService
{
    public function __construct(
        private readonly PayPalAuthService $auth,
        private readonly PayPalHttpService $http,
        private readonly PayPalOrdenService $ordenes,
        private readonly PayPalSuscripcionService $suscripciones,
        private readonly PayPalPagoService $pagos
    ) {}

    /** El controlador debe comprobar previamente el acceso a la orden. */
    /** El controlador debe comprobar previamente el acceso a la orden. */
    public function iniciar(Orden $orden): array
    {
        $this->validarConfiguracion();
        $orden = $this->recargar($orden);

        if ($orden->isPagada()) {
            return $this->resultado($orden);
        }

        if (!$orden->puedePagarse() && !$orden->isProcesando()) {
            throw new RuntimeException(
                'La orden no admite un nuevo inicio de pago.'
            );
        }

        // Recuperar una operación existente sin crear otra.
        if ($orden->isPagoUnico()) {

            if ($orden->operaciones()
                ->where('operacion', 'crear_orden')
                ->exists()
            ) {

                return $this->consultar($orden);
            }
        } elseif ($orden->isSuscripcion()) {

            $suscripcion = $orden->suscripcion()->first();

            if ($suscripcion && $suscripcion->tieneSuscripcionPayPal()) {
                return $this->consultar($orden);
            }
        }

        // Solo las órdenes habilitadas pueden crear recursos nuevos.
        if (!$orden->puedePagarse()) {
            throw new RuntimeException(
                'La operación existente requiere revisión.'
            );
        }

        if ($orden->isPagoUnico()) {

            $remoto = $this->ordenes->crearOrden($orden);
        } elseif ($orden->isSuscripcion()) {

            $s = $this->suscripciones->prepararSuscripcion($orden);
            $remoto = $this->suscripciones->crearSuscripcion($s);
        } else {

            throw new RuntimeException(
                'Modalidad de pago no admitida.'
            );
        }

        return $this->resultado(
            $this->recargar($orden),
            $remoto
        );
    }

    /** Consulta sin iniciar cobros ni crear recursos externos. */
    public function consultar(Orden $orden): array
    {
        $this->validarConfiguracion();
        $orden = $this->recargar($orden);
        if ($orden->isPagada()) {
            return $this->resultado($orden);
        }
        if ($orden->isPagoUnico()) {
            $remoto = $this->ordenes->consultarOrden($orden);
        } elseif ($orden->isSuscripcion()) {
            $s = $orden->suscripcion()->firstOrFail();
            $remoto = $this->suscripciones->sincronizarSuscripcion($s);
        } else {
            throw new RuntimeException('Modalidad de pago no admitida.');
        }
        return $this->resultado($this->recargar($orden), $remoto);
    }

    /** Invocar mediante POST autorizado, nunca desde una visita GET. */
    public function confirmar(Orden $orden): array
    {
        $this->validarConfiguracion();
        $orden = $this->recargar($orden);
        if ($orden->isPagada()) {
            return $this->resultado($orden);
        }
        if (!$orden->puedePagarse() && !$orden->isProcesando()) {
            throw new RuntimeException('La orden requiere revisión antes de confirmar.');
        }
        if ($orden->isSuscripcion()) {
            // La activación externa no acredita un cobro. Esperar el webhook verificado.
            return $this->consultar($orden);
        }
        if (!$orden->isPagoUnico()) {
            throw new RuntimeException('Modalidad de pago no admitida.');
        }
        $remoto = $this->ordenes->consultarOrden($orden);
        if (($remoto['puede_capturarse'] ?? false) === true) {
            $remoto = $this->ordenes->capturarOrden($orden);
        }
        if (($remoto['pago_confirmado'] ?? false) === true) {
            $this->pagos->registrarPagoIndividual($orden);
        }
        return $this->resultado($this->recargar($orden), $remoto);
    }

    private function recargar(Orden $orden): Orden
    {
        return Orden::query()->findOrFail($orden->id);
    }

    private function resultado(Orden $orden, array $remoto = []): array
    {
        $confirmado = $orden->isPagada() && $orden->tienePagoConfirmado()
            && $orden->pagos()->where('proveedor', 'paypal')
            ->where('entorno', $this->auth->getMode())
            ->where('merchant_id', config('paypal.merchant_id'))
            ->where('tipo', $orden->isSuscripcion() ? 'suscripcion_inicial' : 'unico')
            ->where('estado', 'completado')->whereNotNull('confirmado_at')
            ->where('importe', $orden->total)->where('moneda', $orden->moneda)
            ->where('importe_reembolsado', 0)->exists();
        $disponible = $orden->puedePagarse() || $orden->isProcesando();
        $url = !$confirmado && $disponible ? ($remoto['url_aprobacion'] ?? null) : null;
        if ($url !== null) {
            $partes = is_string($url) ? parse_url($url) : false;
            $host = $this->auth->isSandbox() ? 'www.sandbox.paypal.com' : 'www.paypal.com';
            if (
                !is_array($partes) || ($partes['scheme'] ?? null) !== 'https'
                || ($partes['host'] ?? null) !== $host || isset($partes['user'])
                || isset($partes['pass']) || isset($partes['port'])
            ) {
                throw new RuntimeException('Enlace de aprobación no válido.');
            }
        }
        $estadoPayPal = $remoto['estado_paypal'] ?? null;

        // El comprador todavía no aprobó la operación.
        $pagoNoRealizado = !$confirmado && in_array(
            $estadoPayPal,
            [
                'CREATED',
                'PAYER_ACTION_REQUIRED',
                'APPROVAL_PENDING',
            ],
            true
        );

        // La operación externa fue aprobada o está pendiente
        // de acreditación, pero todavía no existe un pago local confirmado.
        $esperandoConfirmacion = !$confirmado && $disponible && in_array(
            $estadoPayPal,
            [
                'APPROVED',
                'ACTIVE',
                'COMPLETED',
                'PENDING',
            ],
            true
        );
        return [
            'orden_uuid' => $orden->uuid,
            'tipo_pago' => $orden->tipo_pago,
            'estado_orden' => $orden->estado,
            'estado_paypal' => $estadoPayPal,
            'url_aprobacion' => $url,

            'requiere_aprobacion' => $url !== null,

            'puede_capturarse' => $disponible
                && !$confirmado
                && $orden->isPagoUnico()
                && ($remoto['puede_capturarse'] ?? false) === true,

            'pago_confirmado' => $confirmado,

            'pago_no_realizado' => $pagoNoRealizado,

            'esperando_confirmacion' => $esperandoConfirmacion,
        ];
    }

    private function validarConfiguracion(): void
    {
        if (
            !$this->http->isHabilitado() || !$this->auth->tieneCredenciales()
            || !$this->http->tieneComercioConfigurado()
            || !config('contratacion.pagos.habilitados', false)
        ) {
            throw new RuntimeException('El checkout de PayPal no está disponible.');
        }
    }
}
