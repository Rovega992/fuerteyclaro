<?php

namespace App\Services\Contratacion;

use App\Models\Orden;
use App\Models\OrdenItem;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ContratacionService
{
    /*
    |--------------------------------------------------------------------------
    | CREAR ORDEN DE CONTRATACIÓN
    |--------------------------------------------------------------------------
    */

    public function crearOrden(
        Producto $producto,
        array $datos,
        ?User $usuario = null
    ): Orden {

        return DB::transaction(function () use (
            $producto,
            $datos,
            $usuario
        ) {

            /*
            |--------------------------------------------------------------------------
            | RECUPERAR Y BLOQUEAR EL PRODUCTO
            |--------------------------------------------------------------------------
            |
            | Se recuperan las condiciones comerciales vigentes
            | directamente desde la base de datos.
            |
            */

            $productoActual = Producto::query()
                ->whereKey($producto->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->validarProducto($productoActual);

            /*
            |--------------------------------------------------------------------------
            | VALIDAR USUARIO AUTENTICADO
            |--------------------------------------------------------------------------
            */

            $this->validarUsuario($usuario);

            /*
            |--------------------------------------------------------------------------
            | VALIDAR CONDICIONES LEGALES
            |--------------------------------------------------------------------------
            */

            $condiciones = $this->validarCondiciones($datos);

            /*
            |--------------------------------------------------------------------------
            | PREPARAR INFORMACIÓN DEL COMPRADOR
            |--------------------------------------------------------------------------
            */

            $comprador = $this->prepararComprador(
                $datos,
                $usuario
            );

            $this->validarCorreoComprador(
                $comprador['email_comprador'],
                $usuario
            );

            /*
            |--------------------------------------------------------------------------
            | CALCULAR IMPORTES
            |--------------------------------------------------------------------------
            |
            | Inicialmente se permite contratar un único
            | producto por operación.
            |
            | No se utilizan precios enviados por el navegador.
            |
            */

            $cantidad = 1;

            $precioUnitario = (string) $productoActual->precio;

            $subtotal = $precioUnitario;

            $descuento = '0.00';

            $total = $subtotal;

            $fechaActual = now();

            /*
            |--------------------------------------------------------------------------
            | CREAR CABECERA DE LA ORDEN
            |--------------------------------------------------------------------------
            */

            $orden = new Orden();

            $orden->user_id = $usuario?->id;

            $orden->nombre_comprador =
                $comprador['nombre_comprador'];

            $orden->email_comprador =
                $comprador['email_comprador'];

            $orden->telefono_comprador =
                $comprador['telefono_comprador'];

            $orden->pais_comprador =
                $comprador['pais_comprador'];

            $orden->idioma =
                $comprador['idioma'];

            $orden->zona_horaria =
                $comprador['zona_horaria'];

            $orden->subtotal = $subtotal;

            $orden->descuento = $descuento;

            $orden->total = $total;

            $orden->moneda = $productoActual->moneda;

            $orden->tipo_pago = $productoActual->tipo_pago;

            $orden->estado = Orden::ESTADO_PENDIENTE;

            $orden->origen = $usuario
                ? Orden::ORIGEN_ESTUDIANTE
                : Orden::ORIGEN_WEB;

            /*
            |--------------------------------------------------------------------------
            | REGISTRAR ACEPTACIÓN DE CONDICIONES
            |--------------------------------------------------------------------------
            */

            $orden->terminos_aceptados_at = $fechaActual;

            $orden->terminos_version =
                $condiciones['terminos_version'];

            $orden->privacidad_aceptada_at = $fechaActual;

            $orden->privacidad_version =
                $condiciones['privacidad_version'];

            /*
            |--------------------------------------------------------------------------
            | FECHAS DE CONTROL
            |--------------------------------------------------------------------------
            */

            $orden->vence_at = null;

            $orden->pagada_at = null;

            $orden->cancelada_at = null;

            $orden->procesada_at = null;

            $orden->save();

            /*
            |--------------------------------------------------------------------------
            | CREAR DETALLE DE LA ORDEN
            |--------------------------------------------------------------------------
            */

            $item = new OrdenItem();

            $item->orden_id = $orden->id;

            $item->producto_id = $productoActual->id;

            /*
            |--------------------------------------------------------------------------
            | COPIA DE LA INFORMACIÓN DEL PRODUCTO
            |--------------------------------------------------------------------------
            */

            $item->producto_codigo = $productoActual->codigo;

            $item->producto_slug = $productoActual->slug;

            $item->nombre_es = $productoActual->nombre_es;

            $item->nombre_en = $productoActual->nombre_en;

            $item->descripcion_es =
                $productoActual->descripcion_es;

            $item->descripcion_en =
                $productoActual->descripcion_en;

            /*
            |--------------------------------------------------------------------------
            | MODALIDAD Y FACTURACIÓN
            |--------------------------------------------------------------------------
            */

            $item->modalidad = $productoActual->modalidad;

            $item->tipo_pago = $productoActual->tipo_pago;

            $item->intervalo_facturacion =
                $productoActual->intervalo_facturacion;

            /*
            |--------------------------------------------------------------------------
            | CONDICIONES COMERCIALES
            |--------------------------------------------------------------------------
            */

            $item->cantidad = $cantidad;

            $item->cantidad_encuentros =
                $productoActual->cantidad_encuentros;

            $item->total_encuentros =
                $productoActual->cantidad_encuentros
                * $cantidad;

            $item->plazo_reserva_dias =
                $productoActual->plazo_reserva_dias;

            /*
            |--------------------------------------------------------------------------
            | IMPORTES
            |--------------------------------------------------------------------------
            */

            $item->precio_unitario = $precioUnitario;

            $item->subtotal = $subtotal;

            $item->descuento = $descuento;

            $item->total = $total;

            $item->moneda = $productoActual->moneda;

            /*
            |--------------------------------------------------------------------------
            | REFERENCIAS COMERCIALES DE PAYPAL
            |--------------------------------------------------------------------------
            */

            $item->paypal_product_id =
                $productoActual->paypal_product_id;

            $item->paypal_plan_id =
                $productoActual->paypal_plan_id;

            $item->save();

            /*
            |--------------------------------------------------------------------------
            | DEVOLVER ORDEN COMPLETA
            |--------------------------------------------------------------------------
            */

            return $orden->load([
                'items.producto',
                'user',
            ]);

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDAR PRODUCTO
    |--------------------------------------------------------------------------
    */

    private function validarProducto(
        Producto $producto
    ): void {

        if (!$producto->puedeContratarse()) {

            throw ValidationException::withMessages([

                'producto' =>
                    __('contratacion.validation.product_unavailable'),

            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDAR MODALIDAD
        |--------------------------------------------------------------------------
        */

        if (!$producto->isGrupal()
            && !$producto->isIndividual()) {

            throw ValidationException::withMessages([

                'producto' =>
                    __('contratacion.validation.invalid_product'),

            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDAR MEMBRESÍAS GRUPALES
        |--------------------------------------------------------------------------
        */

        if ($producto->isGrupal()
            && !$producto->isSuscripcion()) {

            throw ValidationException::withMessages([

                'producto' =>
                    __('contratacion.validation.invalid_product'),

            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDAR CLASES INDIVIDUALES
        |--------------------------------------------------------------------------
        */

        if ($producto->isIndividual()
            && !$producto->isPagoUnico()) {

            throw ValidationException::withMessages([

                'producto' =>
                    __('contratacion.validation.invalid_product'),

            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDAR FACTURACIÓN
        |--------------------------------------------------------------------------
        */

        if ($producto->isSuscripcion()
            && $producto->intervalo_facturacion !==
                Producto::INTERVALO_MENSUAL) {

            throw ValidationException::withMessages([

                'producto' =>
                    __('contratacion.validation.invalid_interval'),

            ]);
        }

        if ($producto->isPagoUnico()
            && $producto->intervalo_facturacion !== null) {

            throw ValidationException::withMessages([

                'producto' =>
                    __('contratacion.validation.invalid_interval'),

            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | VALIDAR MONEDA
        |--------------------------------------------------------------------------
        */

        if ($producto->moneda !== 'USD') {

            throw ValidationException::withMessages([

                'producto' =>
                    __('contratacion.validation.invalid_currency'),

            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDAR USUARIO
    |--------------------------------------------------------------------------
    */

    private function validarUsuario(
        ?User $usuario
    ): void {

        if (!$usuario) {

            return;

        }

        if (!$usuario->isEstudianteActivo()
            || !$usuario->hasVerifiedEmail()) {

            abort(
                403,
                __('contratacion.messages.unauthorized')
            );

        }
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDAR CORREO DEL COMPRADOR
    |--------------------------------------------------------------------------
    */

    private function validarCorreoComprador(
        string $email,
        ?User $usuario
    ): void {
        if ($usuario) {
            return;
        }

        if (User::query()->whereRaw('LOWER(TRIM(email)) = ?', [$email])->exists()) {
            throw ValidationException::withMessages([
                'email_comprador' => __('contratacion.validation.existing_email'),
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | PREPARAR DATOS DEL COMPRADOR
    |--------------------------------------------------------------------------
    |
    | El servicio recibe los datos previamente validados
    | por StoreContratacionRequest.
    |
    */

    private function prepararComprador(
        array $datos,
        ?User $usuario = null
    ): array {

        $nombre = $usuario
            ? $usuario->name
            : $datos['nombre_comprador'];

        $email = $usuario
            ? $usuario->email
            : $datos['email_comprador'];

        $telefono = $datos['telefono_comprador'] ?? null;

        $pais = $datos['pais_comprador'] ?? null;

        $idioma = $datos['idioma'] ?? app()->getLocale();

        $zonaHoraria = $datos['zona_horaria']
            ?? $usuario?->zona_horaria
            ?? 'UTC';

        if (!in_array($idioma, ['es', 'en'], true)) {

            $idioma = 'es';

        }

        return [

            'nombre_comprador' =>
                Str::squish($nombre),

            'email_comprador' =>
                Str::lower(trim($email)),

            'telefono_comprador' =>
                filled($telefono)
                    ? trim($telefono)
                    : null,

            'pais_comprador' =>
                filled($pais)
                    ? Str::upper(trim($pais))
                    : null,

            'idioma' => $idioma,

            'zona_horaria' => $zonaHoraria,

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDAR CONDICIONES LEGALES
    |--------------------------------------------------------------------------
    */

    private function validarCondiciones(
        array $datos
    ): array {

        validator($datos, [

            'terminos' => [
                'required',
                'accepted',
            ],

            'privacidad' => [
                'required',
                'accepted',
            ],

        ], [

            'terminos.required' =>
                __('contratacion.validation.terms_required'),

            'terminos.accepted' =>
                __('contratacion.validation.terms_required'),

            'privacidad.required' =>
                __('contratacion.validation.privacy_required'),

            'privacidad.accepted' =>
                __('contratacion.validation.privacy_required'),

        ])->validate();

        /*
        |--------------------------------------------------------------------------
        | VERSIONES VIGENTES
        |--------------------------------------------------------------------------
        |
        | Las versiones se obtienen desde la configuración
        | interna y nunca desde el formulario del comprador.
        |
        */

        $terminosVersion = config(
            'contratacion.legal.terminos_version'
        );

        $privacidadVersion = config(
            'contratacion.legal.privacidad_version'
        );

        $publicados = config(
            'contratacion.legal.publicados',
            false
        );

        if (!$publicados
            || blank($terminosVersion)
            || blank($privacidadVersion)) {

            throw ValidationException::withMessages([

                'terminos' =>
                    __('contratacion.messages.legal_unavailable'),

            ]);
        }

        return [

            'terminos_version' => $terminosVersion,

            'privacidad_version' => $privacidadVersion,

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | CANCELAR ORDEN PENDIENTE
    |--------------------------------------------------------------------------
    |
    | Este método deberá invocarse únicamente después
    | de comprobar la autorización sobre la orden.
    |
    | No cancela suscripciones ni realiza reembolsos.
    |
    */

    public function puedeCancelarOrden(Orden $orden): bool
    {
        return $orden->puedeCancelarse()
            && !$orden->operaciones()->exists()
            && !$orden->pagos()->exists()
            && !$orden->suscripcion()->exists();
    }

    public function cancelarOrden(
        Orden $orden
    ): Orden {

        return DB::transaction(function () use ($orden) {

            $ordenActual = Orden::query()
                ->whereKey($orden->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($ordenActual->isCancelada()) {

                return $ordenActual->load('items');

            }

            if (!$this->puedeCancelarOrden($ordenActual)) {

                throw ValidationException::withMessages([

                    'orden' =>
                        __('contratacion.messages.order_cannot_be_cancelled'),

                ]);
            }

            $ordenActual->estado =
                Orden::ESTADO_CANCELADA;

            $ordenActual->cancelada_at = now();

            $ordenActual->save();

            return $ordenActual->load('items');

        }, 3);
    }
}