<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\SetLocale;

return Application::configure(basePath: dirname(__DIR__))

    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )

    ->withMiddleware(function (Middleware $middleware): void {

        /*
        |--------------------------------------------------------------------------
        | Middleware de idioma
        |--------------------------------------------------------------------------
        |
        | Establece el idioma seleccionado por el usuario en todas las
        | solicitudes web, una vez iniciada la sesión.
        |
        */

        $middleware->web(append: [
            SetLocale::class,
        ]);


        /*
        |--------------------------------------------------------------------------
        | Alias de middleware
        |--------------------------------------------------------------------------
        |
        | Permiten controlar el acceso a las diferentes secciones
        | del sistema según los roles asignados al usuario.
        |
        */

        $middleware->alias([
            'role' => RoleMiddleware::class,
        ]);

    })

    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })

    ->create();
