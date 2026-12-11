<?php

namespace App\Http\Controllers\PayPal;

use App\Http\Controllers\Controller;
use App\Services\PayPal\PayPalWebhookService;
use App\Services\PayPal\PayPalWebhookProcessorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use JsonException;
use Throwable;

class PayPalWebhookController extends Controller
{
    public function __construct(
        private readonly PayPalWebhookService $webhooks,
        private readonly PayPalWebhookProcessorService $procesador
    ) {}

    public function recibir(Request $request): JsonResponse
    {
        if (!config('paypal.habilitado', false)) {
            return response()->json(['estado' => 'no_disponible'], 503);
        }

        $cuerpo = $request->getContent();

        if (strlen($cuerpo) > 1048576) {
            return response()->json(['estado' => 'contenido_demasiado_grande'], 413);
        }

        if (!$request->isJson()) {
            return response()->json(['estado' => 'formato_no_admitido'], 415);
        }

        try {
            $evento = $this->webhooks->recibir(
                $request->headers->all(),
                $cuerpo
            );
        } catch (InvalidArgumentException | JsonException $exception) {
            Log::warning('PayPal: notificacion rechazada.', [
                'tipo_error' => get_class($exception),
                'motivo' => $exception->getMessage(),
            ]);

            return response()->json(['estado' => 'notificacion_invalida'], 400);
        }

        try {
            if ($evento->isFinalizado()) {
                return response()->json(['estado' => 'recibido'], 200);
            }

            $resultado = $this->procesador->procesar($evento);

            if ($resultado->isFinalizado()) {
                return response()->json(['estado' => 'recibido'], 200);
            }
        } catch (Throwable $exception) {
            Log::warning('PayPal: evento pendiente de conciliación.', [
                'webhook_id_local' => $evento->id,
                'tipo_error' => get_class($exception),
            ]);
        }

        // No confirmar como gestionado un evento cuyo procesamiento no terminó.
        // La recuperación de eventos fallidos requiere un mecanismo específico.
        return response()->json(['estado' => 'procesamiento_pendiente'], 503);
    }
}
