<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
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
    | Autenticar usuario
    |--------------------------------------------------------------------------
    */

    public function login(LoginRequest $request): RedirectResponse
    {
        // Validar las credenciales del usuario.

        $request->authenticate();


        // Regenerar la sesión por seguridad.

        $request->session()->regenerate();


        // Obtener el usuario autenticado.

        $usuario = $request->user();


        /*
        |--------------------------------------------------------------------------
        | Redirección según el rol
        |--------------------------------------------------------------------------
        */

        if ($usuario->isAdmin()) {

            return redirect()->route('admin.dashboard');

        }

        if ($usuario->isProfesor()) {

            return redirect()->route('profesor.dashboard');

        }

        if ($usuario->isEstudiante()) {

            return redirect()->route('estudiante.dashboard');

        }


        /*
        |--------------------------------------------------------------------------
        | Usuario sin roles habilitados
        |--------------------------------------------------------------------------
        */

        $locale = app()->getLocale();

        Auth::logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        // Conservar el idioma seleccionado.

        $request->session()->put('locale', $locale);


        return redirect()
            ->route('login')
            ->withErrors([
                'email' => __('auth.no_role'),
            ])
            ->withInput($request->only('email'));
    }


    /*
    |--------------------------------------------------------------------------
    | Cerrar sesión
    |--------------------------------------------------------------------------
    */

    public function logout(Request $request): RedirectResponse
    {
        // Conservar el idioma seleccionado.

        $locale = app()->getLocale();


        // Cerrar la sesión del usuario.

        Auth::logout();


        // Invalidar la sesión anterior.

        $request->session()->invalidate();


        // Regenerar el token CSRF.

        $request->session()->regenerateToken();


        // Restablecer únicamente la preferencia de idioma.

        $request->session()->put('locale', $locale);


        // Regresar a la página principal.

        return redirect()->route('home');
    }
}
