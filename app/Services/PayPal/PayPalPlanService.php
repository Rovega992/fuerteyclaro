<?php

namespace App\Services\PayPal;

use App\Models\Producto;
use App\Models\ProductoPayPal;
use App\Models\PagoOperacion;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class PayPalPlanService
{
    public function __construct(
        private readonly PayPalAuthService $auth,
        private readonly PayPalHttpService $http,
        private readonly PayPalOperacionService $operaciones,
        private readonly PayPalProductoService $productos
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | CREAR PLAN DE SUSCRIPCIÓN
    |--------------------------------------------------------------------------
    */

    public function crearPlan(
        ProductoPayPal $registro
    ): ProductoPayPal {

        $this->validarConfiguracion();

        $registro = ProductoPayPal::query()
            ->with('producto')
            ->findOrFail($registro->id);

        $this->validarAplicacion($registro);

        /*
        | Si el plan ya existe, consultamos su estado
        | en lugar de solicitar una nueva creación.
        */

        if ($registro->tienePlanPayPal()) {

            return $this->sincronizarPlan($registro);

        }

        if (!$registro->puedeCrearsePlan()) {

            throw new RuntimeException(
                'La configuración no permite crear un plan.'
            );

        }

        /*
        | Verificamos previamente que el producto
        | exista en PayPal.
        */

        $registro = $this->productos
            ->sincronizarProducto($registro);

        $operacion = DB::transaction(function () use (
            $registro
        ) {

            $producto = Producto::query()
                ->lockForUpdate()
                ->findOrFail($registro->producto_id);

            $actual = ProductoPayPal::query()
                ->lockForUpdate()
                ->findOrFail($registro->id);

            $actual->setRelation(
                'producto',
                $producto
            );

            $this->validarAplicacion($actual);

            if (!$actual->puedeCrearsePlan()) {

                throw new RuntimeException(
                    'El plan no está disponible para su creación.'
                );

            }

            $datos = $this->prepararSolicitud($actual);

            $operacion = $this->operaciones->registrar(

                operacion: 'crear_plan',

                metodo: 'POST',

                endpoint: $this->getEndpoint(),

                claveOperacion:
                    'crear_plan:' . $actual->uuid,

                datos: $datos,

                producto: $producto

            );

            if (
                !$operacion->isExitosa()
                && !$operacion->puedeIniciarse()
            ) {

                throw new RuntimeException(
                    'La creación del plan requiere conciliación.'
                );

            }

            $actual->estado =
                ProductoPayPal::ESTADO_CREANDO_PLAN;

            $actual->codigo_error = null;

            $actual->mensaje_error = null;

            $actual->save();

            return [

                'operacion' => $operacion,

                'datos' => $datos,

            ];

        }, 3);

        /*
        | La solicitud externa se realiza fuera
        | de la transacción de base de datos.
        */

        try {

            $datos = $operacion['datos'];

            $registroOperacion = $operacion['operacion'];

            if (!$registroOperacion->isExitosa()) {

                $registroOperacion =
                    $this->operaciones->ejecutar(

                        operacion: $registroOperacion,

                        datos: $datos,

                        usarIdempotencia: true

                    );

            }

            if (!$registroOperacion->isExitosa()) {

                throw new RuntimeException(
                    'No fue posible confirmar la creación del plan.'
                );

            }

            $paypalPlanId =
                $registroOperacion->recurso_externo_id;

            $this->validarIdentificador($paypalPlanId);

            /*
            | Conservamos el identificador obtenido
            | antes de consultar el estado remoto.
            */

            $registro = $this->guardarIdentificador(

                $registro,

                $paypalPlanId

            );

            return $this->sincronizarPlan($registro);

        } catch (Throwable $exception) {

            $this->registrarError(

                $registro,

                'PLAN_CREATION_REVIEW',

                'La creación del plan requiere revisión.'

            );

            throw new RuntimeException(
                'No fue posible confirmar el plan de PayPal. '
                . 'Debe verificarse antes de reintentar.'
            );

        }
    }

    /*
    |--------------------------------------------------------------------------
    | PREPARAR SOLICITUD DE CREACIÓN
    |--------------------------------------------------------------------------
    */

    private function prepararSolicitud(
        ProductoPayPal $registro
    ): array {

        if (
            !$registro->tieneProductoPayPal()
            || !$registro->tieneCondicionesComercialesValidas()
        ) {

            throw new RuntimeException(
                'Las condiciones del plan no son válidas.'
            );

        }

        $nombre = mb_substr(

            $registro->nombre
                . ' - V'
                . $registro->version,

            0,

            127

        );

        return [

            'product_id' =>
                $registro->paypal_product_id,

            'name' => $nombre,

            'description' => mb_substr(

                'Membresía mensual de Fuerte y Claro. '
                . $registro->cantidad_encuentros
                . ' encuentros conversacionales grupales.',

                0,

                127

            ),

            'status' => 'ACTIVE',

            /*
            |--------------------------------------------------------------------------
            | CICLOS DE FACTURACIÓN
            |--------------------------------------------------------------------------
            */

            'billing_cycles' => [

                [

                    'frequency' => [

                        'interval_unit' =>
                            $registro->getIntervalUnitPayPal(),

                        'interval_count' =>
                            $registro->intervalo_cantidad,

                    ],

                    'tenure_type' => 'REGULAR',

                    'sequence' => 1,

                    /*
                    | Cero representa una cantidad
                    | ilimitada de ciclos regulares.
                    */

                    'total_cycles' => 0,

                    'pricing_scheme' => [

                        'fixed_price' => [

                            'value' =>
                                (string) $registro->precio,

                            'currency_code' =>
                                $registro->moneda,

                        ],

                    ],

                ],

            ],

            /*
            |--------------------------------------------------------------------------
            | PREFERENCIAS DE PAGO
            |--------------------------------------------------------------------------
            */

            'payment_preferences' => [

                'auto_bill_outstanding' => false,

                'setup_fee' => [

                    'value' => '0.00',

                    'currency_code' =>
                        $registro->moneda,

                ],

                'setup_fee_failure_action' => 'CANCEL',

                'payment_failure_threshold' => 2,

            ],

            'quantity_supported' => false,

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | GUARDAR IDENTIFICADOR EXTERNO
    |--------------------------------------------------------------------------
    */

    private function guardarIdentificador(
        ProductoPayPal $registro,
        string $paypalPlanId
    ): ProductoPayPal {

        return DB::transaction(function () use (
            $registro,
            $paypalPlanId
        ) {

            $actual = ProductoPayPal::query()
                ->lockForUpdate()
                ->findOrFail($registro->id);

            $this->validarAplicacion($actual);

            if (
                !$actual->isCreandoPlan()
                && !$actual->tieneError()
            ) {

                throw new RuntimeException(
                    'El estado no permite asociar el plan.'
                );

            }

            if (
                $actual->tienePlanPayPal()
                && $actual->paypal_plan_id !== $paypalPlanId
            ) {

                throw new RuntimeException(
                    'Existe otro plan asociado a la configuración.'
                );

            }

            $actual->paypal_plan_id = $paypalPlanId;

            $actual->plan_creado_at =
                $actual->plan_creado_at ?? now();

            $actual->save();

            return $actual;

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | CONSULTAR PLAN EXTERNO
    |--------------------------------------------------------------------------
    */

    public function consultarPlan(
        string $paypalPlanId
    ): array {

        $this->validarConfiguracion();

        $this->validarIdentificador($paypalPlanId);

        $response = $this->http->get(

            $this->getEndpoint()
                . '/'
                . $paypalPlanId

        );

        if (!$response->successful()) {

            throw new RuntimeException(
                'No fue posible consultar el plan en PayPal.'
            );

        }

        $datos = $response->json();

        if (
            !is_array($datos)
            || data_get($datos, 'id') !== $paypalPlanId
        ) {

            throw new RuntimeException(
                'PayPal devolvió un plan no válido.'
            );

        }

        return $datos;
    }

    /*
    |--------------------------------------------------------------------------
    | SINCRONIZAR PLAN
    |--------------------------------------------------------------------------
    */

    public function sincronizarPlan(
        ProductoPayPal $registro
    ): ProductoPayPal {

        $this->validarConfiguracion();

        $registro = ProductoPayPal::query()
            ->findOrFail($registro->id);

        $this->validarAplicacion($registro);

        if ($registro->isArchivado()) {

            throw new RuntimeException(
                'La configuración está archivada.'
            );

        }

        if (!$registro->tienePlanPayPal()) {

            throw new RuntimeException(
                'La configuración no tiene un plan externo.'
            );

        }

        $datos = $this->consultarPlan(
            $registro->paypal_plan_id
        );

        try {

            $this->validarPlanExterno(
                $registro,
                $datos
            );

        } catch (Throwable $exception) {

            $this->invalidarConfiguracion(

                $registro,

                'PLAN_VALIDATION_ERROR',

                'Las condiciones del plan externo no coinciden.'

            );

            throw $exception;

        }

        return DB::transaction(function () use (
            $registro,
            $datos
        ) {

            $producto = Producto::query()
                ->lockForUpdate()
                ->findOrFail($registro->producto_id);

            $actual = ProductoPayPal::query()
                ->lockForUpdate()
                ->findOrFail($registro->id);

            $actual->setRelation(
                'producto',
                $producto
            );

            $this->validarAplicacion($actual);

            if ($actual->isArchivado()) {

                throw new RuntimeException(
                    'La configuración fue archivada.'
                );

            }

            $this->validarPlanExterno(
                $actual,
                $datos
            );

            $estadoPayPal = data_get(
                $datos,
                'status'
            );

            $actual->estado_plan_paypal =
                $estadoPayPal;

            $actual->sincronizado_at = now();

            $actual->codigo_error = null;

            $actual->mensaje_error = null;

            if ($estadoPayPal === 'ACTIVE') {

                $actual->estado =
                    ProductoPayPal::ESTADO_ACTIVO;

                $actual->activado_at =
                    $actual->activado_at ?? now();

                /*
                | Un plan remoto activo no se convierte
                | automáticamente en la versión vigente.
                */

                if (!$actual->coincideConProductoLocal()) {

                    $actual->vigente = false;

                }

            } else {

                $actual->estado =
                    ProductoPayPal::ESTADO_INACTIVO;

                $actual->vigente = false;

                $actual->desactivado_at = now();

            }

            $actual->save();

            return $actual;

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | ESTABLECER VERSIÓN VIGENTE
    |--------------------------------------------------------------------------
    |
    | Solo una versión podrá utilizarse para nuevas
    | contrataciones dentro de cada configuración.
    |
    */

    public function establecerVigente(
        ProductoPayPal $registro
    ): ProductoPayPal {

        $this->validarConfiguracion();

        /*
        | Verificamos el estado remoto antes de
        | habilitar comercialmente la versión.
        */

        $registro = $this->sincronizarPlan($registro);

        return DB::transaction(function () use (
            $registro
        ) {

            /*
            | Bloqueamos primero el producto local.
            | Todas las modificaciones de vigencia
            | deben respetar este orden de bloqueo.
            */

            $producto = Producto::query()
                ->lockForUpdate()
                ->findOrFail($registro->producto_id);

            $actual = ProductoPayPal::query()
                ->lockForUpdate()
                ->findOrFail($registro->id);

            $actual->setRelation(
                'producto',
                $producto
            );

            $this->validarAplicacion($actual);

            if (
                !$actual->isActivo()
                || !$actual->tieneIdentificadoresCompletos()
                || !$actual->tienePlanPayPalActivo()
                || !$actual->tieneCondicionesComercialesValidas()
                || !$actual->coincideConProductoLocal()
            ) {

                throw new RuntimeException(
                    'El plan no cumple las condiciones '
                    . 'para convertirse en la versión vigente.'
                );

            }

            /*
            | Retiramos la vigencia de otras versiones.
            |
            | Esto no desactiva sus planes en PayPal
            | ni cancela suscripciones existentes.
            */

            $producto->productosPayPalActuales()

                ->where('id', '<>', $actual->id)

                ->where('vigente', true)

                ->update([

                    'vigente' => false,

                    'updated_at' => now(),

                ]);

            $actual->vigente = true;

            $actual->save();

            return $actual;

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | RETIRAR VIGENCIA COMERCIAL
    |--------------------------------------------------------------------------
    */

    public function retirarVigencia(
        ProductoPayPal $registro
    ): ProductoPayPal {

        $this->validarAplicacion($registro);

        return DB::transaction(function () use (
            $registro
        ) {

            Producto::query()
                ->lockForUpdate()
                ->findOrFail($registro->producto_id);

            $actual = ProductoPayPal::query()
                ->lockForUpdate()
                ->findOrFail($registro->id);

            $this->validarAplicacion($actual);

            $actual->vigente = false;

            $actual->save();

            return $actual;

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | RECUPERAR PLAN TRAS UNA INTERRUPCIÓN
    |--------------------------------------------------------------------------
    |
    | Solo recuperamos identificadores obtenidos de
    | operaciones previamente confirmadas.
    |
    | No repetimos automáticamente la creación.
    |
    */

    public function recuperarPlan(
        ProductoPayPal $registro
    ): ProductoPayPal {

        $this->validarConfiguracion();

        $registro = ProductoPayPal::query()
            ->findOrFail($registro->id);

        $this->validarAplicacion($registro);

        if ($registro->tienePlanPayPal()) {

            return $this->sincronizarPlan($registro);

        }

        if (
            !$registro->isCreandoPlan()
            && !$registro->tieneError()
        ) {

            throw new RuntimeException(
                'La configuración no requiere recuperación.'
            );

        }

        $clave = hash(

            'sha256',

            json_encode([

                $this->auth->getMode(),

                config('paypal.merchant_id'),

                $this->auth->getIdentificadorAplicacion(),

                'crear_plan',

                'crear_plan:' . $registro->uuid,

            ], JSON_THROW_ON_ERROR)

        );

        $operacion = PagoOperacion::query()

            ->where('producto_id', $registro->producto_id)

            ->where('proveedor', 'paypal')

            ->where('entorno', $registro->entorno)

            ->where('merchant_id', $registro->merchant_id)

            ->where('operacion', 'crear_plan')

            ->where('clave_operacion', $clave)

            ->where(
                'estado',
                PagoOperacion::ESTADO_EXITOSA
            )

            ->first();

        if (
            $operacion === null
            || blank($operacion->recurso_externo_id)
        ) {

            throw new RuntimeException(
                'No existe un identificador confirmado. '
                . 'Se requiere conciliación manual.'
            );

        }

        $paypalPlanId =
            $operacion->recurso_externo_id;

        $this->validarIdentificador($paypalPlanId);

        $datos = $this->consultarPlan(
            $paypalPlanId
        );

        $this->validarPlanExterno(

            $registro,

            $datos,

            $paypalPlanId

        );

        $registro = $this->guardarIdentificador(

            $registro,

            $paypalPlanId

        );

        return $this->sincronizarPlan($registro);
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDAR PLAN EXTERNO
    |--------------------------------------------------------------------------
    */

    private function validarPlanExterno(
        ProductoPayPal $registro,
        array $datos,
        ?string $paypalPlanId = null
    ): void {

        $identificador = $paypalPlanId
            ?? $registro->paypal_plan_id;

        $esperado = $this->prepararSolicitud(
            $registro
        );

        if (
            data_get($datos, 'id') !== $identificador

            || data_get($datos, 'product_id')
                !== $registro->paypal_product_id

            || data_get($datos, 'name')
                !== $esperado['name']
        ) {

            throw new RuntimeException(
                'El plan externo no coincide con la configuración.'
            );

        }

        if (
            !in_array(

                data_get($datos, 'status'),

                ['CREATED', 'ACTIVE', 'INACTIVE'],

                true

            )
        ) {

            throw new RuntimeException(
                'El estado del plan externo no es reconocido.'
            );

        }

        /*
        |--------------------------------------------------------------------------
        | VALIDAR CICLOS DE FACTURACIÓN
        |--------------------------------------------------------------------------
        */

        $ciclos = data_get(
            $datos,
            'billing_cycles',
            []
        );

        if (
            !is_array($ciclos)
            || count($ciclos) !== 1
        ) {

            throw new RuntimeException(
                'El plan contiene ciclos de facturación inesperados.'
            );

        }

        $ciclo = $ciclos[0];

        if (

            data_get($ciclo, 'tenure_type') !== 'REGULAR'

            || data_get($ciclo, 'sequence') !== 1

            || data_get($ciclo, 'total_cycles') !== 0

            || data_get($ciclo, 'frequency.interval_unit')
                !== $registro->getIntervalUnitPayPal()

            || data_get($ciclo, 'frequency.interval_count')
                !== $registro->intervalo_cantidad

        ) {

            throw new RuntimeException(
                'La frecuencia de facturación no coincide.'
            );

        }

        /*
        |--------------------------------------------------------------------------
        | VALIDAR PRECIO Y MONEDA
        |--------------------------------------------------------------------------
        */

        $precio = data_get(
            $ciclo,
            'pricing_scheme.fixed_price.value'
        );

        $moneda = data_get(
            $ciclo,
            'pricing_scheme.fixed_price.currency_code'
        );

        if (
            $moneda !== $registro->moneda

            || $this->importeEnCentavos((string) $precio)
                !== $this->importeEnCentavos(
                    (string) $registro->precio
                )
        ) {

            throw new RuntimeException(
                'El precio del plan externo no coincide.'
            );

        }

        /*
        |--------------------------------------------------------------------------
        | VALIDAR PREFERENCIAS DE PAGO
        |--------------------------------------------------------------------------
        */

        $cargoInicial = data_get(

            $datos,

            'payment_preferences.setup_fee.value'

        );

        if (

            $this->importeEnCentavos(
                (string) $cargoInicial
            ) !== 0

            || data_get(
                $datos,
                'payment_preferences.setup_fee.currency_code'
            ) !== $registro->moneda

            || data_get(
                $datos,
                'payment_preferences.auto_bill_outstanding'
            ) !== false

            || data_get(
                $datos,
                'payment_preferences.payment_failure_threshold'
            ) !== 2

            || data_get(
                $datos,
                'payment_preferences.setup_fee_failure_action'
            ) !== 'CANCEL'

        ) {

            throw new RuntimeException(
                'Las preferencias de pago no coinciden.'
            );

        }

        if (
            data_get($datos, 'quantity_supported', false)
            !== false
        ) {

            throw new RuntimeException(
                'El plan admite cantidades no autorizadas.'
            );

        }

        /*
        | No admitimos impuestos adicionales
        | configurados directamente en el plan.
        */

        $impuesto = data_get(
            $datos,
            'taxes.percentage'
        );

        if (
            $impuesto !== null
            && $this->importeEnCentavos(
                (string) $impuesto
            ) !== 0
        ) {

            throw new RuntimeException(
                'El plan contiene impuestos adicionales.'
            );

        }
    }

    /*
    |--------------------------------------------------------------------------
    | INVALIDAR CONFIGURACIÓN
    |--------------------------------------------------------------------------
    */

    private function invalidarConfiguracion(
        ProductoPayPal $registro,
        string $codigo,
        string $mensaje
    ): void {

        DB::transaction(function () use (
            $registro,
            $codigo,
            $mensaje
        ) {

            Producto::query()
                ->lockForUpdate()
                ->findOrFail($registro->producto_id);

            $actual = ProductoPayPal::query()
                ->lockForUpdate()
                ->findOrFail($registro->id);

            $this->validarAplicacion($actual);

            if ($actual->isArchivado()) {

                return;

            }

            $actual->vigente = false;

            $actual->estado =
                ProductoPayPal::ESTADO_ERROR;

            $actual->codigo_error = $codigo;

            $actual->mensaje_error = $mensaje;

            $actual->save();

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | REGISTRAR ERROR DE CREACIÓN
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

            $this->validarAplicacion($actual);

            if (!$actual->isCreandoPlan()) {

                return;

            }

            $actual->estado =
                ProductoPayPal::ESTADO_ERROR;

            $actual->vigente = false;

            $actual->codigo_error = $codigo;

            $actual->mensaje_error = $mensaje;

            $actual->save();

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | COMPARACIÓN EXACTA DE IMPORTES
    |--------------------------------------------------------------------------
    */

    private function importeEnCentavos(
        string $importe
    ): int {

        if (
            !preg_match(

                '/^[0-9]{1,10}(?:\.[0-9]{1,2})?$/D',

                $importe

            )
        ) {

            throw new RuntimeException(
                'El formato del importe no es válido.'
            );

        }

        $partes = explode('.', $importe, 2);

        $entero = (int) $partes[0];

        $decimal = str_pad(

            $partes[1] ?? '',

            2,

            '0',

            STR_PAD_RIGHT

        );

        return ($entero * 100) + (int) $decimal;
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
                '/^P-[A-Za-z0-9]{1,98}$/D',
                $identificador
            )
        ) {

            throw new RuntimeException(
                'El identificador del plan PayPal no es válido.'
            );

        }
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDAR APLICACIÓN
    |--------------------------------------------------------------------------
    */

    private function validarAplicacion(
        ProductoPayPal $registro
    ): void {

        if (!$registro->perteneceALaAplicacionActual()) {

            throw new RuntimeException(
                'El plan pertenece a otra aplicación, '
                . 'comercio o entorno de PayPal.'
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

            'paypal.subscriptions.plans_endpoint',

            '/v1/billing/plans'

        );

        if ($endpoint !== '/v1/billing/plans') {

            throw new RuntimeException(
                'El endpoint de planes PayPal no es válido.'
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

            'moneda' =>
                config('paypal.business.currency'),

            'credenciales_configuradas' =>
                $this->auth->tieneCredenciales(),

            'comercio_configurado' =>
                $this->http->tieneComercioConfigurado(),

            'intervalo_facturacion' => 'MONTH',

            'intervalo_cantidad' => 1,

            'ciclos_ilimitados' => true,

            'renovacion_automatica' => true,

            'periodo_prueba' => false,

            'cargo_inscripcion' => false,

            'umbral_fallos_pago' => 2,

            'cobro_automatico_saldo_pendiente' => false,

            'versionado_comercial' => true,

            'control_vigencia' => true,

            'idempotencia' => true,

            'reintentos_automaticos' => false,

        ];
    }
}