
<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\LanguageController;


/*
|--------------------------------------------------------------------------
| RUTAS PÚBLICAS
|--------------------------------------------------------------------------
*/

Route::get('/', function () {

    return view('welcome');

})->name('home');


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
| AUTENTICACIÓN - USUARIOS NO AUTENTICADOS
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {

    // Mostrar formulario de inicio de sesión.

    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');


    // Procesar inicio de sesión.

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.store');

});


/*
|--------------------------------------------------------------------------
| AUTENTICACIÓN - USUARIOS AUTENTICADOS
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    // Cerrar sesión.

    Route::post('/logout', [AuthController::class, 'logout'])
        ->name('logout');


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

        abort(403);

    })->name('dashboard');

});


/*
|--------------------------------------------------------------------------
| PANEL DE ADMINISTRACIÓN
|--------------------------------------------------------------------------
*/

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:admin'])
    ->group(function () {

        Route::get('/dashboard', function () {

            return 'Panel de administración - Fuerte y Claro';

        })->name('dashboard');

    });


/*
|--------------------------------------------------------------------------
| PANEL DE PROFESORES
|--------------------------------------------------------------------------
*/

Route::prefix('profesor')
    ->name('profesor.')
    ->middleware(['auth', 'role:profesor'])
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
    ->middleware(['auth', 'role:estudiante'])
    ->group(function () {

        Route::get('/dashboard', function () {

            return 'Panel de estudiantes - Fuerte y Claro';

        })->name('dashboard');

    });
