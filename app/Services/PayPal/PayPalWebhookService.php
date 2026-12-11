<?php

namespace App\Services\PayPal;

use App\Models\PagoWebhook;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use RuntimeException;

class PayPalWebhookService
{
    public function __construct(
        private readonly PayPalAuthService $auth,
        private readonly PayPalWebhookVerificationService $verificacion
    ) {}

    /** Recibe el cuerpo original y las cabeceras de la solicitud HTTP. */
    public function recibir(array $headers, string $cuerpo): PagoWebhook
    {
        if (strlen($cuerpo) > 1048576) {
            throw new InvalidArgumentException('Evento demasiado grande.');
        }
        $eventoOriginal = json_decode($cuerpo, false, 128, JSON_THROW_ON_ERROR);
        $serializado = json_encode($eventoOriginal, JSON_THROW_ON_ERROR);

        $serializadoSinEscape = json_encode(
            $eventoOriginal,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );

        \Illuminate\Support\Facades\Log::info('PayPal: diagnostico JSON', [
            'longitud_original' => strlen($cuerpo),
            'longitud_serializado' => strlen($serializado),
            'longitud_sin_escape' => strlen($serializadoSinEscape),
            'coincide_serializado' => $cuerpo === $serializado,
            'coincide_sin_escape' => $cuerpo === $serializadoSinEscape,
        ]);

        if (!$eventoOriginal instanceof \stdClass) {
            throw new InvalidArgumentException('Evento JSON inválido.');
        }

        $evento = json_decode($cuerpo, true, 128, JSON_THROW_ON_ERROR);

        // Nunca reservar el identificador de un evento sin verificar su firma.
        $entorno = $this->auth->getMode();
        $merchant = config('paypal.merchant_id');
        $webhookId = config('paypal.webhooks.id');
        if (!$this->verificacion->verificar($headers, $eventoOriginal)) {
            throw new InvalidArgumentException('Firma de PayPal inválida.');
        }

        $hash = hash('sha256', json_encode(
            $this->normalizar($evento),
            JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION
        ));
        $metadatos = [];
        foreach ($headers as $nombre => $valor) {
            $nombre = strtolower((string) $nombre);
            if (in_array($nombre, ['paypal-transmission-id', 'paypal-transmission-time', 'paypal-auth-algo'], true)) {
                $metadatos[$nombre] = is_array($valor) ? reset($valor) : $valor;
            }
        }
        $guardar = function () use ($evento, $hash, $metadatos, $entorno, $merchant, $webhookId) {
            $registro = PagoWebhook::query()->where('proveedor', 'paypal')
                ->where('entorno', $entorno)->where('evento_id', $evento['id'])
                ->lockForUpdate()->first();
            if ($registro !== null) {
                if (
                    $registro->merchant_id !== $merchant || $registro->webhook_id !== $webhookId
                    || $registro->estado_verificacion !== PagoWebhook::VERIFICACION_VERIFICADO
                    || !is_string($registro->payload_hash) || !hash_equals($registro->payload_hash, $hash)
                ) {
                    throw new RuntimeException('Conflicto con un evento previamente registrado.');
                }
                $registro->recepciones++;
                $registro->ultima_recepcion_at = now();
                $registro->save();
                return $registro;
            }
            $registro = new PagoWebhook();
            $registro->proveedor = 'paypal';
            $registro->entorno = $entorno;
            $registro->merchant_id = $merchant;
            $registro->webhook_id = $webhookId;
            $registro->evento_id = $evento['id'];
            $registro->tipo_evento = $evento['event_type'];
            $registro->version_evento = $this->texto($evento['event_version'] ?? null, 30);
            $registro->tipo_recurso = $this->texto($evento['resource_type'] ?? null, 100);
            $registro->recurso_id = $this->texto(data_get($evento, 'resource.id'), 100);
            $registro->version_recurso = $this->texto($evento['resource_version'] ?? null, 30);
            $registro->resumen = $this->texto($evento['summary'] ?? null, 500);
            $registro->transmission_id = $this->texto($metadatos['paypal-transmission-id'] ?? null, 150);
            $registro->transmission_at = $this->fecha($metadatos['paypal-transmission-time'] ?? null);
            $registro->algoritmo_firma = $this->texto($metadatos['paypal-auth-algo'] ?? null, 100);
            $registro->evento_creado_at = $this->fecha($evento['create_time'] ?? null);
            $registro->payload = $evento;
            $registro->payload_hash = $hash;
            $registro->headers = $metadatos;
            $registro->estado_verificacion = PagoWebhook::VERIFICACION_VERIFICADO;
            $registro->verificado_at = now();
            $registro->estado = PagoWebhook::ESTADO_PENDIENTE;
            $registro->intentos = 0;
            $registro->recepciones = 1;
            $registro->recibido_at = now();
            $registro->ultima_recepcion_at = $registro->recibido_at;
            $registro->save();
            return $registro;
        };
        try {
            return DB::transaction($guardar, 3);
        } catch (UniqueConstraintViolationException $exception) {
            // Otra solicitud pudo insertar el mismo evento simultáneamente.
            return DB::transaction($guardar, 3);
        }
    }

    private function normalizar(array $datos): array
    {
        if (!array_is_list($datos)) {
            ksort($datos);
        }
        foreach ($datos as $clave => $valor) {
            if (is_array($valor)) {
                $datos[$clave] = $this->normalizar($valor);
            }
        }
        return $datos;
    }

    private function texto(mixed $valor, int $limite): ?string
    {
        return is_string($valor) ? mb_substr($valor, 0, $limite) : null;
    }

    private function fecha(mixed $valor): ?Carbon
    {
        if (!is_string($valor) || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d+)?(?:Z|[+-]\d{2}:\d{2})$/D', $valor)) {
            return null;
        }
        try {
            return Carbon::parse($valor)->utc();
        } catch (\Exception) {
            return null;
        }
    }

    public function getConfiguracion(): array
    {
        return array_merge($this->verificacion->getConfiguracion(), [
            'registro_webhooks' => true,
            'verificacion_antes_del_registro' => true,
            'control_duplicados' => true,
            'procesamiento_automatico' => false,
        ]);
    }
}
