<?php

namespace App\Services\PayPal;

use App\Models\Orden;
use App\Models\Pago;
use App\Models\Producto;
use App\Models\Suscripcion;
use App\Models\PagoOperacion;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class PayPalOperacionService
{
    public function __construct(
        private readonly PayPalAuthService $auth,
        private readonly PayPalHttpService $http
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | REGISTRAR OPERACIÓN
    |--------------------------------------------------------------------------
    */

    public function registrar(
        string $operacion,
        string $metodo,
        string $endpoint,
        string $claveOperacion,
        array $datos = [],
        ?Orden $orden = null,
        ?Pago $pago = null,
        ?Producto $producto = null,
        ?Suscripcion $suscripcion = null
    ): PagoOperacion {

        $this->validarConfiguracion();

        $metodo = strtoupper(trim($metodo));

        $this->validarParametros(
            $operacion,
            $metodo,
            $endpoint,
            $claveOperacion
        );

        $this->validarVinculacionSuscripcion(
            $operacion, $metodo, $endpoint, $orden, $pago,
            $producto, $suscripcion
        );

        $this->validarRelaciones(
            $orden,
            $pago,
            $producto
        );

        $entorno = $this->auth->getMode();

        $merchantId = config('paypal.merchant_id');

        /*
        | Incorporamos la identidad de la aplicación
        | y del comercio a la clave lógica.
        */

        $claveInterna = hash(
            'sha256',
            json_encode([
                $entorno,
                $merchantId,
                $this->auth->getIdentificadorAplicacion(),
                $operacion,
                $claveOperacion,
            ], JSON_THROW_ON_ERROR)
        );

        /*
        | Conservamos una huella de la solicitud para
        | detectar cambios entre intentos.
        */

        $solicitud = [

            'hash' => $this->getHashSolicitud($datos),

            'aplicacion_id' => $this->auth->getIdentificadorAplicacion(),

            'datos' => $this->sanitizarDatos($datos),

        ];

        return DB::transaction(function () use (
            $operacion,
            $metodo,
            $endpoint,
            $claveInterna,
            $entorno,
            $merchantId,
            $solicitud,
            $orden,
            $pago,
            $producto,
            $suscripcion
        ) {

            $registro = PagoOperacion::query()
                ->where('proveedor', 'paypal')
                ->where('entorno', $entorno)
                ->where('clave_operacion', $claveInterna)
                ->lockForUpdate()
                ->first();

            if ($registro !== null) {

                $this->validarOperacionExistente(
                    $registro,
                    $metodo,
                    $endpoint,
                    $solicitud['hash'],
                    $orden,
                    $pago,
                    $producto,
                    $suscripcion
                );

                return $registro;

            }

            $registro = new PagoOperacion();

            $registro->orden_id = $orden?->id;

            $registro->pago_id = $pago?->id;

            $registro->suscripcion_id = $suscripcion?->id;

            $registro->producto_id = $producto?->id;

            $registro->proveedor =
                PagoOperacion::PROVEEDOR_PAYPAL;

            $registro->entorno = $entorno;

            $registro->merchant_id = $merchantId;

            $registro->operacion = $operacion;

            $registro->metodo_http = $metodo;

            $registro->endpoint = $endpoint;

            $registro->clave_operacion = $claveInterna;

            $registro->estado =
                PagoOperacion::ESTADO_PENDIENTE;

            $registro->intentos = 0;

            $registro->solicitud = $solicitud;

            $registro->save();

            return $registro;

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | EJECUTAR OPERACIÓN
    |--------------------------------------------------------------------------
    |
    | Esta implementación admite únicamente la primera
    | ejecución de una operación.
    |
    | Los reintentos serán gestionados posteriormente
    | mediante mecanismos específicos de conciliación.
    |
    */

    public function ejecutar(
        PagoOperacion $operacion,
        array $datos = [],
        bool $usarIdempotencia = false
    ): PagoOperacion {

        $this->validarConfiguracion();

        /*
        | Comprobamos el token antes de iniciar la
        | operación comercial.
        |
        | Si falla OAuth, todavía no habremos enviado
        | ninguna solicitud de modificación a PayPal.
        */

        $this->auth->getAccessToken();

        $registro = $this->iniciarOperacion(
            $operacion,
            $datos
        );

        /*
        | La comunicación externa se realiza fuera
        | de la transacción de base de datos.
        */

        try {

            $esConsulta = $registro->metodo_http === 'GET';

            $response = $this->http->request(

                metodo: $registro->metodo_http,

                endpoint: $registro->endpoint,

                datos: $esConsulta ? [] : $datos,

                query: $esConsulta ? $datos : [],

                claveIdempotencia: $usarIdempotencia
                    && !$esConsulta
                        ? $registro->clave_idempotencia
                        : null
            );

        } catch (ConnectionException $exception) {

            return $this->marcarIndeterminada(
                $registro,
                'CONNECTION_ERROR',
                'No se recibió una respuesta de PayPal.'
            );

        } catch (Throwable $exception) {

            /*
            | Ante un error inesperado no asumimos
            | que la operación externa haya fallado.
            */

            $this->marcarIndeterminada(
                $registro,
                'UNEXPECTED_ERROR',
                'No fue posible determinar el resultado de la operación.'
            );

            throw new RuntimeException(
                'La operación requiere revisión antes de continuar.'
            );

        }

        return $this->registrarRespuesta(
            $registro,
            $response
        );
    }

    /*
    |--------------------------------------------------------------------------
    | INICIAR OPERACIÓN
    |--------------------------------------------------------------------------
    */

    private function iniciarOperacion(
        PagoOperacion $operacion,
        array $datos
    ): PagoOperacion {

        return DB::transaction(function () use (
            $operacion,
            $datos
        ) {

            $registro = PagoOperacion::query()
                ->lockForUpdate()
                ->findOrFail($operacion->id);

            if (!$registro->puedeIniciarse()) {

                throw new RuntimeException(
                    'La operación no está disponible para su ejecución.'
                );

            }

            $aplicacion = data_get($registro->solicitud, 'aplicacion_id');

            if ($aplicacion !== null && (!is_string($aplicacion)
                || !hash_equals($aplicacion, $this->auth->getIdentificadorAplicacion()))) {
                throw new RuntimeException('La operación pertenece a otra aplicación PayPal.');
            }

            $this->validarVinculacionSuscripcion(
                $registro->operacion, $registro->metodo_http,
                $registro->endpoint, $registro->orden, $registro->pago,
                $registro->producto, $registro->suscripcion
            );

            if ($registro->suscripcion_id !== null && !$registro->tieneVinculacionSuscripcionValida()) {
                throw new RuntimeException('La vinculación de la suscripción no es válida.');
            }

            if ($registro->requiereSuscripcion()
                && !$registro->puedeIniciarseComoOperacionSuscripcion()) {
                throw new RuntimeException('La operación de suscripción no puede iniciarse.');
            }

            $hashGuardado = data_get(
                $registro->solicitud,
                'hash'
            );

            if (
                !is_string($hashGuardado)
                || !hash_equals(
                    $hashGuardado,
                    $this->getHashSolicitud($datos)
                )
            ) {

                throw new RuntimeException(
                    'Los datos no coinciden con la solicitud registrada.'
                );

            }

            $registro->estado =
                PagoOperacion::ESTADO_PROCESANDO;

            $registro->intentos++;

            $registro->iniciada_at = now();

            $registro->ultimo_intento_at = now();

            $registro->proximo_intento_at = null;

            $registro->save();

            return $registro;

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | REGISTRAR RESPUESTA DE PAYPAL
    |--------------------------------------------------------------------------
    */

    private function registrarRespuesta(
        PagoOperacion $operacion,
        Response $response
    ): PagoOperacion {

        $resumen = $this->http->getResumenRespuesta(
            $response
        );

        $contenido = $response->json();

        return DB::transaction(function () use (
            $operacion,
            $response,
            $resumen,
            $contenido
        ) {

            $registro = PagoOperacion::query()
                ->lockForUpdate()
                ->findOrFail($operacion->id);

            if (!$registro->isProcesando()) {

                throw new RuntimeException(
                    'La operación ya no se encuentra en procesamiento.'
                );

            }

            $registro->codigo_http =
                $response->status();

            $registro->paypal_debug_id =
                $resumen['paypal_debug_id'];

            $registro->respuesta = [

                'resumen' => $resumen,

                'datos' => is_array($contenido)
                    ? $this->sanitizarDatos($contenido)
                    : null,

            ];

            $registro->codigo_error =
                $resumen['codigo_error'];

            $registro->mensaje_error = null;

            $registro->proximo_intento_at = null;

            /*
            |--------------------------------------------------------------------------
            | RESPUESTA EXITOSA
            |--------------------------------------------------------------------------
            */

            if ($response->successful()) {

                $registro->estado =
                    PagoOperacion::ESTADO_EXITOSA;

                $registro->finalizada_at = now();

                $recursoId = $response->json('id');

                if (
                    is_string($recursoId)
                    && filled($recursoId)
                    && strlen($recursoId) <= 100
                ) {

                    $registro->recurso_externo_id =
                        $recursoId;

                }

            /*
            |--------------------------------------------------------------------------
            | RESULTADO INDETERMINADO
            |--------------------------------------------------------------------------
            */

            } elseif (
                $response->serverError()
                || in_array(
                    $response->status(),
                    [408, 409, 429],
                    true
                )
                || $response->status() < 400
            ) {

                $registro->estado =
                    PagoOperacion::ESTADO_INDETERMINADA;

                $registro->finalizada_at = null;

                $registro->mensaje_error =
                    'La operación requiere conciliación con PayPal.';

            /*
            |--------------------------------------------------------------------------
            | RESPUESTA DE ERROR
            |--------------------------------------------------------------------------
            */

            } else {

                $registro->estado =
                    PagoOperacion::ESTADO_FALLIDA;

                $registro->finalizada_at = null;

                $registro->mensaje_error =
                    'PayPal devolvió una respuesta de error.';

            }

            $registro->save();

            return $registro;

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | MARCAR OPERACIÓN INDETERMINADA
    |--------------------------------------------------------------------------
    */

    private function marcarIndeterminada(
        PagoOperacion $operacion,
        string $codigoError,
        string $mensajeError
    ): PagoOperacion {

        return DB::transaction(function () use (
            $operacion,
            $codigoError,
            $mensajeError
        ) {

            $registro = PagoOperacion::query()
                ->lockForUpdate()
                ->findOrFail($operacion->id);

            if (!$registro->isProcesando()) {

                throw new RuntimeException(
                    'No se puede modificar el estado de la operación.'
                );

            }

            $registro->estado =
                PagoOperacion::ESTADO_INDETERMINADA;

            $registro->codigo_error = $codigoError;

            $registro->mensaje_error = $mensajeError;

            $registro->finalizada_at = null;

            $registro->proximo_intento_at = null;

            $registro->save();

            return $registro;

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | CANCELAR OPERACIÓN NO EJECUTADA
    |--------------------------------------------------------------------------
    */

    public function cancelar(
        PagoOperacion $operacion
    ): PagoOperacion {

        return DB::transaction(function () use (
            $operacion
        ) {

            $registro = PagoOperacion::query()
                ->lockForUpdate()
                ->findOrFail($operacion->id);

            if (!$registro->perteneceAlComercioActual()) {

                throw new RuntimeException(
                    'La operación pertenece a otro comercio o entorno.'
                );

            }

            if ($registro->isCancelada()) {

                return $registro;

            }

            if (
                !$registro->isPendiente()
                || $registro->intentos !== 0
                || $registro->isFinalizada()
            ) {

                throw new RuntimeException(
                    'La operación no puede cancelarse localmente.'
                );

            }

            $registro->estado =
                PagoOperacion::ESTADO_CANCELADA;

            $registro->finalizada_at = now();

            $registro->proximo_intento_at = null;

            $registro->save();

            return $registro;

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDAR OPERACIÓN EXISTENTE
    |--------------------------------------------------------------------------
    */

    private function validarOperacionExistente(
        PagoOperacion $operacion,
        string $metodo,
        string $endpoint,
        string $hashSolicitud,
        ?Orden $orden,
        ?Pago $pago,
        ?Producto $producto,
        ?Suscripcion $suscripcion
    ): void {

        $hashGuardado = data_get(
            $operacion->solicitud,
            'hash'
        );

        if (
            !$operacion->perteneceAlComercioActual()
            || $operacion->metodo_http !== $metodo
            || $operacion->endpoint !== $endpoint
            || $operacion->orden_id !== $orden?->id
            || $operacion->pago_id !== $pago?->id
            || $operacion->producto_id !== $producto?->id
            || $operacion->suscripcion_id !== $suscripcion?->id
            || !is_string($hashGuardado)
            || !hash_equals(
                $hashGuardado,
                $hashSolicitud
            )
        ) {

            throw new RuntimeException(
                'Existe una operación con la misma clave '
                . 'pero con parámetros diferentes.'
            );

        }
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDAR RELACIONES
    |--------------------------------------------------------------------------
    */

    private function validarVinculacionSuscripcion(
        string $operacion,
        string $metodo,
        string $endpoint,
        ?Orden $orden,
        ?Pago $pago,
        ?Producto $producto,
        ?Suscripcion $suscripcion
    ): void {
        $esRecurrente = in_array($operacion, [
            PagoOperacion::OPERACION_CREAR_SUSCRIPCION,
            PagoOperacion::OPERACION_CONSULTAR_SUSCRIPCION,
            PagoOperacion::OPERACION_CANCELAR_SUSCRIPCION,
        ], true);

        if ($suscripcion === null) {
            if ($esRecurrente || $pago?->suscripcion_id !== null) {
                throw new InvalidArgumentException('La operación requiere una suscripción vinculada.');
            }
            return;
        }

        if (!$suscripcion->exists || $suscripcion->getKey() === null
            || !$suscripcion->perteneceALaAplicacionActual()
            || $orden === null || !$orden->exists
            || (int) $orden->id !== (int) $suscripcion->orden_id
            || ($producto !== null && (int) $producto->id !== (int) $suscripcion->producto_id)
            || ($pago !== null && ((int) $pago->suscripcion_id !== (int) $suscripcion->id
                || !$pago->tieneVinculacionComercialValida()))) {
            throw new InvalidArgumentException('La vinculación comercial de la suscripción no es válida.');
        }

        if (!$esRecurrente) {
            return;
        }

        $base = '/v1/billing/subscriptions';
        if ($operacion === PagoOperacion::OPERACION_CREAR_SUSCRIPCION) {
            $endpointEsperado = $base;
            $metodoEsperado = 'POST';
        } else {
            if (!$suscripcion->tieneSuscripcionPayPal()) {
                throw new InvalidArgumentException('Falta el identificador externo de la suscripción.');
            }
            $endpointEsperado = $base . '/' . $suscripcion->paypal_subscription_id;
            $metodoEsperado = 'GET';
            if ($operacion === PagoOperacion::OPERACION_CANCELAR_SUSCRIPCION) {
                $endpointEsperado .= '/cancel';
                $metodoEsperado = 'POST';
            }
        }

        if ($metodo !== $metodoEsperado || $endpoint !== $endpointEsperado) {
            throw new InvalidArgumentException('El método o endpoint no corresponde a la suscripción.');
        }
    }

    private function validarRelaciones(
        ?Orden $orden,
        ?Pago $pago,
        ?Producto $producto
    ): void {

        foreach ([$orden, $pago, $producto] as $modelo) {

            if (
                $modelo !== null
                && (
                    !$modelo->exists
                    || $modelo->getKey() === null
                )
            ) {

                throw new InvalidArgumentException(
                    'Los registros relacionados deben estar guardados.'
                );

            }

        }

        if (
            $pago !== null
            && !$pago->perteneceAlComercioActual()
        ) {

            throw new InvalidArgumentException(
                'El pago pertenece a otro comercio o entorno.'
            );

        }

        if (
            $orden !== null
            && $pago !== null
            && $pago->orden_id !== $orden->id
        ) {

            throw new InvalidArgumentException(
                'El pago no pertenece a la orden indicada.'
            );

        }

        if (
            $orden !== null
            && $producto !== null
            && !$orden->items()
                ->where('producto_id', $producto->id)
                ->exists()
        ) {

            throw new InvalidArgumentException(
                'El producto no pertenece a la orden indicada.'
            );

        }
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
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDAR PARÁMETROS
    |--------------------------------------------------------------------------
    */

    private function validarParametros(
        string $operacion,
        string $metodo,
        string $endpoint,
        string $claveOperacion
    ): void {

        if (
            !preg_match(
                '/^[a-z0-9_]{1,100}$/D',
                $operacion
            )
        ) {

            throw new InvalidArgumentException(
                'El tipo de operación no es válido.'
            );

        }

        if (
            !in_array(
                $metodo,
                ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'],
                true
            )
        ) {

            throw new InvalidArgumentException(
                'El método HTTP no es válido.'
            );

        }

        if (
            strlen($endpoint) > 500
            || !preg_match(
                '#^/v[12]/[A-Za-z0-9_-]+(?:/[A-Za-z0-9_-]+)*$#D',
                $endpoint
            )
        ) {

            throw new InvalidArgumentException(
                'El endpoint de PayPal no es válido.'
            );

        }

        if (
            blank($claveOperacion)
            || strlen($claveOperacion) > 191
        ) {

            throw new InvalidArgumentException(
                'La clave lógica de la operación no es válida.'
            );

        }
    }

    /*
    |--------------------------------------------------------------------------
    | HUELLA DE LA SOLICITUD
    |--------------------------------------------------------------------------
    */

    private function getHashSolicitud(
        array $datos
    ): string {

        return hash_hmac(
            'sha256',
            json_encode(
                $this->normalizarDatos($datos),
                JSON_THROW_ON_ERROR
                | JSON_PRESERVE_ZERO_FRACTION
            ),
            (string) config('app.key')
        );
    }

    private function normalizarDatos(
        array $datos
    ): array {

        if (!array_is_list($datos)) {

            ksort($datos);

        }

        foreach ($datos as $clave => $valor) {

            if (is_array($valor)) {

                $datos[$clave] =
                    $this->normalizarDatos($valor);

            }

        }

        return $datos;
    }

    /*
    |--------------------------------------------------------------------------
    | SANITIZAR INFORMACIÓN
    |--------------------------------------------------------------------------
    |
    | Solo conservamos campos expresamente permitidos.
    | No almacenamos respuestas completas de PayPal.
    |
    */

    private function sanitizarDatos(
        array $datos
    ): array {

        $permitidos = [

            'id',

            'intent',

            'status',

            'state',

            'type',

            'name',

            'currency_code',

            'currency',

            'value',

            'total',

            'amount',

            'quantity',

            'reference_id',

            'custom_id',

            'invoice_id',

            'product_id',

            'plan_id',

            'billing_agreement_id',

            'subscription_id',

            'purchase_units',

            'payments',

            'captures',

            'refunds',

            'billing_cycles',

            'frequency',

            'interval_unit',

            'interval_count',

            'tenure_type',

            'sequence',

            'total_cycles',

            'pricing_scheme',

            'fixed_price',

            'payment_preferences',

            'auto_bill_outstanding',

            'payment_failure_threshold',

            'setup_fee',

            'setup_fee_failure_action',

            'seller_receivable_breakdown',

            'gross_amount',

            'paypal_fee',

            'net_amount',

            'create_time',

            'update_time',

            'debug_id',

            'details',

            'issue',

        ];

        $resultado = [];

        foreach ($datos as $clave => $valor) {

            if (is_int($clave)) {

                if (is_array($valor)) {

                    $resultado[$clave] =
                        $this->sanitizarDatos($valor);

                }

                continue;

            }

            if (!in_array($clave, $permitidos, true)) {

                continue;

            }

            if (is_array($valor)) {

                $resultado[$clave] =
                    $this->sanitizarDatos($valor);

            } elseif (is_string($valor)) {

                $resultado[$clave] =
                    mb_substr($valor, 0, 500);

            } elseif (
                is_int($valor)
                || is_float($valor)
                || is_bool($valor)
                || $valor === null
            ) {

                $resultado[$clave] = $valor;

            }

        }

        return $resultado;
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

            'credenciales_configuradas' =>
                $this->auth->tieneCredenciales(),

            'comercio_configurado' =>
                $this->http->tieneComercioConfigurado(),

            'registro_operaciones' => true,

            'control_concurrencia' => true,

            'reintentos_automaticos' => false,

        ];
    }
}