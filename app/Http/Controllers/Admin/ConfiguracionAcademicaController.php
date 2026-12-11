<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Academico\ConfiguracionAcademicaService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use DateTimeZone;

class ConfiguracionAcademicaController extends Controller
{
    public function __construct(
        private readonly ConfiguracionAcademicaService $configuracionService
    ) {
    }


    /*
    |--------------------------------------------------------------------------
    | MOSTRAR CONFIGURACIÓN ACADÉMICA
    |--------------------------------------------------------------------------
    */

    public function index(): View
    {
        $configuracion = $this->configuracionService->obtener();

        $zonasHorarias = DateTimeZone::listIdentifiers();

        return view('admin.academico.configuracion.index', [
            'configuracion' => $configuracion,
            'zonasHorarias' => $zonasHorarias,
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | ACTUALIZAR CONFIGURACIÓN ACADÉMICA
    |--------------------------------------------------------------------------
    */

    public function update(Request $request): RedirectResponse
    {
        $datos = $request->only([
            'duracion_individual_minutos',
            'duracion_grupal_minutos',
            'cupo_maximo_grupal',
            'cupo_minimo_grupal',
            'descanso_minutos',
            'periodo_gracia_dias',
            'cancelacion_anticipacion_horas',
            'reserva_anticipacion_maxima_dias',
            'restitucion_estudiante_dias',
            'restitucion_profesora_dias',
            'restitucion_excepcional_dias',
            'restitucion_estudiante_maxima',
            'reprogramacion_estudiante_maxima',
            'zona_horaria',
        ]);

        $this->configuracionService->actualizar($datos);

        return redirect()
            ->route('admin.academico.configuracion.index')
            ->with('success', __('admin.messages.saved'));
    }
}