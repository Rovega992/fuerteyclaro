<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\EmailVerificationRequest;

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\Admin\DashboardController;


/*
|--------------------------------------------------------------------------
| Sitio web público
|--------------------------------------------------------------------------
*/

Route::get('/', function () {

    return view('welcome');

})->name('home');


/*
|--------------------------------------------------------------------------
| Internacionalización
|--------------------------------------------------------------------------
*/

Route::get('/language/{locale}', [
    LanguageController::class,
    'switchLanguage'
])
    ->whereIn('locale', ['es', 'en'])
    ->name('language.switch');


/*
|--------------------------------------------------------------------------
| Autenticación y registro público
|--------------------------------------------------------------------------
| Rutas disponibles únicamente para usuarios no autenticados.
*/

Route::middleware('guest')->group(function () {

    // Inicio de sesión

    Route::get('/login', [
        AuthController::class,
        'showLogin'
    ])->name('login');


    Route::post('/login', [
        AuthController::class,
        'login'
    ])->name('login.store');


    // Registro público de estudiantes

    Route::get('/register', [
        RegisterController::class,
        'showRegister'
    ])->name('register');


    Route::post('/register', [
        RegisterController::class,
        'register'
    ])
        ->middleware('throttle:5,1')
        ->name('register.store');

});


/*
|--------------------------------------------------------------------------
| Cierre de sesión
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    Route::post('/logout', [
        AuthController::class,
        'logout'
    ])->name('logout');

});


/*
|--------------------------------------------------------------------------
| Usuarios autenticados y activos
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'active'])->group(function () {


    /*
    |--------------------------------------------------------------------------
    | Redirección al panel correspondiente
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
    | Verificación de correo electrónico
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:estudiante')->group(function () {


        // Pantalla de verificación

        Route::get('/email/verify', function (Request $request) {

            if ($request->user()->hasVerifiedEmail()) {

                return redirect()
                    ->route('estudiante.dashboard')
                    ->with(
                        'success',
                        __('auth.verify_email_already_verified')
                    );

            }

            return view('auth.verify-email');

        })->name('verification.notice');


        // Procesar enlace firmado de verificación

        Route::get('/email/verify/{id}/{hash}', function (
            EmailVerificationRequest $request
        ) {

            $request->fulfill();

            return redirect()
                ->route('estudiante.dashboard')
                ->with(
                    'success',
                    __('auth.verify_email_success')
                );

        })
            ->middleware(['signed', 'throttle:6,1'])
            ->name('verification.verify');


        // Reenviar correo de verificación

        Route::post('/email/verification-notification', function (
            Request $request
        ) {

            if ($request->user()->hasVerifiedEmail()) {

                return redirect()
                    ->route('estudiante.dashboard')
                    ->with(
                        'success',
                        __('auth.verify_email_already_verified')
                    );

            }

            try {

                $request->user()->sendEmailVerificationNotification();

            } catch (\Exception $exception) {

                report($exception);

                return back()->with(
                    'error',
                    __('auth.verify_email_error')
                );

            }

            return back()->with(
                'success',
                __('auth.verify_email_resent')
            );

        })
            ->middleware('throttle:3,1')
            ->name('verification.send');

    });


    /*
    |--------------------------------------------------------------------------
    | Panel de administración
    |--------------------------------------------------------------------------
    */

    Route::prefix('admin')
        ->name('admin.')
        ->middleware('role:admin')
        ->group(function () {

            Route::get('/dashboard', [
                DashboardController::class,
                'index'
            ])->name('dashboard');

        });


    /*
    |--------------------------------------------------------------------------
    | Panel de profesores
    |--------------------------------------------------------------------------
    | Reservado para una futura etapa de desarrollo.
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
    | Panel de estudiantes
    |--------------------------------------------------------------------------
    */

    Route::prefix('estudiante')
        ->name('estudiante.')
        ->middleware('role:estudiante')
        ->group(function () {


            /*
            |--------------------------------------------------------------------------
            | Panel principal
            |--------------------------------------------------------------------------
            | No requiere correo electrónico verificado.
            */

            Route::get('/dashboard', function () {

                return 'Panel de estudiantes - Fuerte y Claro';

            })->name('dashboard');


            /*
            |--------------------------------------------------------------------------
            | Contratación de servicios
            |--------------------------------------------------------------------------
            | Las futuras rutas comerciales estarán protegidas mediante
            | la verificación de correo y la habilitación del estudiante.
            */

        });

});