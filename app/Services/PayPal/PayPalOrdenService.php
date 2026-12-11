<?php

namespace App\Services\PayPal;

use App\Models\Orden;
use App\Models\PagoOperacion;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PayPalOrdenService
{
    public function __construct(
        private readonly PayPalAuthService $auth,
        private readonly PayPalHttpService $http,
        private readonly PayPalOperacionService $operaciones
    ) {}

    /*
    |--------------------------------------------------------------------------
    | CREAR ORDEN EN PAYPAL
    |--------------------------------------------------------------------------
    */

    public function crearOrden(
        Orden $orden
    ): array {

        $this->validarConfiguracion();

        $orden = Orden::query()
            ->with('items')
            ->findOrFail($orden->id);

        $this->validarOrdenIndividual($orden);

        if (!$orden->puedePagarse()) {

            throw new RuntimeException(
                'La orden no está disponible para realizar el pago.'
            );
        }

        $datos = $this->prepararSolicitud($orden);

        $operacion = $this->operaciones->registrar(

            operacion: 'crear_orden',

            metodo: 'POST',

            endpoint: $this->getEndpoint(),

            claveOperacion: 'crear_orden:' . $orden->uuid,

            datos: $datos,

            orden: $orden

        );

        /*
        | Si la operación ya fue realizada correctamente,
        | recuperamos la orden externa existente.
        */

        if (!$operacion->isExitosa()) {

            if (!$operacion->puedeIniciarse()) {

                throw new RuntimeException(
                    'La creación de la orden requiere revisión.'
                );
            }

            $operacion = $this->operaciones->ejecutar(

                operacion: $operacion,

                datos: $datos,

                usarIdempotencia: true

            );
        }

        $this->validarOperacionExitosa($operacion);

        $paypalOrderId = $operacion->recurso_externo_id;

        $this->validarIdentificador($paypalOrderId);

        /*
        | Consultamos nuevamente la orden para recuperar
        | su estado actual y el enlace de aprobación.
        */

        return $this->consultarOrden($orden);
    }

    /*
    |--------------------------------------------------------------------------
    | PREPARAR SOLICITUD
    |--------------------------------------------------------------------------
    */

    private function prepararSolicitud(
        Orden $orden
    ): array {

        $item = $orden->items->first();

        $nombre = mb_substr(
            $item->getNombre($orden->idioma),
            0,
            127
        );

        return [

            'intent' => 'CAPTURE',

            'purchase_units' => [

                [

                    'reference_id' => $orden->uuid,

                    'custom_id' => $orden->uuid,

                    'invoice_id' => $orden->uuid,

                    'description' => $nombre,

                    'amount' => [

                        'currency_code' => $orden->moneda,

                        'value' => (string) $orden->total,

                    ],

                    'payee' => [

                        'merchant_id' =>
                        config('paypal.merchant_id'),

                    ],

                ],

            ],

            'payment_source' => [

                'paypal' => [

                    'experience_context' => [

                        'brand_name' => config(
                            'paypal.business.name',
                            'Fuerte y Claro'
                        ),

                        'shipping_preference' =>
                        'NO_SHIPPING',

                        'user_action' =>
                        'PAY_NOW',

                        'return_url' => route(
                            'contratacion.paypal.resultado',
                            $orden
                        ),

                        'cancel_url' => route(
                            'contratacion.paypal.resultado',
                            [
                                'orden' => $orden->uuid,
                                'retorno' => 'cancelado',
                            ]
                        ),

                    ],

                ],

            ],

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | CONSULTAR ORDEN EXTERNA
    |--------------------------------------------------------------------------
    */

    public function consultarOrden(
        Orden $orden
    ): array {

        $this->validarConfiguracion();

        $orden = Orden::query()
            ->with('items')
            ->findOrFail($orden->id);

        $this->validarOrdenIndividual($orden);

        $paypalOrderId = $this->getPaypalOrderId($orden);

        $response = $this->http->get(
            $this->getEndpoint() . '/' . $paypalOrderId
        );

        if (!$response->successful()) {

            throw new RuntimeException(
                'No fue posible consultar la orden en PayPal.'
            );
        }

        $datos = $response->json();

        if (!is_array($datos)) {

            throw new RuntimeException(
                'PayPal devolvió una respuesta no válida.'
            );
        }

        $this->validarOrdenExterna(
            $orden,
            $paypalOrderId,
            $datos
        );

        return $this->prepararResultado(
            $orden,
            $datos
        );
    }

    /*
    |--------------------------------------------------------------------------
    | CAPTURAR ORDEN
    |--------------------------------------------------------------------------
    */

    public function capturarOrden(
        Orden $orden
    ): array {

        $this->validarConfiguracion();

        $orden = Orden::query()
            ->with('items')
            ->findOrFail($orden->id);

        $this->validarOrdenIndividual($orden);

        /*
        | Consultamos el estado remoto antes de intentar
        | realizar una captura.
        */

        $consulta = $this->consultarOrden($orden);

        if ($consulta['estado_paypal'] === 'COMPLETED') {

            return $consulta;
        }

        if ($consulta['estado_paypal'] !== 'APPROVED') {

            throw new RuntimeException(
                'La orden todavía no fue aprobada en PayPal.'
            );
        }

        $paypalOrderId = $consulta['paypal_order_id'];

        /*
        | Reservamos el estado local para impedir una
        | cancelación ordinaria durante la captura.
        */

        $operacion = DB::transaction(function () use (
            $orden,
            $paypalOrderId
        ) {

            $registro = Orden::query()
                ->lockForUpdate()
                ->findOrFail($orden->id);

            if (
                !$registro->puedePagarse()
                && !$registro->isProcesando()
            ) {

                throw new RuntimeException(
                    'La orden no está disponible para la captura.'
                );
            }

            if (
                $this->getPaypalOrderId($registro)
                !== $paypalOrderId
            ) {

                throw new RuntimeException(
                    'La orden externa no coincide con la registrada.'
                );
            }

            $operacion = $this->operaciones->registrar(

                operacion: 'capturar_orden',

                metodo: 'POST',

                endpoint: $this->getEndpoint()
                    . '/'
                    . $paypalOrderId
                    . '/capture',

                claveOperacion: 'capturar_orden:' . $orden->uuid,

                datos: [],

                orden: $registro

            );

            if (
                !$operacion->isExitosa()
                && !$operacion->puedeIniciarse()
            ) {

                throw new RuntimeException(
                    'La captura requiere conciliación antes de continuar.'
                );
            }

            $registro->estado =
                Orden::ESTADO_PROCESANDO;

            $registro->save();

            return $operacion;
        }, 3);

        /*
        | La solicitud HTTP se ejecuta fuera de la
        | transacción de base de datos.
        */

        if (!$operacion->isExitosa()) {

            $operacion = $this->operaciones->ejecutar(

                operacion: $operacion,

                datos: [],

                usarIdempotencia: true

            );
        }

        $this->validarOperacionExitosa($operacion);

        /*
        | No consideramos el pago confirmado únicamente
        | por recibir una respuesta HTTP exitosa.
        */

        return $this->consultarOrden($orden);
    }

    /*
    |--------------------------------------------------------------------------
    | RECUPERAR IDENTIFICADOR EXTERNO
    |--------------------------------------------------------------------------
    */

    public function getPaypalOrderId(
        Orden $orden
    ): string {

        $operacion = PagoOperacion::query()

            ->where('orden_id', $orden->id)

            ->where('proveedor', 'paypal')

            ->where('entorno', $this->auth->getMode())

            ->where(
                'merchant_id',
                config('paypal.merchant_id')
            )

            ->where('operacion', 'crear_orden')

            ->where(
                'clave_operacion',
                $this->getClaveCreacion($orden)
            )

            ->where(
                'estado',
                PagoOperacion::ESTADO_EXITOSA
            )

            ->first();

        if ($operacion === null) {

            throw new RuntimeException(
                'La orden no tiene una creación válida en PayPal.'
            );
        }

        $identificador = $operacion->recurso_externo_id;

        $this->validarIdentificador($identificador);

        return $identificador;
    }

    /*
    |--------------------------------------------------------------------------
    | CLAVE LÓGICA DE CREACIÓN
    |--------------------------------------------------------------------------
    */

    private function getClaveCreacion(
        Orden $orden
    ): string {

        return hash(
            'sha256',
            json_encode([

                $this->auth->getMode(),

                config('paypal.merchant_id'),

                $this->auth->getIdentificadorAplicacion(),

                'crear_orden',

                'crear_orden:' . $orden->uuid,

            ], JSON_THROW_ON_ERROR)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDAR ORDEN LOCAL
    |--------------------------------------------------------------------------
    */

    private function validarOrdenIndividual(
        Orden $orden
    ): void {

        if (!$orden->isPagoUnico()) {

            throw new RuntimeException(
                'La orden no corresponde a un pago único.'
            );
        }

        if ($orden->moneda !== 'USD') {

            throw new RuntimeException(
                'La moneda de la orden no está permitida.'
            );
        }

        $orden->loadMissing('items');

        if ($orden->items->count() !== 1) {

            throw new RuntimeException(
                'La orden debe contener un único producto.'
            );
        }

        $item = $orden->items->first();

        if (
            !$item->isIndividual()
            || !$item->isPagoUnico()
            || $item->cantidad !== 1
            || $item->moneda !== $orden->moneda
        ) {

            throw new RuntimeException(
                'El producto no corresponde a un pago individual válido.'
            );
        }

        $totalOrden = $this->importeEnCentavos(
            (string) $orden->total
        );

        $totalItem = $this->importeEnCentavos(
            (string) $item->total
        );

        if (
            $totalOrden <= 0
            || $totalOrden !== $totalItem
        ) {

            throw new RuntimeException(
                'El importe de la orden no es válido.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDAR ORDEN EXTERNA
    |--------------------------------------------------------------------------
    */

    private function validarOrdenExterna(
        Orden $orden,
        string $paypalOrderId,
        array $datos
    ): void {

        if (
            data_get($datos, 'id') !== $paypalOrderId
            || data_get($datos, 'intent') !== 'CAPTURE'
        ) {

            throw new RuntimeException(
                'La orden externa no coincide con la solicitud.'
            );
        }

        $unidades = data_get(
            $datos,
            'purchase_units',
            []
        );

        if (
            !is_array($unidades)
            || count($unidades) !== 1
        ) {

            throw new RuntimeException(
                'La estructura de la orden externa no es válida.'
            );
        }

        $unidad = $unidades[0];

        if (
            data_get($unidad, 'reference_id') !== $orden->uuid
            || data_get($unidad, 'custom_id') !== $orden->uuid
            || data_get($unidad, 'invoice_id') !== $orden->uuid
        ) {

            throw new RuntimeException(
                'La referencia de contratación no coincide.'
            );
        }

        if (
            data_get($unidad, 'payee.merchant_id')
            !== config('paypal.merchant_id')
        ) {

            throw new RuntimeException(
                'El comercio receptor del pago no coincide.'
            );
        }

        if (
            data_get($unidad, 'amount.currency_code')
            !== $orden->moneda
        ) {

            throw new RuntimeException(
                'La moneda informada por PayPal no coincide.'
            );
        }

        $importePayPal = $this->importeEnCentavos(
            (string) data_get($unidad, 'amount.value')
        );

        $importeOrden = $this->importeEnCentavos(
            (string) $orden->total
        );

        if ($importePayPal !== $importeOrden) {

            throw new RuntimeException(
                'El importe informado por PayPal no coincide.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | PREPARAR RESULTADO
    |--------------------------------------------------------------------------
    */

    private function prepararResultado(
        Orden $orden,
        array $datos
    ): array {

        $estado = data_get($datos, 'status');

        $capturas = data_get(
            $datos,
            'purchase_units.0.payments.captures',
            []
        );

        if (!is_array($capturas)) {

            throw new RuntimeException(
                'La información de capturas no es válida.'
            );
        }

        $captura = null;

        $pagoConfirmado = false;

        /*
        | Nuestro modelo comercial admite una captura
        | completa por cada orden individual.
        */

        if (count($capturas) > 1) {

            throw new RuntimeException(
                'La orden contiene múltiples capturas y requiere revisión.'
            );
        }

        if (count($capturas) === 1) {

            $captura = $this->prepararCaptura(
                $orden,
                $capturas[0]
            );

            $pagoConfirmado =
                $estado === 'COMPLETED'
                && $captura['estado'] === 'COMPLETED'
                && $captura['captura_final'] === true;
        }

        return [

            'orden_uuid' => $orden->uuid,

            'entorno' => $this->auth->getMode(),

            'merchant_id' => config('paypal.merchant_id'),

            'paypal_order_id' => data_get($datos, 'id'),

            'estado_paypal' => $estado,

            'importe' => (string) $orden->total,

            'moneda' => $orden->moneda,

            'url_aprobacion' => $this->getUrlAprobacion(
                $datos
            ),

            'requiere_aprobacion' => in_array(

                $estado,

                ['CREATED', 'PAYER_ACTION_REQUIRED'],

                true

            ),

            'puede_capturarse' => $estado === 'APPROVED',

            'pago_confirmado' => $pagoConfirmado,

            'captura' => $captura,

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDAR Y PREPARAR CAPTURA
    |--------------------------------------------------------------------------
    */

    private function prepararCaptura(
        Orden $orden,
        array $captura
    ): array {

        $identificador = data_get($captura, 'id');

        $this->validarIdentificador($identificador);

        $moneda = data_get(
            $captura,
            'amount.currency_code'
        );

        $importe = (string) data_get(
            $captura,
            'amount.value'
        );

        if (
            $moneda !== $orden->moneda
            || $this->importeEnCentavos($importe)
            !== $this->importeEnCentavos(
                (string) $orden->total
            )
        ) {

            throw new RuntimeException(
                'El importe de la captura no coincide con la orden.'
            );
        }

        return [

            'paypal_capture_id' => $identificador,

            'estado' => data_get($captura, 'status'),

            'importe' => $importe,

            'moneda' => $moneda,

            'captura_final' => data_get(
                $captura,
                'final_capture'
            ) === true,

            'fecha_creacion' => data_get(
                $captura,
                'create_time'
            ),

            'fecha_actualizacion' => data_get(
                $captura,
                'update_time'
            ),

            'comision' => data_get(
                $captura,
                'seller_receivable_breakdown.paypal_fee.value'
            ),

            'moneda_comision' => data_get(
                $captura,
                'seller_receivable_breakdown.paypal_fee.currency_code'
            ),

            'importe_neto' => data_get(
                $captura,
                'seller_receivable_breakdown.net_amount.value'
            ),

            'moneda_importe_neto' => data_get(
                $captura,
                'seller_receivable_breakdown.net_amount.currency_code'
            ),

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | ENLACE DE APROBACIÓN
    |--------------------------------------------------------------------------
    */

    private function getUrlAprobacion(
        array $datos
    ): ?string {

        $links = data_get($datos, 'links', []);

        if (!is_array($links)) {

            return null;
        }

        foreach ($links as $link) {

            if (
                !in_array(
                    data_get($link, 'rel'),
                    ['approve', 'payer-action'],
                    true
                )
            ) {

                continue;
            }

            $url = data_get($link, 'href');

            if (!is_string($url)) {

                continue;
            }

            $partes = parse_url($url);

            $hostEsperado = $this->auth->isSandbox()

                ? 'www.sandbox.paypal.com'

                : 'www.paypal.com';

            if (
                is_array($partes)
                && ($partes['scheme'] ?? null) === 'https'
                && ($partes['host'] ?? null) === $hostEsperado
                && !isset($partes['user'])
                && !isset($partes['pass'])
                && !isset($partes['port'])
            ) {

                return $url;
            }
        }

        return null;
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDAR OPERACIÓN
    |--------------------------------------------------------------------------
    */

    private function validarOperacionExitosa(
        PagoOperacion $operacion
    ): void {

        if ($operacion->isExitosa()) {

            return;
        }

        if ($operacion->isIndeterminada()) {

            throw new RuntimeException(
                'No fue posible determinar el resultado de la operación. '
                    . 'Se requiere conciliación con PayPal.'
            );
        }

        throw new RuntimeException(
            'La operación no pudo completarse correctamente.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDAR IDENTIFICADOR EXTERNO
    |--------------------------------------------------------------------------
    */

    private function validarIdentificador(
        ?string $identificador
    ): void {

        if (
            $identificador === null
            || !preg_match(
                '/^[A-Za-z0-9_-]{1,100}$/D',
                $identificador
            )
        ) {

            throw new RuntimeException(
                'El identificador externo de PayPal no es válido.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | COMPARACIÓN EXACTA DE IMPORTES
    |--------------------------------------------------------------------------
    |
    | Convertimos los importes en USD a centavos para
    | evitar errores de precisión con números decimales.
    |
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
                'El formato del importe monetario no es válido.'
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
    | ENDPOINT
    |--------------------------------------------------------------------------
    */

    private function getEndpoint(): string
    {
        $endpoint = config(
            'paypal.orders.endpoint',
            '/v2/checkout/orders'
        );

        if ($endpoint !== '/v2/checkout/orders') {

            throw new RuntimeException(
                'El endpoint de órdenes de PayPal no es válido.'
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

            'intent' => 'CAPTURE',

            'moneda' =>
            config('paypal.business.currency'),

            'credenciales_configuradas' =>
            $this->auth->tieneCredenciales(),

            'comercio_configurado' =>
            $this->http->tieneComercioConfigurado(),

            'envio_fisico' => false,

            'idempotencia' => true,

            'reintentos_automaticos_captura' => false,

        ];
    }
}
