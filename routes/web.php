<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;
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
| Autenticación - Usuarios invitados
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {

    Route::get('/login', [
        AuthController::class,
        'showLogin'
    ])->name('login');

    Route::post('/login', [
        AuthController::class,
        'login'
    ])->name('login.store');

});


/*
|--------------------------------------------------------------------------
| Usuarios autenticados
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    Route::post('/logout', [
        AuthController::class,
        'logout'
    ])->name('logout');


    /*
    |--------------------------------------------------------------------------
    | Redirección según el rol del usuario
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
| Panel de administración
|--------------------------------------------------------------------------
*/

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:admin'])
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Dashboard
        |--------------------------------------------------------------------------
        */

        Route::get('/dashboard', [
            DashboardController::class,
            'index'
        ])->name('dashboard');

    });


/*
|--------------------------------------------------------------------------
| Panel de profesores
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
| Panel de estudiantes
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