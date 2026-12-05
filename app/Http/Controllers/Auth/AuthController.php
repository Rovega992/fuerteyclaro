<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\App;
use Illuminate\View\View;

class AuthController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Mostrar formulario de inicio de sesión
    |--------------------------------------------------------------------------
    */

    public function showLogin(): View
    {
        return view('auth.login');
    }


    /*
    |--------------------------------------------------------------------------
    | Iniciar sesión
    |--------------------------------------------------------------------------
    */

    public function login(
        LoginRequest $request
    ): RedirectResponse {

        // Autenticar al usuario

        $request->authenticate();


        // Regenerar la sesión

        $request->session()->regenerate();


        // Obtener el usuario autenticado

        $usuario = $request->user();


        /*
        |--------------------------------------------------------------------------
        | Determinar destino según el rol
        |--------------------------------------------------------------------------
        */

        $rutaDestino = null;

        if ($usuario->isAdmin()) {

            $rutaDestino = 'admin.dashboard';

        } elseif ($usuario->isProfesor()) {

            $rutaDestino = 'profesor.dashboard';

        } elseif ($usuario->isEstudiante()) {

            $rutaDestino = 'estudiante.dashboard';

        }


        /*
        |--------------------------------------------------------------------------
        | Usuario sin rol asignado
        |--------------------------------------------------------------------------
        */

        if ($rutaDestino === null) {

            $locale = app()->getLocale();

            Auth::logout();

            $request->session()->invalidate();

            $request->session()->regenerateToken();

            $request->session()->put('locale', $locale);

            return redirect()
                ->route('login')
                ->withErrors([

                    'email' => __('auth.no_role'),

                ])
                ->withInput(
                    $request->only('email')
                );

        }


        /*
        |--------------------------------------------------------------------------
        | Recuperar idioma preferido
        |--------------------------------------------------------------------------
        */

        $locale = $usuario->idioma;

        if (!in_array($locale, ['es', 'en'], true)) {

            $locale = app()->getLocale();

        }

        $request->session()->put('locale', $locale);

        App::setLocale($locale);


        /*
        |--------------------------------------------------------------------------
        | Registrar último acceso
        |--------------------------------------------------------------------------
        */

        $usuario->registrarAcceso();


        /*
        |--------------------------------------------------------------------------
        | Redirigir al panel correspondiente
        |--------------------------------------------------------------------------
        */

        return redirect()->route($rutaDestino);
    }


    /*
    |--------------------------------------------------------------------------
    | Cerrar sesión
    |--------------------------------------------------------------------------
    */

    public function logout(
        Request $request
    ): RedirectResponse {

        // Conservar el idioma seleccionado

        $locale = app()->getLocale();


        // Cerrar sesión

        Auth::logout();


        // Invalidar la sesión

        $request->session()->invalidate();


        // Regenerar el token CSRF

        $request->session()->regenerateToken();


        // Restaurar el idioma

        $request->session()->put('locale', $locale);


        // Regresar al sitio público

        return redirect()->route('home');
    }
}