<?php

namespace App\Services\PayPal;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

class PayPalHttpService
{
    public function __construct(
        private readonly PayPalAuthService $auth
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | MÉTODOS HTTP PERMITIDOS
    |--------------------------------------------------------------------------
    */

    private const METODOS_PERMITIDOS = [

        'GET',

        'POST',

        'PUT',

        'PATCH',

        'DELETE',

    ];

    /*
    |--------------------------------------------------------------------------
    | HABILITACIÓN DEL SERVICIO
    |--------------------------------------------------------------------------
    */

    public function isHabilitado(): bool
    {
        return (bool) config('paypal.habilitado', false);
    }

    public function tieneComercioConfigurado(): bool
    {
        return filled(config('paypal.merchant_id'));
    }

    private function validarHabilitacion(): void
    {
        if (!$this->isHabilitado()) {

            throw new RuntimeException(
                'Las operaciones con PayPal están deshabilitadas.'
            );

        }

        if (!$this->auth->tieneCredenciales()) {

            throw new RuntimeException(
                'Las credenciales de PayPal no están configuradas.'
            );

        }

        if (!$this->tieneComercioConfigurado()) {

            throw new RuntimeException(
                'El comercio de PayPal no está configurado.'
            );

        }
    }

    /*
    |--------------------------------------------------------------------------
    | SOLICITUD GET
    |--------------------------------------------------------------------------
    */

    public function get(
        string $endpoint,
        array $query = []
    ): Response {

        return $this->request(
            metodo: 'GET',
            endpoint: $endpoint,
            query: $query
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SOLICITUD POST
    |--------------------------------------------------------------------------
    */

    public function post(
        string $endpoint,
        array $datos = [],
        ?string $claveIdempotencia = null
    ): Response {

        return $this->request(
            metodo: 'POST',
            endpoint: $endpoint,
            datos: $datos,
            claveIdempotencia: $claveIdempotencia
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SOLICITUD PUT
    |--------------------------------------------------------------------------
    */

    public function put(
        string $endpoint,
        array $datos = [],
        ?string $claveIdempotencia = null
    ): Response {

        return $this->request(
            metodo: 'PUT',
            endpoint: $endpoint,
            datos: $datos,
            claveIdempotencia: $claveIdempotencia
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SOLICITUD PATCH
    |--------------------------------------------------------------------------
    */

    public function patch(
        string $endpoint,
        array $datos = [],
        ?string $claveIdempotencia = null
    ): Response {

        return $this->request(
            metodo: 'PATCH',
            endpoint: $endpoint,
            datos: $datos,
            claveIdempotencia: $claveIdempotencia
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SOLICITUD DELETE
    |--------------------------------------------------------------------------
    */

    public function delete(
        string $endpoint
    ): Response {

        return $this->request(
            metodo: 'DELETE',
            endpoint: $endpoint
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SOLICITUD HTTP CENTRALIZADA
    |--------------------------------------------------------------------------
    */

    public function request(
        string $metodo,
        string $endpoint,
        array $datos = [],
        array $query = [],
        ?string $claveIdempotencia = null
    ): Response {

        $this->validarHabilitacion();

        $metodo = strtoupper(trim($metodo));

        $this->validarMetodo($metodo);

        $this->validarEndpoint($endpoint);

        $this->validarClaveIdempotencia(
            $claveIdempotencia
        );

        $token = $this->auth->getAccessToken();

        $response = $this->ejecutarSolicitud(
            metodo: $metodo,
            endpoint: $endpoint,
            token: $token,
            datos: $datos,
            query: $query,
            claveIdempotencia: $claveIdempotencia
        );

        /*
        |--------------------------------------------------------------------------
        | TOKEN RECHAZADO
        |--------------------------------------------------------------------------
        |
        | Si PayPal devuelve HTTP 401, invalidamos el token.
        |
        | Las consultas GET podrán repetirse una sola vez
        | utilizando un nuevo token.
        |
        | Las operaciones que modifican recursos deberán
        | ser evaluadas por el servicio de operaciones.
        |
        */

        if ($response->status() === 401) {

            $this->auth->invalidarAccessToken($token);

            if ($metodo === 'GET') {

                $nuevoToken = $this->auth->getAccessToken();

                $response = $this->ejecutarSolicitud(
                    metodo: $metodo,
                    endpoint: $endpoint,
                    token: $nuevoToken,
                    datos: $datos,
                    query: $query,
                    claveIdempotencia: $claveIdempotencia
                );

                if ($response->status() === 401) {

                    $this->auth->invalidarAccessToken(
                        $nuevoToken
                    );

                }

            }

        }

        return $response;
    }

    /*
    |--------------------------------------------------------------------------
    | EJECUTAR SOLICITUD
    |--------------------------------------------------------------------------
    */

    private function ejecutarSolicitud(
        string $metodo,
        string $endpoint,
        string $token,
        array $datos,
        array $query,
        ?string $claveIdempotencia
    ): Response {

        $cliente = $this->crearCliente(
            $token,
            $claveIdempotencia
        );

        $url = $this->auth->getBaseUrl() . $endpoint;

        $opciones = [];

        if (!empty($query)) {

            $opciones['query'] = $query;

        }

        if (
            in_array(
                $metodo,
                ['POST', 'PUT', 'PATCH'],
                true
            )
        ) {

            /*
            | Los endpoints POST y PUT sin atributos
            | recibirán un objeto JSON vacío: {}.
            |
            | PATCH conserva la estructura de array
            | requerida por las operaciones JSON Patch.
            */

            $opciones['json'] = empty($datos)
                && $metodo !== 'PATCH'
                    ? (object) []
                    : $datos;

        }

        try {

            return $cliente->send(
                $metodo,
                $url,
                $opciones
            );

        } catch (ConnectionException $exception) {

            /*
            | Conservamos la categoría de excepción,
            | pero no exponemos detalles sensibles
            | de la solicitud original.
            */

            throw new ConnectionException(
                'No fue posible completar la comunicación con PayPal.'
            );

        }
    }

    /*
    |--------------------------------------------------------------------------
    | CREAR CLIENTE HTTP
    |--------------------------------------------------------------------------
    */

    private function crearCliente(
        string $token,
        ?string $claveIdempotencia
    ): PendingRequest {

        $cliente = Http::acceptJson()
            ->asJson()
            ->withToken($token)
            ->withoutRedirecting()
            ->connectTimeout(
                $this->getConnectTimeout()
            )
            ->timeout(
                $this->getTimeout()
            );

        if ($claveIdempotencia !== null) {

            $cliente = $cliente->withHeaders([

                'PayPal-Request-Id' =>
                    $claveIdempotencia,

            ]);

        }

        return $cliente;
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDAR MÉTODO HTTP
    |--------------------------------------------------------------------------
    */

    private function validarMetodo(
        string $metodo
    ): void {

        if (
            !in_array(
                $metodo,
                self::METODOS_PERMITIDOS,
                true
            )
        ) {

            throw new InvalidArgumentException(
                'El método HTTP solicitado no está permitido.'
            );

        }
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDAR ENDPOINT
    |--------------------------------------------------------------------------
    |
    | Solo admitimos rutas relativas de las API de PayPal.
    | No se aceptan URLs externas, parámetros incrustados,
    | fragmentos ni segmentos de navegación.
    |
    */

    private function validarEndpoint(
        string $endpoint
    ): void {

        if (
            !preg_match(
                '#^/v[12]/[A-Za-z0-9_-]+(?:/[A-Za-z0-9_-]+)*$#D',
                $endpoint
            )
        ) {

            throw new InvalidArgumentException(
                'El endpoint de PayPal no es válido.'
            );

        }
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDAR CLAVE DE IDEMPOTENCIA
    |--------------------------------------------------------------------------
    */

    private function validarClaveIdempotencia(
        ?string $clave
    ): void {

        if ($clave === null) {

            return;

        }

        if (
            !preg_match(
                '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/iD',
                $clave
            )
        ) {

            throw new InvalidArgumentException(
                'La clave de idempotencia no es válida.'
            );

        }
    }

    /*
    |--------------------------------------------------------------------------
    | INFORMACIÓN DE RESPUESTA
    |--------------------------------------------------------------------------
    */

    public function getDebugId(
        Response $response
    ): ?string {

        $debugId = $response->header(
            'PayPal-Debug-Id'
        );

        if (blank($debugId)) {

            $debugId = $response->json('debug_id');

        }

        if (!is_string($debugId) || blank($debugId)) {

            return null;

        }

        return substr($debugId, 0, 100);
    }

    public function getCodigoError(
        Response $response
    ): ?string {

        if ($response->successful()) {

            return null;

        }

        $codigo = $response->json('name');

        if (!is_string($codigo) || blank($codigo)) {

            $codigo = $response->json('error');

        }

        if (!is_string($codigo) || blank($codigo)) {

            return 'HTTP_' . $response->status();

        }

        return substr($codigo, 0, 100);
    }

    /*
    |--------------------------------------------------------------------------
    | CLASIFICACIÓN DE RESPUESTAS
    |--------------------------------------------------------------------------
    */

    public function isRespuestaExitosa(
        Response $response
    ): bool {

        return $response->successful();
    }

    public function isErrorAutenticacion(
        Response $response
    ): bool {

        return $response->status() === 401;
    }

    public function isErrorPermisos(
        Response $response
    ): bool {

        return $response->status() === 403;
    }

    public function isRecursoNoEncontrado(
        Response $response
    ): bool {

        return $response->status() === 404;
    }

    public function isConflicto(
        Response $response
    ): bool {

        return $response->status() === 409;
    }

    public function isErrorValidacion(
        Response $response
    ): bool {

        return in_array(
            $response->status(),
            [400, 422],
            true
        );
    }

    public function isLimiteSolicitudes(
        Response $response
    ): bool {

        return $response->status() === 429;
    }

    public function isErrorServidor(
        Response $response
    ): bool {

        return $response->serverError();
    }

    /*
    |--------------------------------------------------------------------------
    | RESPUESTAS POTENCIALMENTE TRANSITORIAS
    |--------------------------------------------------------------------------
    |
    | Esta clasificación no autoriza automáticamente
    | la repetición de una operación financiera.
    |
    */

    public function isErrorPotencialmenteTransitorio(
        Response $response
    ): bool {

        return in_array(
            $response->status(),
            [408, 429, 500, 502, 503, 504],
            true
        );
    }

    /*
    |--------------------------------------------------------------------------
    | TIEMPO DE ESPERA SUGERIDO POR PAYPAL
    |--------------------------------------------------------------------------
    */

    public function getRetryAfter(
        Response $response
    ): ?int {

        $valor = $response->header('Retry-After');

        if (!is_string($valor) || blank($valor)) {

            return null;

        }

        $valor = trim($valor);

        if (ctype_digit($valor)) {

            return (int) $valor;

        }

        $fecha = strtotime($valor);

        if ($fecha === false) {

            return null;

        }

        return max(
            0,
            $fecha - now()->timestamp
        );
    }

    /*
    |--------------------------------------------------------------------------
    | RESUMEN DE RESPUESTA
    |--------------------------------------------------------------------------
    |
    | No devuelve tokens, encabezados completos,
    | datos personales ni el contenido de la respuesta.
    |
    */

    public function getResumenRespuesta(
        Response $response
    ): array {

        return [

            'exitosa' =>
                $this->isRespuestaExitosa($response),

            'codigo_http' =>
                $response->status(),

            'paypal_debug_id' =>
                $this->getDebugId($response),

            'codigo_error' =>
                $this->getCodigoError($response),

            'error_autenticacion' =>
                $this->isErrorAutenticacion($response),

            'error_permisos' =>
                $this->isErrorPermisos($response),

            'limite_solicitudes' =>
                $this->isLimiteSolicitudes($response),

            'error_servidor' =>
                $this->isErrorServidor($response),

            'error_potencialmente_transitorio' =>
                $this->isErrorPotencialmenteTransitorio(
                    $response
                ),

            'retry_after' =>
                $this->getRetryAfter($response),

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | CONFIGURACIÓN HTTP
    |--------------------------------------------------------------------------
    */

    private function getConnectTimeout(): int
    {
        return max(
            1,
            (int) config(
                'paypal.http.connect_timeout',
                10
            )
        );
    }

    private function getTimeout(): int
    {
        return max(
            1,
            (int) config(
                'paypal.http.timeout',
                30
            )
        );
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
                $this->isHabilitado(),

            'entorno' =>
                $this->auth->getMode(),

            'url_base' =>
                $this->auth->getBaseUrl(),

            'credenciales_configuradas' =>
                $this->auth->tieneCredenciales(),

            'comercio_configurado' =>
                $this->tieneComercioConfigurado(),

            'connect_timeout' =>
                $this->getConnectTimeout(),

            'timeout' =>
                $this->getTimeout(),

            'reintento_automatico_get_401' =>
                true,

            'reintento_automatico_operaciones' =>
                false,

        ];
    }
}