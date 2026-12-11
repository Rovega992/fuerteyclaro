<?php

namespace App\Services\PayPal;

use App\Models\Producto;
use App\Models\ProductoPayPal;
use App\Models\PagoOperacion;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PayPalProductoService
{
    public function __construct(
        private readonly PayPalAuthService $auth,
        private readonly PayPalHttpService $http,
        private readonly PayPalOperacionService $operaciones
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | PREPARAR CONFIGURACIÓN COMERCIAL
    |--------------------------------------------------------------------------
    |
    | Creamos una versión local del producto antes de
    | realizar cualquier solicitud externa.
    |
    */

    public function prepararProducto(
        Producto $producto
    ): ProductoPayPal {

        $this->validarConfiguracion();

        return DB::transaction(function () use ($producto) {

            $producto = Producto::query()
                ->lockForUpdate()
                ->findOrFail($producto->id);

            $this->validarProductoLocal($producto);

            $ultimaVersion = $producto
                ->productosPayPalActuales()
                ->ultimasVersiones()
                ->first();

            /*
            | Si existe una versión en proceso de creación
            | o con errores, no generamos otra automáticamente.
            */

            if ($ultimaVersion !== null) {

                if (
                    $ultimaVersion->isEnCreacion()
                    || $ultimaVersion->tieneError()
                ) {

                    throw new RuntimeException(
                        'Existe una configuración pendiente de revisión.'
                    );

                }

                if (
                    !$ultimaVersion->isArchivado()
                    && !$ultimaVersion->isInactivo()
                    && $ultimaVersion->coincideConProductoLocal()
                ) {

                    return $ultimaVersion;

                }

                if (
                    $ultimaVersion->isPendiente()
                    || $ultimaVersion->isProductoCreado()
                ) {

                    throw new RuntimeException(
                        'Existe una versión comercial sin finalizar.'
                    );

                }

            }

            $registro = new ProductoPayPal();

            $registro->producto_id = $producto->id;

            $registro->proveedor =
                ProductoPayPal::PROVEEDOR_PAYPAL;

            $registro->entorno =
                $this->auth->getMode();

            $registro->merchant_id =
                config('paypal.merchant_id');

            $registro->aplicacion_id =
                $this->auth->getIdentificadorAplicacion();

            $registro->version =
                ($ultimaVersion?->version ?? 0) + 1;

            $registro->nombre = mb_substr(
                'Fuerte y Claro - ' . $producto->getNombre('es'),
                0,
                127
            );

            $descripcion = trim(
                (string) $producto->getDescripcion('es')
            );

            $registro->descripcion = filled($descripcion)
                ? mb_substr($descripcion, 0, 256)
                : null;

            $registro->precio = $producto->precio;

            $registro->moneda = $producto->moneda;

            $registro->cantidad_encuentros =
                $producto->cantidad_encuentros;

            $registro->plazo_reserva_dias =
                $producto->plazo_reserva_dias;

            $registro->intervalo_facturacion =
                $producto->intervalo_facturacion;

            $registro->intervalo_cantidad = 1;

            $registro->renovacion_automatica = true;

            $registro->estado =
                ProductoPayPal::ESTADO_PENDIENTE;

            $registro->vigente = false;

            $registro->save();

            return $registro;

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | CREAR PRODUCTO EN PAYPAL
    |--------------------------------------------------------------------------
    */

    public function crearProducto(
        ProductoPayPal $registro
    ): ProductoPayPal {

        $this->validarConfiguracion();

        $registro = ProductoPayPal::query()
            ->with('producto')
            ->findOrFail($registro->id);

        $this->validarAplicacion($registro);

        /*
        | Si el producto ya existe, no volvemos
        | a solicitar su creación.
        */

        if ($registro->tieneProductoPayPal()) {

            return $this->sincronizarProducto($registro);

        }

        $datos = $this->prepararSolicitud($registro);

        /*
        | Registramos la operación y reservamos el estado
        | local dentro de una transacción.
        */

        $operacion = DB::transaction(function () use (
            $registro,
            $datos
        ) {

            $producto = Producto::query()
                ->lockForUpdate()
                ->findOrFail($registro->producto_id);

            $actual = ProductoPayPal::query()
                ->lockForUpdate()
                ->findOrFail($registro->id);

            $actual->setRelation('producto', $producto);

            $this->validarAplicacion($actual);

            if (!$actual->puedeCrearseProducto()) {

                throw new RuntimeException(
                    'La configuración no está disponible '
                    . 'para crear el producto externo.'
                );

            }

            $operacion = $this->operaciones->registrar(

                operacion: 'crear_producto',

                metodo: 'POST',

                endpoint: $this->getEndpoint(),

                claveOperacion:
                    'crear_producto:' . $actual->uuid,

                datos: $datos,

                producto: $producto

            );

            if (
                !$operacion->isExitosa()
                && !$operacion->puedeIniciarse()
            ) {

                throw new RuntimeException(
                    'La operación requiere conciliación.'
                );

            }

            $actual->estado =
                ProductoPayPal::ESTADO_CREANDO_PRODUCTO;

            $actual->codigo_error = null;

            $actual->mensaje_error = null;

            $actual->save();

            return $operacion;

        }, 3);

        /*
        | Ejecutamos la comunicación externa fuera
        | de la transacción SQL.
        */

        try {

            if (!$operacion->isExitosa()) {

                $operacion = $this->operaciones->ejecutar(

                    operacion: $operacion,

                    datos: $datos,

                    usarIdempotencia: true

                );

            }

            if (!$operacion->isExitosa()) {

                throw new RuntimeException(
                    'No fue posible completar la creación del producto.'
                );

            }

            $identificador = $operacion->recurso_externo_id;

            $this->validarIdentificador($identificador);

            if (
                $identificador
                !== $this->getIdentificadorEsperado($registro)
            ) {

                throw new RuntimeException(
                    'El identificador externo no coincide '
                    . 'con el producto solicitado.'
                );

            }

            /*
            | Consultamos el recurso externo antes de
            | confirmar su creación en nuestra base.
            */

            $datosPayPal = $this->consultarProducto(
                $identificador
            );

            $this->validarProductoExterno(
                $registro,
                $datosPayPal
            );

            return $this->confirmarProductoCreado(
                $registro,
                $datosPayPal
            );

        } catch (\Throwable $exception) {

            $this->registrarError(
                $registro,
                'PRODUCT_CREATION_REVIEW',
                'La creación del producto requiere revisión.'
            );

            throw new RuntimeException(
                'No se pudo confirmar la creación del producto. '
                . 'Debe verificarse su estado antes de reintentar.'
            );

        }
    }

    /*
    |--------------------------------------------------------------------------
    | PREPARAR SOLICITUD
    |--------------------------------------------------------------------------
    */

    private function prepararSolicitud(
        ProductoPayPal $registro
    ): array {

        $datos = [

            'id' => $this->getIdentificadorEsperado(
                $registro
            ),

            'name' => mb_substr(
                $registro->nombre,
                0,
                127
            ),

            'type' => 'SERVICE',

        ];

        if (filled($registro->descripcion)) {

            $datos['description'] = mb_substr(
                $registro->descripcion,
                0,
                256
            );

        }

        return $datos;
    }

    /*
    |--------------------------------------------------------------------------
    | IDENTIFICADOR EXTERNO DETERMINÍSTICO
    |--------------------------------------------------------------------------
    |
    | Utilizamos el UUID de la configuración local
    | para identificar inequívocamente el producto.
    |
    */

    public function getIdentificadorEsperado(
        ProductoPayPal $registro
    ): string {

        if (
            !$registro->exists
            || blank($registro->uuid)
        ) {

            throw new RuntimeException(
                'La configuración debe estar registrada.'
            );

        }

        $identificador = 'FC-' . strtoupper(
            str_replace('-', '', $registro->uuid)
        );

        $this->validarIdentificador($identificador);

        return $identificador;
    }

    /*
    |--------------------------------------------------------------------------
    | CONSULTAR PRODUCTO EXTERNO
    |--------------------------------------------------------------------------
    */

    public function consultarProducto(
        string $paypalProductId
    ): array {

        $this->validarConfiguracion();

        $this->validarIdentificador(
            $paypalProductId
        );

        $response = $this->http->get(

            $this->getEndpoint()
                . '/'
                . $paypalProductId

        );

        if (!$response->successful()) {

            throw new RuntimeException(
                'No fue posible consultar el producto en PayPal.'
            );

        }

        $datos = $response->json();

        if (
            !is_array($datos)
            || data_get($datos, 'id') !== $paypalProductId
        ) {

            throw new RuntimeException(
                'PayPal devolvió un producto no válido.'
            );

        }

        return $datos;
    }

    /*
    |--------------------------------------------------------------------------
    | SINCRONIZAR PRODUCTO EXISTENTE
    |--------------------------------------------------------------------------
    */

    public function sincronizarProducto(
        ProductoPayPal $registro
    ): ProductoPayPal {

        $this->validarConfiguracion();

        $registro = ProductoPayPal::query()
            ->findOrFail($registro->id);

        $this->validarAplicacion($registro);

        if (!$registro->tieneProductoPayPal()) {

            throw new RuntimeException(
                'La configuración no tiene un producto externo.'
            );

        }

        $datos = $this->consultarProducto(
            $registro->paypal_product_id
        );

        $this->validarProductoExterno(
            $registro,
            $datos
        );

        return DB::transaction(function () use (
            $registro,
            $datos
        ) {

            $actual = ProductoPayPal::query()
                ->lockForUpdate()
                ->findOrFail($registro->id);

            $this->validarAplicacion($actual);

            $this->validarProductoExterno(
                $actual,
                $datos
            );

            if (
                $actual->paypal_product_id
                !== data_get($datos, 'id')
            ) {

                throw new RuntimeException(
                    'El producto externo fue modificado.'
                );

            }

            /*
            | VERIFIED representa una comprobación local.
            | No es un estado oficial de Catalog Products.
            */

            $actual->estado_producto_paypal = 'VERIFIED';

            $actual->sincronizado_at = now();

            $actual->save();

            return $actual;

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | RECUPERAR PRODUCTO TRAS UNA INTERRUPCIÓN
    |--------------------------------------------------------------------------
    |
    | Este método solo realiza una consulta.
    | No vuelve a crear el producto en PayPal.
    |
    */

    public function recuperarProducto(
        ProductoPayPal $registro
    ): ProductoPayPal {

        $this->validarConfiguracion();

        $registro = ProductoPayPal::query()
            ->findOrFail($registro->id);

        $this->validarAplicacion($registro);

        if (
            !$registro->isCreandoProducto()
            && !$registro->tieneError()
        ) {

            throw new RuntimeException(
                'La configuración no requiere recuperación.'
            );

        }

        if ($registro->tienePlanPayPal()) {

            throw new RuntimeException(
                'La configuración tiene un plan asociado '
                . 'y requiere una revisión específica.'
            );

        }

        $identificador = $this->getIdentificadorEsperado(
            $registro
        );

        $datos = $this->consultarProducto(
            $identificador
        );

        $this->validarProductoExterno(
            $registro,
            $datos
        );

        return $this->confirmarProductoCreado(
            $registro,
            $datos
        );
    }

    /*
    |--------------------------------------------------------------------------
    | CONFIRMAR CREACIÓN LOCAL
    |--------------------------------------------------------------------------
    */

    private function confirmarProductoCreado(
        ProductoPayPal $registro,
        array $datos
    ): ProductoPayPal {

        return DB::transaction(function () use (
            $registro,
            $datos
        ) {

            $actual = ProductoPayPal::query()
                ->lockForUpdate()
                ->findOrFail($registro->id);

            $this->validarAplicacion($actual);

            $this->validarProductoExterno(
                $actual,
                $datos
            );

            if (
                !$actual->isCreandoProducto()
                && !$actual->tieneError()
                && !$actual->isProductoCreado()
            ) {

                throw new RuntimeException(
                    'El estado actual no permite confirmar el producto.'
                );

            }

            if (
                $actual->tienePlanPayPal()
                || $actual->isVigente()
            ) {

                throw new RuntimeException(
                    'La configuración comercial ya fue modificada.'
                );

            }

            $identificador = data_get($datos, 'id');

            if (
                $actual->tieneProductoPayPal()
                && $actual->paypal_product_id !== $identificador
            ) {

                throw new RuntimeException(
                    'Existe otro identificador externo asociado.'
                );

            }

            $actual->paypal_product_id =
                $identificador;

            $actual->estado_producto_paypal =
                'VERIFIED';

            $actual->estado =
                ProductoPayPal::ESTADO_PRODUCTO_CREADO;

            $actual->producto_creado_at =
                $actual->producto_creado_at ?? now();

            $actual->sincronizado_at = now();

            $actual->codigo_error = null;

            $actual->mensaje_error = null;

            $actual->save();

            return $actual;

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | REGISTRAR ERROR
    |--------------------------------------------------------------------------
    */

    private function registrarError(
        ProductoPayPal $registro,
        string $codigo,
        string $mensaje
    ): void {

        DB::transaction(function () use (
            $registro,
            $codigo,
            $mensaje
        ) {

            $actual = ProductoPayPal::query()
                ->lockForUpdate()
                ->findOrFail($registro->id);

            if (!$actual->isCreandoProducto()) {

                return;

            }

            $actual->estado =
                ProductoPayPal::ESTADO_ERROR;

            $actual->codigo_error = mb_substr(
                $codigo,
                0,
                100
            );

            $actual->mensaje_error = $mensaje;

            $actual->save();

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDAR PRODUCTO LOCAL
    |--------------------------------------------------------------------------
    */

    private function validarProductoLocal(
        Producto $producto
    ): void {

        if (
            !$producto->isGrupal()
            || !$producto->isSuscripcion()
        ) {

            throw new RuntimeException(
                'Solo las membresías grupales requieren '
                . 'un producto de catálogo en PayPal.'
            );

        }

        if (
            $producto->intervalo_facturacion !== 'mensual'
            || $producto->moneda !== 'USD'
            || $producto->cantidad_encuentros <= 0
            || $producto->plazo_reserva_dias <= 0
            || blank($producto->getNombre('es'))
        ) {

            throw new RuntimeException(
                'Las condiciones comerciales no son válidas.'
            );

        }

        $precio = (string) $producto->precio;

        if (
            !preg_match(
                '/^[0-9]{1,10}\.[0-9]{2}$/D',
                $precio
            )
            || !preg_match('/[1-9]/', $precio)
        ) {

            throw new RuntimeException(
                'El precio del producto no es válido.'
            );

        }
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDAR PRODUCTO EXTERNO
    |--------------------------------------------------------------------------
    */

    private function validarProductoExterno(
        ProductoPayPal $registro,
        array $datos
    ): void {

        $esperado = $this->prepararSolicitud(
            $registro
        );

        if (
            data_get($datos, 'id') !== $esperado['id']
            || data_get($datos, 'name') !== $esperado['name']
            || data_get($datos, 'type') !== 'SERVICE'
        ) {

            throw new RuntimeException(
                'El producto externo no coincide '
                . 'con la configuración registrada.'
            );

        }

        if (
            isset($esperado['description'])
            && data_get($datos, 'description')
                !== $esperado['description']
        ) {

            throw new RuntimeException(
                'La descripción del producto externo no coincide.'
            );

        }
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDAR APLICACIÓN Y COMERCIO
    |--------------------------------------------------------------------------
    */

    private function validarAplicacion(
        ProductoPayPal $registro
    ): void {

        if (!$registro->perteneceALaAplicacionActual()) {

            throw new RuntimeException(
                'La configuración pertenece a otra aplicación, '
                . 'comercio o entorno de PayPal.'
            );

        }
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDAR IDENTIFICADOR
    |--------------------------------------------------------------------------
    */

    private function validarIdentificador(
        ?string $identificador
    ): void {

        if (
            $identificador === null
            || !preg_match(
                '/^[A-Za-z0-9_-]{6,50}$/D',
                $identificador
            )
        ) {

            throw new RuntimeException(
                'El identificador del producto PayPal no es válido.'
            );

        }
    }

    /*
    |--------------------------------------------------------------------------
    | ENDPOINT
    |--------------------------------------------------------------------------
    */

    private function getEndpoint(): string
    {
        $endpoint = config(
            'paypal.subscriptions.products_endpoint',
            '/v1/catalogs/products'
        );

        if ($endpoint !== '/v1/catalogs/products') {

            throw new RuntimeException(
                'El endpoint de productos PayPal no es válido.'
            );

        }

        return $endpoint;
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDAR CONFIGURACIÓN
    |--------------------------------------------------------------------------
    */

    private function validarConfiguracion(): void
    {
        if (!$this->http->isHabilitado()) {

            throw new RuntimeException(
                'Las operaciones con PayPal están deshabilitadas.'
            );

        }

        if (!$this->auth->tieneCredenciales()) {

            throw new RuntimeException(
                'Las credenciales de PayPal no están configuradas.'
            );

        }

        if (!$this->http->tieneComercioConfigurado()) {

            throw new RuntimeException(
                'El comercio de PayPal no está configurado.'
            );

        }

        if (config('paypal.business.currency') !== 'USD') {

            throw new RuntimeException(
                'La moneda comercial configurada no es válida.'
            );

        }
    }

    /*
    |--------------------------------------------------------------------------
    | DIAGNÓSTICO
    |--------------------------------------------------------------------------
    */

    public function getConfiguracion(): array
    {
        return [

            'habilitado' =>
                $this->http->isHabilitado(),

            'entorno' =>
                $this->auth->getMode(),

            'endpoint' =>
                $this->getEndpoint(),

            'tipo_producto' => 'SERVICE',

            'moneda' =>
                config('paypal.business.currency'),

            'credenciales_configuradas' =>
                $this->auth->tieneCredenciales(),

            'comercio_configurado' =>
                $this->http->tieneComercioConfigurado(),

            'versionado_comercial' => true,

            'identificador_deterministico' => true,

            'idempotencia' => true,

            'recuperacion_por_consulta' => true,

            'reintentos_automaticos' => false,

        ];
    }
}