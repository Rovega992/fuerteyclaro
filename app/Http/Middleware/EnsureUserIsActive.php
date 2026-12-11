<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /*
    |--------------------------------------------------------------------------
    | Verificar el estado de la cuenta
    |--------------------------------------------------------------------------
    */

    public function handle(
        Request $request,
        Closure $next
    ): Response {

        $usuario = $request->user();

        /*
        |--------------------------------------------------------------------------
        | Verificar habilitación y activación de la cuenta
        |--------------------------------------------------------------------------
        */

        if ($usuario && !$usuario->puedeAcceder()) {

            // Conservar el idioma seleccionado

            $locale = app()->getLocale();

            // Cerrar la sesión del usuario

            Auth::logout();

            // Invalidar la sesión anterior

            $request->session()->invalidate();

            // Regenerar el token CSRF

            $request->session()->regenerateToken();

            // Restaurar el idioma

            $request->session()->put('locale', $locale);

            // Respuesta para solicitudes JSON

            if ($request->expectsJson()) {

                return response()->json([

                    'message' => __('auth.account_inactive'),

                ], 403);

            }

            // Redirigir al inicio de sesión

            return redirect()
                ->route('login')
                ->with(
                    'error',
                    __('auth.account_inactive')
                );

        }

        /*
        |--------------------------------------------------------------------------
        | Continuar con la solicitud
        |--------------------------------------------------------------------------
        */

        return $next($request);
    }
}
