<?php

namespace App\Services\PayPal;

use InvalidArgumentException;
use RuntimeException;

class PayPalWebhookVerificationService
{
    public function __construct(
        private readonly PayPalAuthService $auth,
        private readonly PayPalHttpService $http
    ) {}

    /**
     * Verifica una notificación mediante la API oficial de PayPal.
     * Los errores de comunicación no equivalen a una firma inválida.
     */
    public function verificar(array $headers, \stdClass $evento): bool
    {
        $webhookId = config('paypal.webhooks.id');

        if (
            !$this->http->isHabilitado()
            || !$this->auth->tieneCredenciales()
            || !$this->http->tieneComercioConfigurado()
            || !is_string($webhookId) || blank($webhookId)
        ) {
            throw new RuntimeException('La verificación de webhooks no está configurada.');
        }

        $datos = $this->prepararSolicitud($headers, $evento, $webhookId);

        $endpoint = config('paypal.webhooks.verification_endpoint');

        if ($endpoint !== '/v1/notifications/verify-webhook-signature') {
            throw new RuntimeException('El endpoint de verificación no es válido.');
        }

        $respuesta = $this->http->post($endpoint, $datos);

        if (!$respuesta->successful()) {
            throw new RuntimeException('PayPal no pudo verificar la notificación.');
        }

        return match ($respuesta->json('verification_status')) {
            'SUCCESS' => true,
            'FAILURE' => false,
            default => throw new RuntimeException('Respuesta de verificación desconocida.'),
        };
    }

    private function prepararSolicitud(array $headers, \stdClass $evento, string $webhookId): array
    {
        $normalizados = [];
        foreach ($headers as $nombre => $valor) {
            $clave = strtolower((string) $nombre);
            if (array_key_exists($clave, $normalizados)) {
                throw new InvalidArgumentException('Cabecera duplicada.');
            }
            $normalizados[$clave] = $valor;
        }

        $campos = [
            'auth_algo' => 'paypal-auth-algo',
            'cert_url' => 'paypal-cert-url',
            'transmission_id' => 'paypal-transmission-id',
            'transmission_sig' => 'paypal-transmission-sig',
            'transmission_time' => 'paypal-transmission-time',
        ];

        $datos = [];
        foreach ($campos as $campo => $cabecera) {
            $valor = $normalizados[$cabecera] ?? null;
            if (is_array($valor)) {
                $valor = count($valor) === 1 ? reset($valor) : null;
            }
            if (
                !is_string($valor) || blank($valor) || strlen($valor) > 4096
                || preg_match('/[\x00-\x1F\x7F]/', $valor)
            ) {
                throw new InvalidArgumentException('Cabecera de PayPal ausente o inválida: ' . $cabecera);
            }
            $datos[$campo] = $valor;
        }

        $url = parse_url($datos['cert_url']);
        $host = $this->auth->getMode() === 'sandbox'
            ? 'api.sandbox.paypal.com' : 'api.paypal.com';
        $hostAlternativo = $this->auth->getMode() === 'sandbox'
            ? 'api-m.sandbox.paypal.com' : 'api-m.paypal.com';

        if (
            !is_array($url) || ($url['scheme'] ?? '') !== 'https'
            || !in_array($url['host'] ?? '', [$host, $hostAlternativo], true)
            || isset($url['user']) || isset($url['pass']) || isset($url['port'])
            || isset($url['query']) || isset($url['fragment'])
            || !preg_match('#^/v1/notifications/certs/[A-Za-z0-9_-]+$#D', $url['path'] ?? '')
        ) {
            throw new InvalidArgumentException('URL de certificado no válida.');
        }

        foreach (['id' => 100, 'event_type' => 150] as $campo => $limite) {
            $valor = $evento->{$campo} ?? null;

            if (
                !is_string($valor) || blank($valor)
                || strlen($valor) > $limite
            ) {
                throw new InvalidArgumentException('Evento de PayPal inválido.');
            }
        }

        // Se transmite el evento completo, sin sanitizar ni eliminar campos.
        $datos['webhook_id'] = $webhookId;
        $datos['webhook_event'] = $evento;

        return $datos;
    }

    public function getConfiguracion(): array
    {
        return [
            'habilitado' => $this->http->isHabilitado(),
            'entorno' => $this->auth->getMode(),
            'credenciales_configuradas' => $this->auth->tieneCredenciales(),
            'comercio_configurado' => $this->http->tieneComercioConfigurado(),
            'webhook_configurado' => filled(config('paypal.webhooks.id')),
            'firma_obligatoria' => true,
        ];
    }
}
