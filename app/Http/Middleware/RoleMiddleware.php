<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /*
    |--------------------------------------------------------------------------
    | Verificar roles del usuario
    |--------------------------------------------------------------------------
    */

    public function handle(
        Request $request,
        Closure $next,
        string ...$roles
    ): Response {

        /*
        |--------------------------------------------------------------------------
        | Obtener usuario autenticado
        |--------------------------------------------------------------------------
        */

        $usuario = $request->user();


        /*
        |--------------------------------------------------------------------------
        | Verificar autenticación
        |--------------------------------------------------------------------------
        */

        if (!$usuario) {

            abort(
                401,
                __('auth.session_expired')
            );

        }


        /*
        |--------------------------------------------------------------------------
        | Verificar estado de la cuenta
        |--------------------------------------------------------------------------
        */

        if (!$usuario->isActivo()) {

            abort(
                403,
                __('auth.account_inactive')
            );

        }


        /*
        |--------------------------------------------------------------------------
        | Verificar roles requeridos
        |--------------------------------------------------------------------------
        */

        if (
            empty($roles)
            || !$usuario->hasAnyRole($roles)
        ) {

            abort(
                403,
                __('admin.messages.unauthorized')
            );

        }


        /*
        |--------------------------------------------------------------------------
        | Permitir acceso
        |--------------------------------------------------------------------------
        */

        return $next($request);
    }
}