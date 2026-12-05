<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Panel principal de administración
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): View
    {
        /*
        |--------------------------------------------------------------------------
        | Usuario autenticado
        |--------------------------------------------------------------------------
        */

        $usuario = $request->user();

        $nombre = trim($usuario->name);

        $primerNombre = explode(' ', $nombre)[0];


        /*
        |--------------------------------------------------------------------------
        | Estadísticas generales
        |--------------------------------------------------------------------------
        */

        $estadisticas = [

            'estudiantes_activos' => null,

            'proximas_clases' => null,

            'reservas_pendientes' => null,

            'ingresos_mes' => null,

        ];


        /*
        |--------------------------------------------------------------------------
        | Información disponible
        |--------------------------------------------------------------------------
        */

        $resumen = [

            'total_usuarios' => User::count(),

            'total_estudiantes' => User::whereHas(
                'roles',
                function ($query) {
                    $query->where('roles.codigo', 'estudiante');
                }
            )->count(),

            'total_profesores' => User::whereHas(
                'roles',
                function ($query) {
                    $query->where('roles.codigo', 'profesor');
                }
            )->count(),

            'total_administradores' => User::whereHas(
                'roles',
                function ($query) {
                    $query->where('roles.codigo', 'admin');
                }
            )->count(),

        ];


        /*
        |--------------------------------------------------------------------------
        | Próximos encuentros
        |--------------------------------------------------------------------------
        |
        | Se incorporarán cuando esté implementado el módulo
        | de clases y agenda.
        |
        */

        $proximosEncuentros = collect();


        /*
        |--------------------------------------------------------------------------
        | Actividad reciente
        |--------------------------------------------------------------------------
        |
        | Se incorporará cuando esté implementado el registro
        | de movimientos y operaciones del sistema.
        |
        */

        $actividadReciente = collect();


        /*
        |--------------------------------------------------------------------------
        | Disponibilidad de los módulos
        |--------------------------------------------------------------------------
        */

        $modulosDisponibles = [

            'estudiantes' => false,

            'profesores' => false,

            'agenda' => false,

            'clases' => false,

            'reservas' => false,

            'pagos' => false,

            'actividad' => false,

        ];


        /*
        |--------------------------------------------------------------------------
        | Vista principal
        |--------------------------------------------------------------------------
        */

        return view('admin.dashboard', [

            'usuario' => $usuario,

            'primerNombre' => $primerNombre,

            'estadisticas' => $estadisticas,

            'resumen' => $resumen,

            'proximosEncuentros' => $proximosEncuentros,

            'actividadReciente' => $actividadReciente,

            'modulosDisponibles' => $modulosDisponibles,

        ]);
    }
}