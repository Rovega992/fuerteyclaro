<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Models\Role;
use App\Models\Estudiante;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class RegisterController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Mostrar formulario de registro
    |--------------------------------------------------------------------------
    */

    public function showRegister(): View
    {
        return view('auth.register');
    }


    /*
    |--------------------------------------------------------------------------
    | Registrar nuevo estudiante
    |--------------------------------------------------------------------------
    */

    public function register(
        RegisterRequest $request
    ): RedirectResponse {

        /*
        |--------------------------------------------------------------------------
        | Obtener datos validados
        |--------------------------------------------------------------------------
        */

        $datos = $request->validated();


        /*
        |--------------------------------------------------------------------------
        | Determinar idioma de la cuenta
        |--------------------------------------------------------------------------
        */

        $locale = app()->getLocale();

        if (!in_array($locale, ['es', 'en'], true)) {

            $locale = 'es';

        }


        /*
        |--------------------------------------------------------------------------
        | Crear usuario y perfil académico
        |--------------------------------------------------------------------------
        */

        $usuario = DB::transaction(function () use (
            $datos,
            $locale
        ) {

            /*
            |--------------------------------------------------------------------------
            | Obtener rol estudiante
            |--------------------------------------------------------------------------
            */

            $rol = Role::where(
                'codigo',
                'estudiante'
            )->firstOrFail();


            /*
            |--------------------------------------------------------------------------
            | Crear cuenta de usuario
            |--------------------------------------------------------------------------
            */

            $usuario = User::create([

                'name' => $datos['name'],

                'email' => $datos['email'],

                'password' => $datos['password'],

                'idioma' => $locale,

                'zona_horaria' => 'UTC',

            ]);


            /*
            |--------------------------------------------------------------------------
            | Asignar rol estudiante
            |--------------------------------------------------------------------------
            */

            $usuario->roles()->attach(
                $rol->id
            );


            /*
            |--------------------------------------------------------------------------
            | Crear perfil académico
            |--------------------------------------------------------------------------
            */

            Estudiante::create([

                'user_id' => $usuario->id,

                'fecha_alta' => now()->toDateString(),

            ]);


            return $usuario;

        });


        /*
        |--------------------------------------------------------------------------
        | Iniciar sesión automáticamente
        |--------------------------------------------------------------------------
        */

        Auth::login($usuario);


        /*
        |--------------------------------------------------------------------------
        | Regenerar sesión
        |--------------------------------------------------------------------------
        */

        $request->session()->regenerate();


        /*
        |--------------------------------------------------------------------------
        | Conservar idioma seleccionado
        |--------------------------------------------------------------------------
        */

        $request->session()->put(
            'locale',
            $locale
        );


        /*
        |--------------------------------------------------------------------------
        | Registrar primer acceso
        |--------------------------------------------------------------------------
        */

        $usuario->registrarAcceso();


        /*
        |--------------------------------------------------------------------------
        | Notificar registro del usuario
        |--------------------------------------------------------------------------
        */

        event(new Registered($usuario));


        /*
        |--------------------------------------------------------------------------
        | Redirigir al panel del estudiante
        |--------------------------------------------------------------------------
        */

        return redirect()
            ->route('estudiante.dashboard')
            ->with(
                'success',
                __('auth.registration_success')
            );
    }
}