<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /*
    |--------------------------------------------------------------------------
    | REGISTRO DE SERVICIOS
    |--------------------------------------------------------------------------
    */

    public function register(): void
    {
        //
    }


    /*
    |--------------------------------------------------------------------------
    | INICIALIZACIÓN DE SERVICIOS
    |--------------------------------------------------------------------------
    */

    public function boot(): void
    {
        $this->configurarLimitadoresActivacion();
    }


    /*
    |--------------------------------------------------------------------------
    | LIMITADORES DE ACTIVACIÓN DE CUENTAS
    |--------------------------------------------------------------------------
    */

    private function configurarLimitadoresActivacion(): void
    {
        /*
        |--------------------------------------------------------------------------
        | CONSULTAR ENLACE DE ACTIVACIÓN
        |--------------------------------------------------------------------------
        |
        | Limita las solicitudes GET realizadas para consultar
        | enlaces de activación.
        |
        */

        RateLimiter::for(
            'activacion-consulta',
            function (Request $request): array {

                return [

                    Limit::perMinute(30)
                        ->by(
                            'activacion-consulta-ip:'
                            . $request->ip()
                        ),

                ];
            }
        );


        /*
        |--------------------------------------------------------------------------
        | ACTIVAR CUENTA
        |--------------------------------------------------------------------------
        |
        | Limita los intentos de activación por dirección IP
        | y por identificador del enlace.
        |
        | No utilizamos el token original como clave
        | del limitador.
        |
        */

        RateLimiter::for(
            'activacion-cuenta',
            function (Request $request): array {

                $activacion = $request->route('activacion');

                if (
                    $activacion instanceof
                    \App\Models\ActivacionCuenta
                ) {

                    $identificador = $activacion->uuid;

                } else {

                    $identificador = is_string($activacion)
                        ? $activacion
                        : 'desconocida';

                }

                $identificadorHash = hash(
                    'sha256',
                    $identificador
                );

                return [

                    Limit::perMinute(10)
                        ->by(
                            'activacion-cuenta-ip:'
                            . $request->ip()
                        ),

                    Limit::perMinute(5)
                        ->by(
                            'activacion-cuenta-enlace:'
                            . $identificadorHash
                        ),

                ];
            }
        );


        /*
        |--------------------------------------------------------------------------
        | CONSULTAR FORMULARIO DE REENVÍO
        |--------------------------------------------------------------------------
        */

        RateLimiter::for(
            'activacion-reenvio-consulta',
            function (Request $request): array {

                return [

                    Limit::perMinute(30)
                        ->by(
                            'activacion-reenvio-consulta-ip:'
                            . $request->ip()
                        ),

                ];
            }
        );


        /*
        |--------------------------------------------------------------------------
        | SOLICITAR REENVÍO DE ACTIVACIÓN
        |--------------------------------------------------------------------------
        |
        | Limita las solicitudes por dirección IP y correo.
        |
        | El correo electrónico se normaliza y se transforma
        | mediante HMAC antes de utilizarlo como clave.
        |
        | No se consulta la existencia del usuario para
        | determinar los límites de solicitudes.
        |
        */

        RateLimiter::for(
            'activacion-reenvio',
            function (Request $request): array {

                $email = $request->input('email');

                $email = is_string($email)
                    ? Str::lower(trim($email))
                    : '';

                if (
                    $email === ''
                    || strlen($email) > 1024
                ) {

                    $email = 'correo-invalido';

                }

                $emailHash = hash_hmac(
                    'sha256',
                    $email,
                    (string) config('app.key')
                );

                return [

                    /*
                    | Máximo de solicitudes por IP.
                    */

                    Limit::perMinute(5)
                        ->by(
                            'activacion-reenvio-ip-minuto:'
                            . $request->ip()
                        ),

                    Limit::perHour(20)
                        ->by(
                            'activacion-reenvio-ip-hora:'
                            . $request->ip()
                        ),

                    /*
                    | Máximo de solicitudes por correo.
                    */

                    Limit::perMinute(2)
                        ->by(
                            'activacion-reenvio-email-minuto:'
                            . $emailHash
                        ),

                    Limit::perHour(10)
                        ->by(
                            'activacion-reenvio-email-hora:'
                            . $emailHash
                        ),

                ];
            }
        );
    }
}