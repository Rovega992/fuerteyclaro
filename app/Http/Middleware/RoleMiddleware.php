<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(
        Request $request,
        Closure $next,
        string ...$roles
    ): Response {

        /*
        |--------------------------------------------------------------------------
        | Verificar autenticación
        |--------------------------------------------------------------------------
        */

        $usuario = $request->user();

        if (!$usuario) {
            abort(401, 'Debe iniciar sesión para acceder.');
        }

        /*
        |--------------------------------------------------------------------------
        | Verificar roles autorizados
        |--------------------------------------------------------------------------
        */

        if (empty($roles) || !$usuario->hasAnyRole($roles)) {
            abort(403, 'No tiene permisos para acceder a esta sección.');
        }

        /*
        |--------------------------------------------------------------------------
        | Permitir acceso
        |--------------------------------------------------------------------------
        */

        return $next($request);
    }
}
