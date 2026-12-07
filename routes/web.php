<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;    
use Illuminate\Foundation\Auth\EmailVerificationRequest;

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\ContratacionController;

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProductoController;
use App\Http\Controllers\Estudiante\DashboardController as EstudianteDashboardController;


/*
|--------------------------------------------------------------------------
| SITIO WEB PÚBLICO
|--------------------------------------------------------------------------
*/

Route::get('/', [HomeController::class, 'index'])
    ->name('home');


/*
|--------------------------------------------------------------------------
| CONTRATACIÓN PÚBLICA
|--------------------------------------------------------------------------
*/

Route::name('contratacion.')
    ->controller(ContratacionController::class)
    ->group(function () {

        Route::get('/contratar/{producto:slug}', 'create')
            ->name('create');

        Route::post('/contratar/{producto:slug}', 'store')
            ->middleware('throttle:10,1')
            ->block(10, 10)
            ->name('store');

        Route::get('/contratacion/{orden:uuid}', 'show')
            ->name('show');

        Route::patch('/contratacion/{orden:uuid}/cancelar', 'cancelar')
            ->middleware('throttle:10,1')
            ->block(10, 10)
            ->name('cancelar');

    });


/*
|--------------------------------------------------------------------------
| INTERNACIONALIZACIÓN
|--------------------------------------------------------------------------
*/

Route::get('/language/{locale}', [LanguageController::class, 'switchLanguage'])
    ->whereIn('locale', ['es', 'en'])
    ->name('language.switch');


/*
|--------------------------------------------------------------------------
| AUTENTICACIÓN Y REGISTRO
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
| ÁREAS PRIVADAS
|--------------------------------------------------------------------------
|
| Todas las rutas de este grupo requieren:
|
| - Usuario autenticado.
| - Cuenta de usuario activa.
|
*/

Route::middleware(['auth', 'active'])->group(function () {


    /*
    |--------------------------------------------------------------------------
    | REDIRECCIÓN SEGÚN ROL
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
    | La verificación es obligatoria para realizar compras,
    | pero no para ingresar al dashboard del estudiante.
    |
    */

    Route::middleware('role:estudiante')->group(function () {


        /*
        |--------------------------------------------------------------------------
        | Pantalla de verificación
        |--------------------------------------------------------------------------
        */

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
                ->with(
                    'success',
                    __('auth.verify_email_success')
                );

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
    | PANEL ADMINISTRATIVO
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


            /*
            |--------------------------------------------------------------------------
            | CATÁLOGO DE PRODUCTOS
            |--------------------------------------------------------------------------
            */

            Route::prefix('productos')
                ->name('productos.')
                ->controller(ProductoController::class)
                ->group(function () {

                    Route::get('/', 'index')->name('index');

                    Route::get('/create', 'create')->name('create');

                    Route::post('/', 'store')->name('store');

                    Route::get('/{producto}/edit', 'edit')->name('edit');

                    Route::put('/{producto}', 'update')->name('update');

                    Route::patch('/{producto}/estado', 'cambiarEstado')
                        ->name('estado');

                    Route::patch('/{producto}/visibilidad', 'cambiarVisibilidad')
                        ->name('visibilidad');

                });


            /*
            |--------------------------------------------------------------------------
            | Futuros módulos administrativos
            |--------------------------------------------------------------------------
            |
            | Estudiantes
            | Agenda
            | Clases
            | Reservas
            | Pagos
            | Créditos
            | Configuración
            |
            */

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
    | PANEL DEL ESTUDIANTE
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
            */

            Route::get(
                '/dashboard',
                [EstudianteDashboardController::class, 'index']
            )->name('dashboard');


            /*
            |--------------------------------------------------------------------------
            | CATÁLOGO DE SERVICIOS
            |--------------------------------------------------------------------------
            |
            | Próximamente:
            |
            | estudiante.catalog.index
            | estudiante.catalog.show
            |
            */


            /*
            |--------------------------------------------------------------------------
            | CONTRATACIÓN Y PAGOS
            |--------------------------------------------------------------------------
            |
            | Próximamente:
            |
            | estudiante.checkout.show
            | estudiante.checkout.store
            | estudiante.payments.index
            | estudiante.payments.show
            |
            | Integración con PayPal.
            |
            */


            /*
            |--------------------------------------------------------------------------
            | CRÉDITOS
            |--------------------------------------------------------------------------
            |
            | Próximamente:
            |
            | estudiante.credits.index
            |
            */


            /*
            |--------------------------------------------------------------------------
            | RESERVAS
            |--------------------------------------------------------------------------
            |
            | Próximamente:
            |
            | estudiante.bookings.index
            | estudiante.bookings.store
            | estudiante.bookings.show
            | estudiante.bookings.cancel
            |
            */


            /*
            |--------------------------------------------------------------------------
            | CLASES Y AGENDA
            |--------------------------------------------------------------------------
            |
            | Próximamente:
            |
            | estudiante.classes.index
            | estudiante.classes.show
            | estudiante.schedule.index
            |
            */


            /*
            |--------------------------------------------------------------------------
            | PERFIL Y CONFIGURACIÓN
            |--------------------------------------------------------------------------
            |
            | Próximamente:
            |
            | estudiante.profile.edit
            | estudiante.profile.update
            | estudiante.password.edit
            | estudiante.password.update
            | estudiante.settings.index
            |
            */

        });

});
