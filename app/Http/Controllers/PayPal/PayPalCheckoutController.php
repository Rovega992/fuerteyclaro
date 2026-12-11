<?php

namespace App\Http\Controllers\PayPal;

use App\Http\Controllers\Controller;
use App\Models\Orden;
use App\Services\PayPal\PayPalCheckoutService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Throwable;

class PayPalCheckoutController extends Controller
{
    public function __construct(
        private readonly PayPalCheckoutService $checkout
    ) {}

    /** POST: iniciar la contratación externa. */
    /** POST: iniciar la contratación externa. */
    public function iniciar(Request $request, Orden $orden): RedirectResponse
    {
        $this->verificarAccesoOrden($request, $orden);
        $this->verificarHabilitacion();

        try {
            $resultado = $this->checkout->iniciar($orden);

            if ($resultado['requiere_aprobacion'] && $resultado['url_aprobacion']) {
                return redirect()->away(
                    $resultado['url_aprobacion'],
                    303
                );
            }

            return $this->volver($orden, $resultado);
        } catch (Throwable $e) {
            return $this->error($orden, 'iniciar', $e);
        }
    }

    /** GET: consultar el estado, sin iniciar ni capturar pagos. */
    public function consultar(Request $request, Orden $orden): JsonResponse
    {
        $this->verificarAccesoOrden($request, $orden);
        $this->verificarHabilitacion();

        try {
            $resultado = $this->checkout->consultar($orden);
            return response()->json($resultado)->header('Cache-Control', 'no-store, private');
        } catch (Throwable $e) {
            $this->registrarError($orden, 'consultar', $e);
            return response()->json([
                'message' => __('contratacion.messages.paypal_unavailable'),
            ], 503)->header('Cache-Control', 'no-store, private');
        }
    }

    /** POST: confirmar una aprobación mediante verificación del servidor. */
    /** POST: confirmar una aprobación mediante verificación del servidor. */
    public function confirmar(Request $request, Orden $orden): RedirectResponse
    {
        $this->verificarAccesoOrden($request, $orden);
        $this->verificarHabilitacion();

        try {
            $resultado = $this->checkout->confirmar($orden);

            return $this->volver($orden, $resultado);
        } catch (Throwable $e) {
            return $this->error($orden, 'confirmar', $e);
        }
    }

    public function resultado(Request $request, Orden $orden): Response
    {
        $this->verificarAccesoOrden($request, $orden);

        $orden->refresh();

        $pagoNoRealizado = false;
        $puedeCapturarse = false;

        $confirmado = $orden->isPagada()
            && $orden->tienePagoConfirmado();

        if (
            !$confirmado
            && ($orden->puedePagarse() || $orden->isProcesando())
            && config('contratacion.pagos.habilitados', false)
            && config('paypal.habilitado', false)
        ) {
            try {
                $resultado = $this->checkout->consultar($orden);

                $pagoNoRealizado =
                    ($resultado['pago_no_realizado'] ?? false) === true;

                $puedeCapturarse =
                    ($resultado['puede_capturarse'] ?? false) === true;
            } catch (Throwable $e) {
                $this->registrarError($orden, 'resultado', $e);
            }
        }

        $orden->refresh();

        if ($orden->isPagada() && $orden->tienePagoConfirmado()) {
            $pagoNoRealizado = false;
            $puedeCapturarse = false;
        }

        return response()->view('public.contratacion.resultado', [
            'orden' => $orden,
            'pagoNoRealizado' => $pagoNoRealizado,
            'puedeCapturarse' => $puedeCapturarse,
        ])->header('Cache-Control', 'no-store, private');
    }

    /**
     * GET: consultar el estado local de la contratación.
     * No realiza solicitudes a PayPal ni operaciones financieras.
     */
    public function estado(Request $request, Orden $orden): JsonResponse
    {
        $this->verificarAccesoOrden($request, $orden);

        $orden->refresh();

        $estado = $orden->isVencida()
            ? 'vencida'
            : $orden->estado;

        $confirmado = $estado === Orden::ESTADO_PAGADA
            && $orden->tienePagoConfirmado();

        $estadoAcceso = $orden->getEstadoAccesoCuenta();

        $pendiente = in_array(
            $estado,
            [
                Orden::ESTADO_PENDIENTE,
                Orden::ESTADO_PROCESANDO,
            ],
            true
        );

        return response()->json([
            'estado' => $estado,
            'pago_confirmado' => $confirmado,
            'activacion_completada' => $estadoAcceso === 'activada',
            'estado_acceso' => $estadoAcceso,
            'pendiente' => $pendiente,
        ])->header('Cache-Control', 'no-store, private');
    }

    private function verificarAccesoOrden(
        Request $request,
        Orden $orden
    ): void {

        $usuario = $request->user();

        // Permitir el acceso al estudiante titular de la orden.
        if (
            $usuario !== null
            && $usuario->isEstudianteActivo()
            && $usuario->hasVerifiedEmail()
            && (int) $orden->user_id === (int) $usuario->id
        ) {
            return;
        }

        // Permitir que el comprador original consulte el resultado
        // desde la sesión en la que inició la contratación.
        $ordenes = $request->session()->get(
            'contratacion.ordenes',
            []
        );

        abort_unless(
            $usuario === null
                && is_array($ordenes)
                && in_array((string) $orden->uuid, $ordenes, true),
            404
        );
    }

    private function verificarHabilitacion(): void
    {
        abort_unless(
            config('contratacion.pagos.habilitados', false)
                && config('paypal.habilitado', false),
            503,
            __('contratacion.messages.paypal_unavailable')
        );
    }

    private function volver(
        Orden $orden,
        array $resultado = []
    ): RedirectResponse {

        $parametros = [
            'orden' => $orden->uuid,
        ];

        if (
            !($resultado['pago_confirmado'] ?? false)
            && ($resultado['pago_no_realizado'] ?? false)
        ) {
            $parametros['retorno'] = 'cancelado';
        }

        return redirect()->route(
            'contratacion.paypal.resultado',
            $parametros,
            303
        );
    }

    private function error(Orden $orden, string $accion, Throwable $e): RedirectResponse
    {
        $this->registrarError($orden, $accion, $e);
        return redirect()->route('contratacion.show', $orden, 303)
            ->with('warning', __('contratacion.messages.paypal_unavailable'));
    }

    private function registrarError(Orden $orden, string $accion, Throwable $e): void
    {
        // No registrar respuestas externas, credenciales ni datos del comprador.
        Log::warning('Incidencia en checkout PayPal.', [
            'orden_uuid' => $orden->uuid,
            'accion' => $accion,
            'excepcion' => get_class($e),
        ]);
    }
}
