<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Foundation\Auth\EmailVerificationRequest;

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\ActivacionCuentaController;
use App\Http\Controllers\LanguageController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\ContratacionController;
use App\Http\Controllers\PayPal\PayPalWebhookController;
use App\Http\Controllers\PayPal\PayPalCheckoutController;

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProductoController;
use App\Http\Controllers\Admin\ConfiguracionAcademicaController;
use App\Http\Controllers\Admin\DisponibilidadController;
use App\Http\Controllers\Admin\BloqueoAgendaController;
use App\Http\Controllers\Admin\GrupoController;
use App\Http\Controllers\Admin\GrupoEstudianteController;
use App\Http\Controllers\Admin\EncuentroGrupalController;
use App\Http\Controllers\Admin\AgendaController;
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
            ->block(180, 10)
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
| CHECKOUT DE PAYPAL
|--------------------------------------------------------------------------
*/

Route::prefix('contratacion/{orden:uuid}/paypal')
    ->name('contratacion.paypal.')
    ->controller(PayPalCheckoutController::class)
    ->group(function () {

        Route::post('/iniciar', 'iniciar')
            ->middleware('throttle:5,1')
            ->block(180, 10)
            ->name('iniciar');

        Route::get('/consultar', 'consultar')
            ->middleware('throttle:10,1')
            ->name('consultar');

        Route::post('/confirmar', 'confirmar')
            ->middleware('throttle:5,1')
            ->block(180, 10)
            ->name('confirmar');

        Route::get('/resultado', 'resultado')
            ->middleware('throttle:30,1')
            ->name('resultado');

        Route::get('/estado', 'estado')
            ->middleware('throttle:60,1')
            ->name('estado');
    });

/*
|--------------------------------------------------------------------------
| WEBHOOKS DE PAYPAL
|--------------------------------------------------------------------------
*/

Route::post('/webhooks/paypal', [PayPalWebhookController::class, 'recibir'])
    ->name('webhooks.paypal');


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
| ACTIVACIÓN DE CUENTAS
|--------------------------------------------------------------------------
*/

Route::middleware('guest')
    ->name('activacion.')
    ->controller(ActivacionCuentaController::class)
    ->group(function () {

        Route::get('/activar-cuenta/{activacion:uuid}', 'show')
            ->middleware('throttle:activacion-consulta')
            ->name('show');

        Route::post('/activar-cuenta/{activacion:uuid}', 'activar')
            ->middleware('throttle:activacion-cuenta')
            ->name('activar');

        Route::get('/reenviar-activacion', 'solicitarReenvio')
            ->middleware('throttle:activacion-reenvio-consulta')
            ->name('reenvio');

        Route::post('/reenviar-activacion', 'reenviar')
            ->middleware('throttle:activacion-reenvio')
            ->name('reenviar');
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
            | GESTION ACADEMICA
            |--------------------------------------------------------------------------
            */

            Route::view('/academico', 'admin.academico.index')
                ->name('academico.index');

            Route::prefix('academico/agenda')
                ->name('schedule.')
                ->controller(AgendaController::class)
                ->group(function () {
                    Route::get('/', 'index')->name('index');
                    Route::get('/eventos', 'eventos')->name('eventos');
                });

            Route::prefix('academico/configuracion')
                ->name('academico.configuracion.')
                ->controller(ConfiguracionAcademicaController::class)
                ->group(function () {

                    Route::get('/', 'index')->name('index');

                    Route::put('/', 'update')->name('update');
                });

            Route::prefix('academico/disponibilidades')
                ->name('academico.disponibilidades.')
                ->controller(DisponibilidadController::class)
                ->group(function () {

                    Route::get('/', 'index')->name('index');

                    Route::post('/', 'store')->name('store');

                    Route::put('/{disponibilidad}', 'update')
                        ->whereNumber('disponibilidad')->name('update');

                    Route::patch('/{disponibilidad}/activar', 'activar')
                        ->whereNumber('disponibilidad')->name('activar');

                    Route::patch('/{disponibilidad}/desactivar', 'desactivar')
                        ->whereNumber('disponibilidad')->name('desactivar');

                    Route::patch('/dia/{dia}/desactivar', 'desactivarDia')
                        ->whereNumber('dia')->name('desactivar-dia');
                });

            Route::prefix('academico/bloqueos')
                ->name('academico.bloqueos.')
                ->controller(BloqueoAgendaController::class)
                ->group(function () {
                    Route::get('/', 'index')->name('index');
                    Route::post('/', 'store')->name('store');
                    Route::post('/dias', 'bloquearDias')->name('bloquear-dias');
                    Route::put('/{bloqueo}', 'update')
                        ->whereNumber('bloqueo')->name('update');
                    Route::patch('/{bloqueo}/activar', 'activar')
                        ->whereNumber('bloqueo')->name('activar');
                    Route::patch('/{bloqueo}/desactivar', 'desactivar')
                        ->whereNumber('bloqueo')->name('desactivar');
                    Route::get('/{bloqueo}/afectados', 'afectados')
                        ->whereNumber('bloqueo')->name('afectados');
                });


            Route::prefix('academico/grupos')
                ->name('academico.grupos.')
                ->controller(GrupoController::class)
                ->group(function () {
                    Route::get('/', 'index')->name('index');
                    Route::get('/crear', 'create')->name('create');
                    Route::post('/', 'store')->name('store');
                    Route::get('/{grupo}', 'show')
                        ->whereNumber('grupo')->name('show');
                    Route::get('/{grupo}/editar', 'edit')
                        ->whereNumber('grupo')->name('edit');
                    Route::put('/{grupo}', 'update')
                        ->whereNumber('grupo')->name('update');
                    Route::patch('/{grupo}/formacion', 'ponerEnFormacion')
                        ->whereNumber('grupo')->name('formacion');
                    Route::patch('/{grupo}/activar', 'activar')
                        ->whereNumber('grupo')->name('activar');
                    Route::patch('/{grupo}/suspender', 'suspender')
                        ->whereNumber('grupo')->name('suspender');
                    Route::patch('/{grupo}/reactivar', 'reactivar')
                        ->whereNumber('grupo')->name('reactivar');
                    Route::patch('/{grupo}/finalizar', 'finalizar')
                        ->whereNumber('grupo')->name('finalizar');
                    Route::patch('/{grupo}/inscripciones/abrir', 'abrirInscripciones')
                        ->whereNumber('grupo')->name('abrir-inscripciones');
                    Route::patch('/{grupo}/inscripciones/cerrar', 'cerrarInscripciones')
                        ->whereNumber('grupo')->name('cerrar-inscripciones');
                });


            /*
            |--------------------------------------------------------------------------
            | ADMINISTRACIÓN DE INTEGRANTES DE GRUPOS
            |--------------------------------------------------------------------------
            */

            Route::prefix('academico/grupos/{grupo}/integrantes')
                ->name('academico.grupos.integrantes.')
                ->controller(GrupoEstudianteController::class)
                ->where(['grupo' => '[0-9]+'])
                ->group(function () {
                    Route::get('/', 'index')->name('index');
                    Route::get('/incorporar', 'create')->name('create');
                    Route::post('/', 'store')->name('store');
                    Route::patch('/{estudiante}/cambiar', 'cambiar')
                        ->whereNumber('estudiante')->name('cambiar');
                    Route::patch('/{estudiante}/desvincular', 'desvincular')
                        ->whereNumber('estudiante')->name('desvincular');
                });

            /*
            |--------------------------------------------------------------------------
            | HISTORIAL GRUPAL DEL ESTUDIANTE
            |--------------------------------------------------------------------------
            */

            Route::get(
                'academico/estudiantes/{estudiante}/historial-grupal',
                [GrupoEstudianteController::class, 'historial']
            )
                ->whereNumber('estudiante')
                ->name('academico.estudiantes.historial-grupal');

            Route::post(
                'academico/grupos/encuentros/generar-todos',
                [EncuentroGrupalController::class, 'generarTodos']
            )->name('academico.grupos.encuentros.generar-todos');

            Route::prefix('academico/grupos/{grupo}/encuentros')
                ->name('academico.grupos.encuentros.')
                ->controller(EncuentroGrupalController::class)
                ->where(['grupo' => '[0-9]+'])
                ->group(function () {

                    Route::get('/', 'index')->name('index');

                    Route::post('/generar', 'generar')->name('generar');

                    Route::post('/generar-entre-fechas', 'generarEntreFechas')
                        ->name('generar-entre-fechas');

                    Route::get('/{encuentro}', 'show')
                        ->whereNumber('encuentro')->name('show');

                    Route::post('/{encuentro}/sincronizar', 'sincronizar')
                        ->whereNumber('encuentro')->name('sincronizar');
                });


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
