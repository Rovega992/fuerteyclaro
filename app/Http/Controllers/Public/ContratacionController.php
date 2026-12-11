<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\StoreContratacionRequest;
use App\Models\Orden;
use App\Models\Producto;
use App\Services\Contratacion\ContratacionService;
use App\Services\PayPal\PayPalCheckoutService;
use Illuminate\Support\Facades\Log;
use Throwable;
use DateTimeZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ContratacionController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | CONSTRUCTOR
    |--------------------------------------------------------------------------
    */

    public function __construct(
        private readonly ContratacionService $contratacionService,
        private readonly PayPalCheckoutService $checkout
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | MOSTRAR FORMULARIO DE CONTRATACIÃ“N
    |--------------------------------------------------------------------------
    */

    public function create(
        Request $request,
        Producto $producto
    ): View {

        $this->verificarComprador($request);

        abort_unless(
            $producto->puedeContratarse(),
            404,
            __('contratacion.messages.product_unavailable')
        );

        /*
        |--------------------------------------------------------------------------
        | CONFIGURACIÃ“N DEL SISTEMA
        |--------------------------------------------------------------------------
        */

        $contratacionHabilitada = (bool) config(
            'contratacion.habilitado',
            false
        );

        $documentacionLegalDisponible =
            $this->documentacionLegalDisponible();

        $pagosHabilitados = (bool) config(
            'contratacion.pagos.habilitados',
            false
        ) && (bool) config('paypal.habilitado', false);

        /*
        |--------------------------------------------------------------------------
        | DATOS DEL COMPRADOR
        |--------------------------------------------------------------------------
        */

        $usuario = $request->user();

        $comprador = [

            'nombre_comprador' =>
                $usuario?->name ?? '',

            'email_comprador' =>
                $usuario?->email ?? '',

            'telefono_comprador' =>
                $usuario?->telefono ?? '',

            'pais_comprador' =>
                $usuario?->pais ?? '',

            'zona_horaria' =>
                $usuario?->zona_horaria ?? 'UTC',

        ];

        /*
        |--------------------------------------------------------------------------
        | ZONAS HORARIAS DISPONIBLES
        |--------------------------------------------------------------------------
        */

        $zonasHorarias = DateTimeZone::listIdentifiers();

        /*
        |--------------------------------------------------------------------------
        | REGISTRAR CONDICIONES MOSTRADAS
        |--------------------------------------------------------------------------
        |
        | Permite comprobar que las condiciones comerciales
        | y legales no hayan cambiado entre la visualizaciÃ³n
        | del formulario y su posterior envÃo.
        |
        */

        $request->session()->put(
            $this->claveProducto($producto),
            $this->obtenerCondiciones($producto)
        );

        /*
        |--------------------------------------------------------------------------
        | DISPONIBILIDAD DEL FORMULARIO
        |--------------------------------------------------------------------------
        */

        $puedeContratar = $contratacionHabilitada
            && $documentacionLegalDisponible;

        return view(
            'public.contratacion.create',
            compact(
                'producto',
                'usuario',
                'comprador',
                'zonasHorarias',
                'contratacionHabilitada',
                'documentacionLegalDisponible',
                'pagosHabilitados',
                'puedeContratar'
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | REGISTRAR CONTRATACIÃ“N
    |--------------------------------------------------------------------------
    */

    public function store(
        StoreContratacionRequest $request,
        Producto $producto
    ): RedirectResponse {

        $this->verificarComprador($request);

        /*
        |--------------------------------------------------------------------------
        | VERIFICAR HABILITACIÃ“N
        |--------------------------------------------------------------------------
        */

        abort_unless(
            config('contratacion.habilitado', false),
            403,
            __('contratacion.messages.checkout_pending')
        );

        /*
        |--------------------------------------------------------------------------
        | VERIFICAR DOCUMENTACIÃ“N LEGAL
        |--------------------------------------------------------------------------
        */

        if (!$this->documentacionLegalDisponible()) {

            throw ValidationException::withMessages([

                'terminos' =>
                    __('contratacion.messages.legal_unavailable'),

            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | VERIFICAR CONDICIONES COMERCIALES
        |--------------------------------------------------------------------------
        */

        $condicionesMostradas = $request->session()->get(
            $this->claveProducto($producto)
        );

        $condicionesActuales =
            $this->obtenerCondiciones($producto);

        if ($condicionesMostradas !== $condicionesActuales) {

            return redirect()

                ->route(
                    'contratacion.create',
                    $producto
                )

                ->withInput(
                    $request->only([
                        'nombre_comprador',
                        'email_comprador',
                        'telefono_comprador',
                        'pais_comprador',
                        'zona_horaria',
                    ])
                )

                ->with(
                    'warning',
                    __('contratacion.messages.product_changed')
                );
        }

        /*
        |--------------------------------------------------------------------------
        | CREAR ORDEN
        |--------------------------------------------------------------------------
        */

        $orden = $this->contratacionService->crearOrden(
            $producto,
            $request->validated(),
            $request->user()
        );

        /*
        |--------------------------------------------------------------------------
        | REGISTRAR ACCESO A LA ORDEN
        |--------------------------------------------------------------------------
        */

        $this->registrarAccesoOrden(
            $request,
            $orden
        );

        /*
        |--------------------------------------------------------------------------
        | ELIMINAR CONDICIONES DEL FORMULARIO
        |--------------------------------------------------------------------------
        */

        $request->session()->forget(
            $this->claveProducto($producto)
        );

        /*
        |--------------------------------------------------------------------------
        | INICIAR DIRECTAMENTE EL PAGO
        |--------------------------------------------------------------------------
        */

        $pagosHabilitados = (bool) config(
            'contratacion.pagos.habilitados',
            false
        ) && (bool) config('paypal.habilitado', false);

        if (!$pagosHabilitados) {
            return redirect()->route('contratacion.show', $orden, 303);
        }

        try {
            $resultado = $this->checkout->iniciar($orden);

            if (($resultado['requiere_aprobacion'] ?? false)
                && !empty($resultado['url_aprobacion'])) {
                return redirect()->away($resultado['url_aprobacion'], 303);
            }

            return redirect()->route('contratacion.paypal.resultado', $orden, 303);
        } catch (Throwable $e) {
            Log::warning('Incidencia al iniciar el pago de una contratación.', [
                'orden_uuid' => $orden->uuid,
                'excepcion' => get_class($e),
            ]);

            return redirect()->route('contratacion.show', $orden, 303)
                ->with('warning', __('contratacion.messages.paypal_unavailable'));
        }
    }

    /*
    |--------------------------------------------------------------------------
    | MOSTRAR RESUMEN DE LA ORDEN
    |--------------------------------------------------------------------------
    */

    public function show(
        Request $request,
        Orden $orden
    ): View {

        $this->verificarAccesoOrden(
            $request,
            $orden
        );

        $orden->load('items');

        /*
        |--------------------------------------------------------------------------
        | ESTADO DEL SISTEMA DE PAGOS
        |--------------------------------------------------------------------------
        */

        $pagosHabilitados = (bool) config(
            'contratacion.pagos.habilitados',
            false
        ) && (bool) config('paypal.habilitado', false);

        /*
        |--------------------------------------------------------------------------
        | DISPONIBILIDAD DE ACCIONES
        |--------------------------------------------------------------------------
        */

        $puedePagarse = $pagosHabilitados
            && $orden->puedePagarse();

        $puedeCancelarse = (bool) config(
            'contratacion.ordenes.cancelacion_pendiente_habilitada',
            true
        ) && $this->contratacionService->puedeCancelarOrden($orden);

        /*
        |--------------------------------------------------------------------------
        | ESTADO PARA MOSTRAR
        |--------------------------------------------------------------------------
        */

        $estadoVisible = $orden->isVencida()
            ? Orden::ESTADO_VENCIDA
            : $orden->estado;

        return view(
            'public.contratacion.show',
            compact(
                'orden',
                'pagosHabilitados',
                'puedePagarse',
                'puedeCancelarse',
                'estadoVisible'
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | CANCELAR ORDEN
    |--------------------------------------------------------------------------
    */

    public function cancelar(
        Request $request,
        Orden $orden
    ): RedirectResponse {

        $this->verificarAccesoOrden(
            $request,
            $orden
        );

        abort_unless(
            config(
                'contratacion.ordenes.cancelacion_pendiente_habilitada',
                true
            ),
            403,
            __('contratacion.messages.order_cannot_be_cancelled')
        );

        $orden = $this->contratacionService
            ->cancelarOrden($orden);

        return redirect()

            ->route(
                'contratacion.show',
                $orden
            )

            ->with(
                'success',
                __('contratacion.messages.order_cancelled')
            );
    }

    /*
    |--------------------------------------------------------------------------
    | VERIFICAR COMPRADOR
    |--------------------------------------------------------------------------
    */

    private function verificarComprador(
        Request $request
    ): void {

        $usuario = $request->user();

        /*
        |--------------------------------------------------------------------------
        | VISITANTES
        |--------------------------------------------------------------------------
        */

        if (!$usuario) {

            abort_unless(
                config(
                    'contratacion.compradores.visitantes_habilitados',
                    true
                ),
                403,
                __('contratacion.messages.unauthorized')
            );

            return;
        }

        /*
        |--------------------------------------------------------------------------
        | ESTUDIANTES REGISTRADOS
        |--------------------------------------------------------------------------
        */

        abort_unless(
            config(
                'contratacion.compradores.estudiantes_habilitados',
                true
            ),
            403,
            __('contratacion.messages.unauthorized')
        );

        abort_unless(
            $usuario->isEstudianteActivo()
                && $usuario->hasVerifiedEmail(),
            403,
            __('contratacion.messages.unauthorized')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | VERIFICAR DOCUMENTACIÃ“N LEGAL
    |--------------------------------------------------------------------------
    */

    private function documentacionLegalDisponible(): bool
    {
        return (bool) config(
            'contratacion.legal.publicados',
            false
        )

        && filled(
            config(
                'contratacion.legal.terminos_version'
            )
        )

        && filled(
            config(
                'contratacion.legal.privacidad_version'
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | CLAVE DE CONDICIONES COMERCIALES
    |--------------------------------------------------------------------------
    */

    private function claveProducto(
        Producto $producto
    ): string {

        return 'contratacion.productos.'
            . $producto->id;
    }

    /*
    |--------------------------------------------------------------------------
    | OBTENER CONDICIONES DEL PRODUCTO
    |--------------------------------------------------------------------------
    */

    private function obtenerCondiciones(
        Producto $producto
    ): array {

        return [

            'producto_id' =>
                $producto->id,

            'codigo' =>
                $producto->codigo,

            'slug' =>
                $producto->slug,

            'nombre_es' =>
                $producto->nombre_es,

            'nombre_en' =>
                $producto->nombre_en,

            'descripcion_es' =>
                $producto->descripcion_es,

            'descripcion_en' =>
                $producto->descripcion_en,

            'precio' =>
                (string) $producto->precio,

            'moneda' =>
                $producto->moneda,

            'modalidad' =>
                $producto->modalidad,

            'tipo_pago' =>
                $producto->tipo_pago,

            'cantidad_encuentros' =>
                $producto->cantidad_encuentros,

            'plazo_reserva_dias' =>
                $producto->plazo_reserva_dias,

            'intervalo_facturacion' =>
                $producto->intervalo_facturacion,

            'paypal_product_id' =>
                $producto->paypal_product_id,

            'paypal_plan_id' =>
                $producto->paypal_plan_id,

            'activo' =>
                $producto->activo,

            'visible_web' =>
                $producto->visible_web,

            'terminos_version' =>
                config(
                    'contratacion.legal.terminos_version'
                ),

            'privacidad_version' =>
                config(
                    'contratacion.legal.privacidad_version'
                ),

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | REGISTRAR ACCESO A UNA ORDEN
    |--------------------------------------------------------------------------
    |
    | Los visitantes podrÃ¡n consultar las Ã³rdenes creadas
    | durante su propia sesiÃ³n de navegaciÃ³n.
    |
    */

    private function registrarAccesoOrden(
        Request $request,
        Orden $orden
    ): void {

        $ordenes = $request->session()->get(
            'contratacion.ordenes',
            []
        );

        $ordenes[] = (string) $orden->uuid;

        $ordenes = array_values(
            array_unique($ordenes)
        );

        /*
        |--------------------------------------------------------------------------
        | LIMITAR REGISTROS EN SESIÃ“N
        |--------------------------------------------------------------------------
        */

        $ordenes = array_slice(
            $ordenes,
            -50
        );

        $request->session()->put(
            'contratacion.ordenes',
            $ordenes
        );
    }

    /*
    |--------------------------------------------------------------------------
    | VERIFICAR ACCESO A UNA ORDEN
    |--------------------------------------------------------------------------
    */

    private function verificarAccesoOrden(
        Request $request,
        Orden $orden
    ): void {

        $usuario = $request->user();

        /*
        |--------------------------------------------------------------------------
        | ORDEN VINCULADA A UN ESTUDIANTE
        |--------------------------------------------------------------------------
        */

        if ($orden->tieneUsuarioVinculado()) {

            abort_unless(

                $usuario !== null

                && $usuario->isEstudianteActivo()

                && $usuario->hasVerifiedEmail()

                && (int) $orden->user_id ===
                    (int) $usuario->id,

                404

            );

            return;
        }

        /*
        |--------------------------------------------------------------------------
        | ORDEN CREADA POR UN VISITANTE
        |--------------------------------------------------------------------------
        */

        $ordenesAutorizadas = $request->session()->get(
            'contratacion.ordenes',
            []
        );

        abort_unless(

            in_array(
                (string) $orden->uuid,
                $ordenesAutorizadas,
                true
            ),

            404

        );
    }
}
