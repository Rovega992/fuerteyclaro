<?php

namespace App\Services\PayPal;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\ConnectionException;
use RuntimeException;

class PayPalAuthService
{
    /*
    |--------------------------------------------------------------------------
    | ENTORNO DE PAYPAL
    |--------------------------------------------------------------------------
    */

    public function getMode(): string
    {
        $mode = config('paypal.mode', 'sandbox');

        if (!in_array($mode, ['sandbox', 'live'], true)) {

            throw new RuntimeException(
                'El entorno de PayPal configurado no es válido.'
            );

        }

        return $mode;
    }

    public function isSandbox(): bool
    {
        return $this->getMode() === 'sandbox';
    }

    public function isLive(): bool
    {
        return $this->getMode() === 'live';
    }

    /*
    |--------------------------------------------------------------------------
    | URL BASE
    |--------------------------------------------------------------------------
    */

    public function getBaseUrl(): string
    {
        $mode = $this->getMode();

        $url = config("paypal.urls.{$mode}");

        $urlEsperada = match ($mode) {

            'sandbox' => 'https://api-m.sandbox.paypal.com',

            'live' => 'https://api-m.paypal.com',

        };

        if (
            !is_string($url)
            || rtrim($url, '/') !== $urlEsperada
        ) {

            throw new RuntimeException(
                'La URL de PayPal configurada no es válida.'
            );

        }

        return $urlEsperada;
    }

    /*
    |--------------------------------------------------------------------------
    | CREDENCIALES
    |--------------------------------------------------------------------------
    */

    private function getClientId(): string
    {
        $clientId = config('paypal.client_id');

        if (!is_string($clientId) || blank($clientId)) {

            throw new RuntimeException(
                'No se configuró el Client ID de PayPal.'
            );

        }

        return trim($clientId);
    }

    private function getClientSecret(): string
    {
        $clientSecret = config('paypal.client_secret');

        if (
            !is_string($clientSecret)
            || blank($clientSecret)
        ) {

            throw new RuntimeException(
                'No se configuró el Client Secret de PayPal.'
            );

        }

        return trim($clientSecret);
    }

    public function tieneCredenciales(): bool
    {
        return filled(config('paypal.client_id'))
            && filled(config('paypal.client_secret'));
    }

    /*
    |--------------------------------------------------------------------------
    | IDENTIFICACIÓN DE LA APLICACIÓN
    |--------------------------------------------------------------------------
    |
    | Permite distinguir aplicaciones sin almacenar el
    | Client ID ni el Client Secret como identificadores
    | en los registros comerciales.
    |
    */

    public function getIdentificadorAplicacion(): string
    {
        return hash('sha256', $this->getClientId());
    }

    /*
    |--------------------------------------------------------------------------
    | CLAVE DE CACHÉ
    |--------------------------------------------------------------------------
    |
    | La clave distingue el entorno, la aplicación y las
    | credenciales utilizadas para obtener el token.
    |
    */

    private function getCacheKey(): string
    {
        $prefix = config(
            'paypal.oauth.cache_prefix',
            'paypal.oauth'
        );

        $identificador = hash(
            'sha256',
            json_encode([
                $this->getClientId(),
                $this->getClientSecret(),
                config('paypal.merchant_id'),
            ], JSON_THROW_ON_ERROR)
        );

        return implode('.', [
            $prefix,
            $this->getMode(),
            $identificador,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | OBTENER TOKEN DE ACCESO
    |--------------------------------------------------------------------------
    */

    public function getAccessToken(): string
    {
        $cacheKey = $this->getCacheKey();

        $token = $this->getCachedToken($cacheKey);

        if ($token !== null) {

            return $token;

        }

        /*
        | Evitamos que varias solicitudes simultáneas
        | generen nuevos tokens innecesariamente.
        */

        return Cache::lock(
            $cacheKey . '.lock',
            $this->getTimeout() + 15
        )->block(10, function () use ($cacheKey) {

            $token = $this->getCachedToken($cacheKey);

            if ($token !== null) {

                return $token;

            }

            return $this->solicitarAccessToken($cacheKey);

        });
    }

    /*
    |--------------------------------------------------------------------------
    | RECUPERAR TOKEN ALMACENADO
    |--------------------------------------------------------------------------
    */

    private function getCachedToken(
        string $cacheKey
    ): ?string {

        $token = Cache::get($cacheKey);

        if (!is_string($token) || blank($token)) {

            return null;

        }

        return $token;
    }

    /*
    |--------------------------------------------------------------------------
    | SOLICITAR TOKEN A PAYPAL
    |--------------------------------------------------------------------------
    */

    private function solicitarAccessToken(
        string $cacheKey
    ): string {

        $endpoint = config(
            'paypal.oauth.endpoint',
            '/v1/oauth2/token'
        );

        if ($endpoint !== '/v1/oauth2/token') {

            throw new RuntimeException(
                'El endpoint OAuth de PayPal no es válido.'
            );

        }

        $url = $this->getBaseUrl() . $endpoint;

        try {

            $response = Http::asForm()
                ->acceptJson()
                ->withBasicAuth(
                    $this->getClientId(),
                    $this->getClientSecret()
                )
                ->withoutRedirecting()
                ->connectTimeout($this->getConnectTimeout())
                ->timeout($this->getTimeout())
                ->post($url, [
                    'grant_type' => 'client_credentials',
                ]);

        } catch (ConnectionException $exception) {

            throw new RuntimeException(
                'No fue posible establecer comunicación con PayPal.'
            );

        }

        /*
        | No incluimos el contenido completo de la respuesta
        | en las excepciones para evitar exponer credenciales
        | o información sensible.
        */

        if (!$response->successful()) {

            throw new RuntimeException(
                'PayPal rechazó la solicitud de autenticación. '
                . 'Código HTTP: '
                . $response->status()
            );

        }

        $accessToken = $response->json('access_token');

        $tokenType = $response->json('token_type');

        $expiresIn = filter_var(
            $response->json('expires_in'),
            FILTER_VALIDATE_INT
        );

        /*
        |--------------------------------------------------------------------------
        | VALIDAR RESPUESTA
        |--------------------------------------------------------------------------
        */

        if (
            !is_string($accessToken)
            || blank($accessToken)
        ) {

            throw new RuntimeException(
                'PayPal no devolvió un token de acceso válido.'
            );

        }

        if (
            !is_string($tokenType)
            || strcasecmp($tokenType, 'Bearer') !== 0
        ) {

            throw new RuntimeException(
                'El tipo de token recibido de PayPal no es válido.'
            );

        }

        if ($expiresIn === false || $expiresIn <= 0) {

            throw new RuntimeException(
                'El vencimiento del token de PayPal no es válido.'
            );

        }

        /*
        |--------------------------------------------------------------------------
        | CALCULAR VIGENCIA DE CACHÉ
        |--------------------------------------------------------------------------
        */

        $margin = max(
            0,
            (int) config(
                'paypal.oauth.expiration_margin',
                120
            )
        );

        $ttl = $expiresIn - $margin;

        /*
        | Si el token tiene una duración inferior al margen
        | de seguridad, no lo almacenamos en caché.
        */

        if ($ttl > 0) {

            Cache::put(
                $cacheKey,
                $accessToken,
                $ttl
            );

        }

        return $accessToken;
    }

    /*
    |--------------------------------------------------------------------------
    | INVALIDAR TOKEN
    |--------------------------------------------------------------------------
    |
    | Si PayPal rechaza un token, eliminamos únicamente
    | ese token. Otra solicitud podría haberlo renovado.
    |
    */

    public function invalidarAccessToken(
        string $tokenRechazado
    ): void {

        $cacheKey = $this->getCacheKey();

        Cache::lock(
            $cacheKey . '.lock',
            $this->getTimeout() + 15
        )->block(10, function () use (
            $cacheKey,
            $tokenRechazado
        ) {

            $tokenActual = $this->getCachedToken($cacheKey);

            if (
                $tokenActual !== null
                && hash_equals(
                    $tokenActual,
                    $tokenRechazado
                )
            ) {

                Cache::forget($cacheKey);

            }

        });
    }

    /*
    |--------------------------------------------------------------------------
    | COMPROBACIÓN DE CACHÉ
    |--------------------------------------------------------------------------
    */

    public function tieneTokenEnCache(): bool
    {
        return $this->getCachedToken(
            $this->getCacheKey()
        ) !== null;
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
    | COMPROBAR CONEXIÓN
    |--------------------------------------------------------------------------
    |
    | Devuelve información de diagnóstico sin exponer
    | el token ni las credenciales de la aplicación.
    |
    */

    public function comprobarConexion(): array
    {
        $token = $this->getAccessToken();

        return [

            'conexion_exitosa' => filled($token),

            'entorno' => $this->getMode(),

            'url_base' => $this->getBaseUrl(),

            'credenciales_configuradas' =>
                $this->tieneCredenciales(),

            'token_en_cache' =>
                $this->tieneTokenEnCache(),

            'comercio_configurado' =>
                filled(config('paypal.merchant_id')),

            'webhook_configurado' =>
                filled(config('paypal.webhooks.id')),

        ];
    }
}