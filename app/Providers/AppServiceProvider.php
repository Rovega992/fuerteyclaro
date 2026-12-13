<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Bridge\Brevo\Transport\BrevoTransportFactory;
use Symfony\Component\Mailer\Transport\Dsn;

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

        $this->configurarTransporteBrevo();
    }

    /*
|--------------------------------------------------------------------------
| TRANSPORTE DE CORREO BREVO
|--------------------------------------------------------------------------
|
| Registra el transporte de correo transaccional mediante
| la API HTTPS de Brevo, sin utilizar conexiones SMTP.
|
*/

    private function configurarTransporteBrevo(): void
    {
        Mail::extend('brevo', function (array $config = []) {

            $apiKey = (string) config('services.brevo.key');

            if (trim($apiKey) === '') {

                throw new \RuntimeException(
                    'La clave API de Brevo no está configurada.'
                );
            }

            return (new BrevoTransportFactory())->create(
                new Dsn(
                    'brevo+api',
                    'default',
                    $apiKey
                )
            );
        });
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
