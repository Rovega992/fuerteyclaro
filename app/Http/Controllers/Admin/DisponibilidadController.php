<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Disponibilidad;
use App\Services\Academico\DisponibilidadService;
use App\Services\Academico\ConfiguracionAcademicaService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;

class DisponibilidadController extends Controller
{
    public function __construct(
        private readonly DisponibilidadService $disponibilidadService,
        private readonly ConfiguracionAcademicaService $configuracionService
    ) {
    }


    /*
    |--------------------------------------------------------------------------
    | LISTADO DE DISPONIBILIDADES
    |--------------------------------------------------------------------------
    */

    public function index(): View
    {
        $disponibilidades = $this->disponibilidadService
            ->listar(false);

        $configuracion = $this->configuracionService
            ->obtener();

        return view('admin.academico.disponibilidades.index', [
            'disponibilidades' => $disponibilidades,
            'configuracion' => $configuracion,
            'diasSemana' => Disponibilidad::DIAS_SEMANA,
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | CREAR DISPONIBILIDAD
    |--------------------------------------------------------------------------
    */

    public function store(Request $request): RedirectResponse
    {
        try {

            $this->disponibilidadService->crear(
                $request->only([
                    'dia_semana',
                    'hora_inicio',
                    'hora_fin',
                    'modalidad',
                    'activo',
                ])
            );

        } catch (ValidationException $exception) {

            return back()
                ->withInput()
                ->withErrors($exception->errors())
                ->with('error', $exception->validator->errors()->first())
                ->with('modal', 'crear');

        }

        return redirect()
            ->route('admin.academico.disponibilidades.index')
            ->with('success', 'La disponibilidad se registró correctamente.');
    }


    /*
    |--------------------------------------------------------------------------
    | ACTUALIZAR DISPONIBILIDAD
    |--------------------------------------------------------------------------
    */

    public function update(
        Request $request,
        int $disponibilidad
    ): RedirectResponse {

        try {

            $this->disponibilidadService->actualizar(
                $disponibilidad,
                $request->only([
                    'dia_semana',
                    'hora_inicio',
                    'hora_fin',
                    'modalidad',
                    'activo',
                ])
            );

        } catch (ValidationException $exception) {

            return back()
                ->withInput()
                ->withErrors($exception->errors())
                ->with('error', $exception->validator->errors()->first())
                ->with('modal', 'editar')
                ->with('disponibilidad_id', $disponibilidad);

        }

        return redirect()
            ->route('admin.academico.disponibilidades.index')
            ->with('success', 'La disponibilidad se actualizó correctamente.');
    }


    /*
    |--------------------------------------------------------------------------
    | ACTIVAR DISPONIBILIDAD
    |--------------------------------------------------------------------------
    */

    public function activar(
        int $disponibilidad
    ): RedirectResponse {

        try {

            $this->disponibilidadService->activar(
                $disponibilidad
            );

        } catch (ValidationException $exception) {

            return back()
                ->with('error', $exception->validator->errors()->first());

        }

        return redirect()
            ->route('admin.academico.disponibilidades.index')
            ->with('success', 'La disponibilidad se activó correctamente.');
    }


    /*
    |--------------------------------------------------------------------------
    | DESACTIVAR DISPONIBILIDAD
    |--------------------------------------------------------------------------
    */

    public function desactivar(
        int $disponibilidad
    ): RedirectResponse {

        $this->disponibilidadService->desactivar(
            $disponibilidad
        );

        return redirect()
            ->route('admin.academico.disponibilidades.index')
            ->with('success', 'La disponibilidad se desactivó correctamente.');
    }


    /*
    |--------------------------------------------------------------------------
    | DESACTIVAR TODAS LAS DISPONIBILIDADES DE UN DÍA
    |--------------------------------------------------------------------------
    */

    public function desactivarDia(
        int $dia
    ): RedirectResponse {

        try {

            $cantidad = $this->disponibilidadService
                ->desactivarDia($dia);

        } catch (ValidationException $exception) {

            return back()
                ->with('error', $exception->validator->errors()->first());

        }

        if ($cantidad === 0) {

            return redirect()
                ->route('admin.academico.disponibilidades.index')
                ->with('info', 'El día seleccionado no tiene disponibilidades activas.');

        }

        return redirect()
            ->route('admin.academico.disponibilidades.index')
            ->with(
                'success',
                "Se desactivaron {$cantidad} franjas horarias correctamente."
            );
    }
}