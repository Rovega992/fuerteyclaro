<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

use App\Http\Middleware\SetLocale;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\EnsureUserIsActive;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {

        /*
        |--------------------------------------------------------------------------
        | Proxies de confianza - Railway
        |--------------------------------------------------------------------------
        */

        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR |
                     Request::HEADER_X_FORWARDED_HOST |
                     Request::HEADER_X_FORWARDED_PORT |
                     Request::HEADER_X_FORWARDED_PROTO
        );

        /*
        |--------------------------------------------------------------------------
        | Middleware web
        |--------------------------------------------------------------------------
        */

        $middleware->web(append: [
            SetLocale::class,
        ]);

        /*
        |--------------------------------------------------------------------------
        | Excepción CSRF para webhooks de PayPal
        |--------------------------------------------------------------------------
        */

        $middleware->validateCsrfTokens(except: [
            'webhooks/paypal',
        ]);

        /*
        |--------------------------------------------------------------------------
        | Alias de middleware
        |--------------------------------------------------------------------------
        */

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'active' => EnsureUserIsActive::class,
        ]);

    })
    ->withExceptions(function (Exceptions $exceptions): void {

        /*
        |--------------------------------------------------------------------------
        | Protección de datos sensibles
        |--------------------------------------------------------------------------
        |
        | Estos campos no deberán almacenarse temporalmente
        | en la sesión cuando se produzcan errores de validación.
        |
        | Protegemos especialmente las contraseñas y los
        | tokens utilizados para activar cuentas.
        |
        */

        $exceptions->dontFlash([
            'current_password',
            'password',
            'password_confirmation',
            'token',
            'token_activacion',
            'token_hash',
            'remember_token',
            '_token',
        ]);

    })->create();