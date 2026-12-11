<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Disponibilidad;
use App\Models\Estudiante;
use App\Services\Academico\GrupoService;
use App\Services\Academico\DisponibilidadService;
use App\Services\Academico\ConfiguracionAcademicaService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;

class GrupoController extends Controller
{
    public function __construct(
        private readonly GrupoService $grupoService,
        private readonly DisponibilidadService $disponibilidadService,
        private readonly ConfiguracionAcademicaService $configuracionService
    ) {
    }


    /*
    |--------------------------------------------------------------------------
    | LISTADO DE GRUPOS
    |--------------------------------------------------------------------------
    */

    public function index(): View
    {
        $grupos = $this->grupoService->listar();

        return view('admin.academico.grupos.index', [
            'grupos' => $grupos,
            'borradores' => $grupos->where('estado', 'borrador'),
            'enFormacion' => $grupos->where('estado', 'en_formacion'),
            'activos' => $grupos->where('estado', 'activo'),
            'suspendidos' => $grupos->where('estado', 'suspendido'),
            'finalizados' => $grupos->where('estado', 'finalizado'),
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | FORMULARIO DE CREACIÓN
    |--------------------------------------------------------------------------
    */

    public function create(): View
    {
        return view(
            'admin.academico.grupos.create',
            $this->datosFormulario()
        );
    }


    /*
    |--------------------------------------------------------------------------
    | REGISTRAR GRUPO
    |--------------------------------------------------------------------------
    */

    public function store(Request $request): RedirectResponse
    {
        try {

            $grupo = $this->grupoService->crear(
                $request->only([
                    'disponibilidad_id',
                    'nombre',
                    'descripcion',
                    'nivel_espanol',
                    'dia_semana',
                    'hora_inicio',
                    'hora_fin',
                    'cupo_maximo',
                    'cupo_minimo',
                    'enlace_reunion',
                    'observaciones',
                ])
            );

        } catch (ValidationException $exception) {

            return back()
                ->withInput()
                ->withErrors($exception->errors())
                ->with(
                    'error',
                    $exception->validator->errors()->first()
                );

        }

        return redirect()
            ->route('admin.academico.grupos.show', $grupo->id)
            ->with(
                'success',
                'El grupo se creó correctamente como borrador.'
            );
    }


    /*
    |--------------------------------------------------------------------------
    | DETALLE DEL GRUPO
    |--------------------------------------------------------------------------
    */

    public function show(int $grupo): View
    {
        $registro = $this->grupoService->obtener($grupo);

        $registro->load([
            'integrantesVigentes.estudiante.user',
        ]);

        $resumen = $this->grupoService->resumen($grupo);

        return view('admin.academico.grupos.show', [
            'grupo' => $registro,
            'resumen' => $resumen,
            'configuracion' => $this->configuracionService->obtener(),
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | FORMULARIO DE EDICIÓN
    |--------------------------------------------------------------------------
    */

    public function edit(int $grupo): View|RedirectResponse
    {
        $registro = $this->grupoService->obtener($grupo);

        if ($registro->estaFinalizado()) {

            return redirect()
                ->route('admin.academico.grupos.show', $grupo)
                ->with(
                    'error',
                    'No se puede modificar un grupo finalizado.'
                );

        }

        return view(
            'admin.academico.grupos.edit',
            array_merge(
                $this->datosFormulario(),
                ['grupo' => $registro]
            )
        );
    }


    /*
    |--------------------------------------------------------------------------
    | ACTUALIZAR GRUPO
    |--------------------------------------------------------------------------
    */

    public function update(
        Request $request,
        int $grupo
    ): RedirectResponse {

        $registro = $this->grupoService->obtener($grupo);

        $campos = [
            'nombre',
            'descripcion',
            'nivel_espanol',
            'cupo_maximo',
            'cupo_minimo',
            'enlace_reunion',
            'observaciones',
        ];

        if ($registro->esBorrador()) {

            $campos = array_merge($campos, [
                'disponibilidad_id',
                'dia_semana',
                'hora_inicio',
                'hora_fin',
            ]);

        }

        try {

            $this->grupoService->actualizar(
                $grupo,
                $request->only($campos)
            );

        } catch (ValidationException $exception) {

            return back()
                ->withInput()
                ->withErrors($exception->errors())
                ->with(
                    'error',
                    $exception->validator->errors()->first()
                );

        }

        return redirect()
            ->route('admin.academico.grupos.show', $grupo)
            ->with(
                'success',
                'El grupo se actualizó correctamente.'
            );
    }


    /*
    |--------------------------------------------------------------------------
    | PASAR A FORMACIÓN
    |--------------------------------------------------------------------------
    */

    public function ponerEnFormacion(
        Request $request,
        int $grupo
    ): RedirectResponse {

        return $this->ejecutarOperacion(
            $grupo,
            fn () => $this->grupoService->ponerEnFormacion(
                $grupo,
                $request->boolean('inscripciones_abiertas', true)
            ),
            'El grupo pasó a formación correctamente.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | ACTIVAR GRUPO
    |--------------------------------------------------------------------------
    */

    public function activar(
        Request $request,
        int $grupo
    ): RedirectResponse {

        return $this->ejecutarOperacion(
            $grupo,
            fn () => $this->grupoService->activar(
                $grupo,
                (int) $request->user()->id,
                $request->boolean('inscripciones_abiertas', true)
            ),
            'El grupo se activó correctamente.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | SUSPENDER GRUPO
    |--------------------------------------------------------------------------
    */

    public function suspender(
        Request $request,
        int $grupo
    ): RedirectResponse {

        return $this->ejecutarOperacion(
            $grupo,
            fn () => $this->grupoService->suspender(
                $grupo,
                (int) $request->user()->id,
                $request->input('motivo')
            ),
            'El grupo se suspendió correctamente.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | REACTIVAR GRUPO
    |--------------------------------------------------------------------------
    */

    public function reactivar(
        Request $request,
        int $grupo
    ): RedirectResponse {

        return $this->ejecutarOperacion(
            $grupo,
            fn () => $this->grupoService->reactivar(
                $grupo,
                (int) $request->user()->id,
                $request->boolean('inscripciones_abiertas', true),
                $request->input('motivo')
            ),
            'El grupo se reactivó correctamente.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | FINALIZAR GRUPO
    |--------------------------------------------------------------------------
    */

    public function finalizar(
        Request $request,
        int $grupo
    ): RedirectResponse {

        return $this->ejecutarOperacion(
            $grupo,
            fn () => $this->grupoService->finalizar(
                $grupo,
                (int) $request->user()->id,
                $request->input('motivo')
            ),
            'El grupo se finalizó correctamente.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | ABRIR INSCRIPCIONES
    |--------------------------------------------------------------------------
    */

    public function abrirInscripciones(
        int $grupo
    ): RedirectResponse {

        return $this->ejecutarOperacion(
            $grupo,
            fn () => $this->grupoService->abrirInscripciones(
                $grupo
            ),
            'Las inscripciones se abrieron correctamente.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | CERRAR INSCRIPCIONES
    |--------------------------------------------------------------------------
    */

    public function cerrarInscripciones(
        int $grupo
    ): RedirectResponse {

        return $this->ejecutarOperacion(
            $grupo,
            fn () => $this->grupoService->cerrarInscripciones(
                $grupo
            ),
            'Las inscripciones se cerraron correctamente.'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | DATOS COMUNES DE LOS FORMULARIOS
    |--------------------------------------------------------------------------
    */

    private function datosFormulario(): array
    {
        $disponibilidades = $this->disponibilidadService
            ->listar()
            ->where('modalidad', 'grupal')
            ->values();

        return [
            'disponibilidades' => $disponibilidades,
            'configuracion' => $this->configuracionService->obtener(),
            'diasSemana' => Disponibilidad::DIAS_SEMANA,
            'nivelesEspanol' => Estudiante::NIVELES_ESPANOL,
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | EJECUTAR OPERACIONES SOBRE EL GRUPO
    |--------------------------------------------------------------------------
    */

    private function ejecutarOperacion(
        int $grupoId,
        callable $operacion,
        string $mensaje
    ): RedirectResponse {

        try {

            $operacion();

        } catch (ValidationException $exception) {

            return back()
                ->withInput()
                ->withErrors($exception->errors())
                ->with(
                    'error',
                    $exception->validator->errors()->first()
                );

        }

        return redirect()
            ->route('admin.academico.grupos.show', $grupoId)
            ->with('success', $mensaje);
    }
}