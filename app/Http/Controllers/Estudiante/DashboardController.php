<?php

namespace App\Http\Controllers\Estudiante;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Mostrar el dashboard del estudiante autenticado.
     */
    public function index(Request $request): View
    {
        /*
        |--------------------------------------------------------------------------
        | Usuario autenticado
        |--------------------------------------------------------------------------
        */

        $usuario = $request->user();

        abort_unless(
            $usuario && $usuario->isActivo() && $usuario->isEstudiante(),
            403,
            __('estudiante.messages.unauthorized')
        );


        /*
        |--------------------------------------------------------------------------
        | Perfil del estudiante
        |--------------------------------------------------------------------------
        */

        $usuario->loadMissing('estudiante');

        $estudiante = $usuario->estudiante;


        /*
        |--------------------------------------------------------------------------
        | Información personal
        |--------------------------------------------------------------------------
        */

        $nombre = Str::before(
            Str::squish($usuario->name),
            ' '
        );

        $correoVerificado = $usuario->hasVerifiedEmail();

        $perfilActivo = $estudiante !== null
            && $estudiante->isActivo();


        /*
        |--------------------------------------------------------------------------
        | Habilitación para realizar compras
        |--------------------------------------------------------------------------
        |
        | El usuario debe:
        |
        | - Tener una cuenta activa.
        | - Poseer el rol estudiante.
        | - Tener un perfil de estudiante activo.
        | - Haber verificado su correo electrónico.
        |
        | La lógica se encuentra centralizada en el modelo User.
        |
        */

        $puedeComprar = $usuario->puedeComprar();


        /*
        |--------------------------------------------------------------------------
        | Indicadores del dashboard
        |--------------------------------------------------------------------------
        |
        | Los valores permanecerán en null hasta que se implementen
        | los módulos correspondientes.
        |
        | null = información todavía no disponible.
        | 0    = módulo disponible, sin registros.
        |
        */

        $estadisticas = [

            'creditos_disponibles' => null,

            'proximas_clases' => null,

            'clases_realizadas' => null,

            'compras_realizadas' => null,

        ];


        /*
        |--------------------------------------------------------------------------
        | Próximo encuentro
        |--------------------------------------------------------------------------
        |
        | Posteriormente se obtendrá desde el módulo de reservas,
        | considerando únicamente los encuentros correspondientes
        | al estudiante autenticado.
        |
        */

        $proximoEncuentro = null;


        /*
        |--------------------------------------------------------------------------
        | Próximas clases
        |--------------------------------------------------------------------------
        */

        $proximasClases = collect();


        /*
        |--------------------------------------------------------------------------
        | Actividad reciente
        |--------------------------------------------------------------------------
        |
        | En esta sección se mostrarán:
        |
        | - Compras confirmadas.
        | - Acreditaciones de créditos.
        | - Reservas realizadas.
        | - Clases completadas.
        | - Cancelaciones y reintegros.
        |
        */

        $actividadReciente = collect();


        /*
        |--------------------------------------------------------------------------
        | Disponibilidad de los módulos
        |--------------------------------------------------------------------------
        |
        | Los accesos se habilitarán progresivamente a medida
        | que se registren las rutas correspondientes.
        |
        */

        $modulosDisponibles = [

            'catalogo' => Route::has(
                'estudiante.catalog.index'
            ),

            'reservas' => Route::has(
                'estudiante.bookings.index'
            ),

            'clases' => Route::has(
                'estudiante.classes.index'
            ),

            'agenda' => Route::has(
                'estudiante.schedule.index'
            ),

            'creditos' => Route::has(
                'estudiante.credits.index'
            ),

            'pagos' => Route::has(
                'estudiante.payments.index'
            ),

            'perfil' => Route::has(
                'estudiante.profile.edit'
            ),

            'configuracion' => Route::has(
                'estudiante.settings.index'
            ),

        ];


        /*
        |--------------------------------------------------------------------------
        | Estado de la contratación de servicios
        |--------------------------------------------------------------------------
        |
        | Se diferencia la disponibilidad del catálogo de la
        | habilitación individual del estudiante para comprar.
        |
        | Un estudiante sin correo verificado podrá explorar
        | el catálogo, pero no podrá finalizar una compra.
        |
        */

        $catalogoDisponible = $modulosDisponibles['catalogo'];

        $motivoCompraNoDisponible = null;

        if (!$perfilActivo) {

            $motivoCompraNoDisponible = 'estudiante.purchase.profile_inactive';

        } elseif (!$correoVerificado) {

            $motivoCompraNoDisponible = 'estudiante.purchase.verification_required';

        } elseif (!$puedeComprar) {

            $motivoCompraNoDisponible = 'estudiante.purchase.profile_inactive';

        } elseif (!$catalogoDisponible) {

            $motivoCompraNoDisponible = 'estudiante.purchase.coming_soon';

        }


        /*
        |--------------------------------------------------------------------------
        | Fecha y zona horaria
        |--------------------------------------------------------------------------
        |
        | El sistema almacena las fechas en UTC.
        | La información se presenta según la zona horaria
        | configurada por el estudiante.
        |
        */

        $zonaHoraria = $usuario->zona_horaria ?: 'UTC';

        try {

            $fechaActual = now()->setTimezone($zonaHoraria);

        } catch (\Exception $exception) {

            $zonaHoraria = 'UTC';

            $fechaActual = now()->setTimezone($zonaHoraria);

        }

        $fechaActual->locale(app()->getLocale());


        /*
        |--------------------------------------------------------------------------
        | Renderizar dashboard
        |--------------------------------------------------------------------------
        */

        return view('estudiante.dashboard', [

            'usuario' => $usuario,

            'estudiante' => $estudiante,

            'nombre' => $nombre,

            'correoVerificado' => $correoVerificado,

            'perfilActivo' => $perfilActivo,

            'puedeComprar' => $puedeComprar,

            'estadisticas' => $estadisticas,

            'proximoEncuentro' => $proximoEncuentro,

            'proximasClases' => $proximasClases,

            'actividadReciente' => $actividadReciente,

            'modulosDisponibles' => $modulosDisponibles,

            'catalogoDisponible' => $catalogoDisponible,

            'motivoCompraNoDisponible' => $motivoCompraNoDisponible,

            'zonaHoraria' => $zonaHoraria,

            'fechaActual' => $fechaActual,

        ]);
    }
}
