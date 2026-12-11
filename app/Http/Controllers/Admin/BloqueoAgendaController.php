<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Academico\BloqueoAgendaService;
use App\Services\Academico\ConfiguracionAcademicaService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;
use Carbon\CarbonImmutable;

class BloqueoAgendaController extends Controller
{
    public function __construct(
        private readonly BloqueoAgendaService $bloqueoService,
        private readonly ConfiguracionAcademicaService $configuracionService
    ) {
    }


    /*
    |--------------------------------------------------------------------------
    | LISTADO DE BLOQUEOS
    |--------------------------------------------------------------------------
    */

    public function index(): View
    {
        $bloqueos = $this->bloqueoService->listar(false);

        $configuracion = $this->configuracionService->obtener();

        $ahora = CarbonImmutable::now('UTC');

        $vigentes = $bloqueos->filter(
            fn ($bloqueo) =>
                $bloqueo->activo
                && $bloqueo->inicio_at->lessThanOrEqualTo($ahora)
                && $bloqueo->fin_at->greaterThan($ahora)
        );

        $futuros = $bloqueos->filter(
            fn ($bloqueo) =>
                $bloqueo->activo
                && $bloqueo->inicio_at->greaterThan($ahora)
        );

        $finalizados = $bloqueos->filter(
            fn ($bloqueo) =>
                $bloqueo->activo
                && $bloqueo->fin_at->lessThanOrEqualTo($ahora)
        );

        $inactivos = $bloqueos->where('activo', false);

        return view('admin.academico.bloqueos.index', [
            'bloqueos' => $bloqueos,
            'vigentes' => $vigentes,
            'futuros' => $futuros,
            'finalizados' => $finalizados,
            'inactivos' => $inactivos,
            'configuracion' => $configuracion,
            'ahora' => $ahora,
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | CREAR BLOQUEO POR FECHA Y HORA
    |--------------------------------------------------------------------------
    */

    public function store(Request $request): RedirectResponse
    {
        try {

            $bloqueo = $this->bloqueoService->crear(
                $request->only([
                    'inicio_at',
                    'fin_at',
                    'motivo',
                    'observaciones',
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

        return $this->respuestaOperacion(
            $bloqueo->id,
            'El bloqueo se registró correctamente.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | BLOQUEAR DÍAS COMPLETOS
    |--------------------------------------------------------------------------
    */

    public function bloquearDias(
        Request $request
    ): RedirectResponse {

        try {

            $bloqueo = $this->bloqueoService->bloquearDias(
                $request->string('fecha_desde')->toString(),
                $request->string('fecha_hasta')->toString(),
                $request->input('motivo'),
                $request->input('observaciones')
            );

        } catch (ValidationException $exception) {

            return back()
                ->withInput()
                ->withErrors($exception->errors())
                ->with('error', $exception->validator->errors()->first())
                ->with('modal', 'dias');

        }

        return $this->respuestaOperacion(
            $bloqueo->id,
            'El período seleccionado se bloqueó correctamente.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | ACTUALIZAR BLOQUEO
    |--------------------------------------------------------------------------
    */

    public function update(
        Request $request,
        int $bloqueo
    ): RedirectResponse {

        try {

            $registro = $this->bloqueoService->actualizar(
                $bloqueo,
                $request->only([
                    'inicio_at',
                    'fin_at',
                    'motivo',
                    'observaciones',
                    'activo',
                ])
            );

        } catch (ValidationException $exception) {

            return back()
                ->withInput()
                ->withErrors($exception->errors())
                ->with('error', $exception->validator->errors()->first())
                ->with('modal', 'editar')
                ->with('bloqueo_id', $bloqueo);

        }

        return $this->respuestaOperacion(
            $registro->id,
            'El bloqueo se actualizó correctamente.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | ACTIVAR BLOQUEO
    |--------------------------------------------------------------------------
    */

    public function activar(
        int $bloqueo
    ): RedirectResponse {

        try {

            $registro = $this->bloqueoService->activar(
                $bloqueo
            );

        } catch (ValidationException $exception) {

            return back()
                ->with('error', $exception->validator->errors()->first());

        }

        return $this->respuestaOperacion(
            $registro->id,
            'El bloqueo se activó correctamente.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | DESACTIVAR BLOQUEO
    |--------------------------------------------------------------------------
    */

    public function desactivar(
        int $bloqueo
    ): RedirectResponse {

        try {

            $this->bloqueoService->desactivar(
                $bloqueo
            );

        } catch (ValidationException $exception) {

            return back()
                ->with('error', $exception->validator->errors()->first());

        }

        return redirect()
            ->route('admin.academico.bloqueos.index')
            ->with('success', 'El bloqueo se desactivó correctamente.');
    }


    /*
    |--------------------------------------------------------------------------
    | CONSULTAR ENCUENTROS AFECTADOS
    |--------------------------------------------------------------------------
    */

    public function afectados(
        int $bloqueo
    ): View {

        $registro = $this->bloqueoService->obtener(
            $bloqueo
        );

        $encuentros = $this->bloqueoService->encuentrosAfectados(
            $bloqueo
        );

        $configuracion = $this->configuracionService->obtener();

        return view('admin.academico.bloqueos.afectados', [
            'bloqueo' => $registro,
            'encuentros' => $encuentros,
            'configuracion' => $configuracion,
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | RESPUESTA DE OPERACIONES
    |--------------------------------------------------------------------------
    */

    private function respuestaOperacion(
        int $bloqueoId,
        string $mensaje
    ): RedirectResponse {

        $cantidad = $this->bloqueoService
            ->encuentrosAfectados($bloqueoId)
            ->count();

        $respuesta = redirect()
            ->route('admin.academico.bloqueos.index')
            ->with('success', $mensaje);

        if ($cantidad > 0) {

            $respuesta->with(
                'warning',
                "Existen {$cantidad} encuentros programados "
                . "durante el período bloqueado. "
                . "Deberás revisar los encuentros afectados."
            );

        }

        return $respuesta;
    }
}