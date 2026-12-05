<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\EmailVerificationRequest;

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Public\HomeController;


/*
|--------------------------------------------------------------------------
| SITIO PÚBLICO
|--------------------------------------------------------------------------
*/

Route::get('/', [HomeController::class, 'index'])
    ->name('home');


/*
|--------------------------------------------------------------------------
| CAMBIO DE IDIOMA
|--------------------------------------------------------------------------
*/

Route::get('/language/{locale}', [LanguageController::class, 'switchLanguage'])
    ->whereIn('locale', ['es', 'en'])
    ->name('language.switch');


/*
|--------------------------------------------------------------------------
| RUTAS PARA VISITANTES NO AUTENTICADOS
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Inicio de sesión
    |--------------------------------------------------------------------------
    */

    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.store');


    /*
    |--------------------------------------------------------------------------
    | Registro público de estudiantes
    |--------------------------------------------------------------------------
    */

    Route::get('/register', [RegisterController::class, 'showRegister'])
        ->name('register');

    Route::post('/register', [RegisterController::class, 'register'])
        ->middleware('throttle:5,1')
        ->name('register.store');

});


/*
|--------------------------------------------------------------------------
| CIERRE DE SESIÓN
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');

});


/*
|--------------------------------------------------------------------------
| RUTAS PARA USUARIOS AUTENTICADOS Y ACTIVOS
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'active'])->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Redirección al panel correspondiente según el rol
    |--------------------------------------------------------------------------
    */

    Route::get('/dashboard', function () {

        $usuario = request()->user();

        if ($usuario->isAdmin()) {

            return redirect()->route('admin.dashboard');

        }

        if ($usuario->isProfesor()) {

            return redirect()->route('profesor.dashboard');

        }

        if ($usuario->isEstudiante()) {

            return redirect()->route('estudiante.dashboard');

        }

        abort(403, __('admin.messages.unauthorized'));

    })->name('dashboard');


    /*
    |--------------------------------------------------------------------------
    | VERIFICACIÓN DE CORREO ELECTRÓNICO
    |--------------------------------------------------------------------------
    |
    | Disponible para usuarios con rol de estudiante.
    |
    | La verificación no es obligatoria para ingresar al panel,
    | pero será requerida para contratar servicios.
    |
    */

    Route::middleware('role:estudiante')->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Aviso de verificación pendiente
        |--------------------------------------------------------------------------
        */

        Route::get('/email/verify', function (Request $request) {

            if ($request->user()->hasVerifiedEmail()) {

                return redirect()
                    ->route('estudiante.dashboard')
                    ->with('success', __('auth.verify_email_already_verified'));

            }

            return view('auth.verify-email');

        })->name('verification.notice');


        /*
        |--------------------------------------------------------------------------
        | Confirmación del correo electrónico
        |--------------------------------------------------------------------------
        */

        Route::get('/email/verify/{id}/{hash}', function (
            EmailVerificationRequest $request
        ) {

            $request->fulfill();

            return redirect()
                ->route('estudiante.dashboard')
                ->with('success', __('auth.verify_email_success'));

        })
            ->middleware(['signed', 'throttle:6,1'])
            ->name('verification.verify');


        /*
        |--------------------------------------------------------------------------
        | Reenvío del correo de verificación
        |--------------------------------------------------------------------------
        */

        Route::post('/email/verification-notification', function (
            Request $request
        ) {

            if ($request->user()->hasVerifiedEmail()) {

                return redirect()
                    ->route('estudiante.dashboard')
                    ->with('success', __('auth.verify_email_already_verified'));

            }

            try {

                $request->user()->sendEmailVerificationNotification();

            } catch (\Exception $exception) {

                report($exception);

                return back()
                    ->with('error', __('auth.verify_email_error'));

            }

            return back()
                ->with('success', __('auth.verify_email_resent'));

        })
            ->middleware('throttle:3,1')
            ->name('verification.send');

    });


    /*
    |--------------------------------------------------------------------------
    | PANEL DE ADMINISTRACIÓN
    |--------------------------------------------------------------------------
    */

    Route::prefix('admin')
        ->name('admin.')
        ->middleware('role:admin')
        ->group(function () {

            /*
            |--------------------------------------------------------------------------
            | Dashboard administrativo
            |--------------------------------------------------------------------------
            */

            Route::get('/dashboard', [DashboardController::class, 'index'])
                ->name('dashboard');

        });


    /*
    |--------------------------------------------------------------------------
    | PANEL DE PROFESORES
    |--------------------------------------------------------------------------
    |
    | Reservado para una futura etapa de desarrollo.
    |
    */

    Route::prefix('profesor')
        ->name('profesor.')
        ->middleware('role:profesor')
        ->group(function () {

            Route::get('/dashboard', function () {

                return 'Panel de profesores - Fuerte y Claro';

            })->name('dashboard');

        });


    /*
    |--------------------------------------------------------------------------
    | PANEL DE ESTUDIANTES
    |--------------------------------------------------------------------------
    */

    Route::prefix('estudiante')
        ->name('estudiante.')
        ->middleware('role:estudiante')
        ->group(function () {

            /*
            |--------------------------------------------------------------------------
            | Dashboard del estudiante
            |--------------------------------------------------------------------------
            |
            | Vista provisional hasta desarrollar el panel definitivo.
            |
            */

            Route::get('/dashboard', function () {

                return 'Panel de estudiantes - Fuerte y Claro';

            })->name('dashboard');

        });

});