<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Estudiante;
use App\Services\Academico\GrupoService;
use App\Services\Academico\GrupoEstudianteService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;

class GrupoEstudianteController extends Controller
{
    public function __construct(
        private readonly GrupoService $grupoService,
        private readonly GrupoEstudianteService $grupoEstudianteService
    ) {
    }


    /*
    |--------------------------------------------------------------------------
    | ADMINISTRACIÓN DE INTEGRANTES
    |--------------------------------------------------------------------------
    */

    public function index(int $grupo): View
    {
        $registro = $this->grupoService->obtener($grupo);

        $integrantes = $this->grupoEstudianteService
            ->obtenerIntegrantes($grupo, false);

        $vigentes = $integrantes->whereIn('estado', [
            'activo',
            'en_gracia',
        ]);

        $historial = $integrantes
            ->where('estado', 'finalizado');

        $gruposDisponibles = $this->grupoService
            ->listar()
            ->filter(function ($destino) use ($grupo) {

                return $destino->id !== $grupo
                    && in_array($destino->estado, [
                        'activo',
                        'en_formacion',
                    ], true)
                    && $destino->integrantes_vigentes_count
                        < $destino->cupo_maximo;

            })
            ->values();

        return view('admin.academico.grupos.integrantes', [
            'grupo' => $registro,
            'resumen' => $this->grupoService->resumen($grupo),
            'integrantes' => $integrantes,
            'vigentes' => $vigentes,
            'historial' => $historial,
            'gruposDisponibles' => $gruposDisponibles,
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | FORMULARIO DE INCORPORACIÓN
    |--------------------------------------------------------------------------
    */

    public function create(int $grupo): View|RedirectResponse
    {
        $registro = $this->grupoService->obtener($grupo);

        if (
            !$registro->estaActivo()
            && !$registro->estaEnFormacion()
        ) {

            return redirect()
                ->route(
                    'admin.academico.grupos.integrantes.index',
                    $grupo
                )
                ->with(
                    'error',
                    'Solo pueden incorporarse estudiantes a grupos activos o en formación.'
                );

        }

        if (!$registro->tieneCupoDisponible()) {

            return redirect()
                ->route(
                    'admin.academico.grupos.integrantes.index',
                    $grupo
                )
                ->with(
                    'error',
                    'El grupo no tiene lugares disponibles.'
                );

        }

        $estudiantes = Estudiante::query()
            ->with('user')
            ->get()
            ->filter(function (Estudiante $estudiante) {

                return $estudiante->tieneAccesoAcademico()
                    && $estudiante->tieneMembresiaVigente()
                    && !$this->grupoEstudianteService
                        ->tieneGrupoAsignado($estudiante->id);

            })
            ->sortBy(
                fn (Estudiante $estudiante) =>
                    mb_strtolower($estudiante->user?->name ?? '')
            )
            ->values();

        return view(
            'admin.academico.grupos.incorporar',
            [
                'grupo' => $registro,
                'estudiantes' => $estudiantes,
                'resumen' => $this->grupoService->resumen($grupo),
            ]
        );
    }


    /*
    |--------------------------------------------------------------------------
    | INCORPORAR ESTUDIANTE
    |--------------------------------------------------------------------------
    */

    public function store(
        Request $request,
        int $grupo
    ): RedirectResponse {

        try {

            $this->grupoEstudianteService
                ->asignarAdministrativamente(
                    $request->integer('estudiante_id'),
                    $grupo,
                    (int) $request->user()->id,
                    $request->input('observaciones')
                );

        } catch (ValidationException $exception) {

            return $this->respuestaError($exception);

        }

        return redirect()
            ->route(
                'admin.academico.grupos.integrantes.index',
                $grupo
            )
            ->with(
                'success',
                'El estudiante se incorporó correctamente al grupo.'
            );
    }


    /*
    |--------------------------------------------------------------------------
    | CAMBIAR ESTUDIANTE DE GRUPO
    |--------------------------------------------------------------------------
    */

    public function cambiar(
        Request $request,
        int $grupo,
        int $estudiante
    ): RedirectResponse {

        try {

            $pertenencia = DB::transaction(function () use (
                $request,
                $grupo,
                $estudiante
            ) {

                $this->comprobarPertenencia(
                    $grupo,
                    $estudiante
                );

                return $this->grupoEstudianteService
                    ->cambiarGrupo(
                        $estudiante,
                        $request->integer('nuevo_grupo_id'),
                        (int) $request->user()->id,
                        $request->input('observaciones')
                    );

            }, 3);

        } catch (ValidationException $exception) {

            return $this->respuestaError($exception);

        }

        return redirect()
            ->route(
                'admin.academico.grupos.integrantes.index',
                $pertenencia->grupo_id
            )
            ->with(
                'success',
                'El estudiante cambió de grupo correctamente.'
            );
    }


    /*
    |--------------------------------------------------------------------------
    | DESVINCULAR ESTUDIANTE
    |--------------------------------------------------------------------------
    */

    public function desvincular(
        Request $request,
        int $grupo,
        int $estudiante
    ): RedirectResponse {

        try {

            DB::transaction(function () use (
                $request,
                $grupo,
                $estudiante
            ) {

                $this->comprobarPertenencia(
                    $grupo,
                    $estudiante
                );

                $this->grupoEstudianteService
                    ->desvincular(
                        $estudiante,
                        (int) $request->user()->id,
                        $request->input('observaciones')
                    );

            }, 3);

        } catch (ValidationException $exception) {

            return $this->respuestaError($exception);

        }

        return redirect()
            ->route(
                'admin.academico.grupos.integrantes.index',
                $grupo
            )
            ->with(
                'success',
                'El estudiante se desvinculó correctamente del grupo.'
            );
    }


    /*
    |--------------------------------------------------------------------------
    | HISTORIAL GRUPAL DEL ESTUDIANTE
    |--------------------------------------------------------------------------
    */

    public function historial(int $estudiante): View
    {
        $registro = Estudiante::query()
            ->with('user')
            ->findOrFail($estudiante);

        return view(
            'admin.academico.grupos.historial-estudiante',
            [
                'estudiante' => $registro,

                'historial' => $this->grupoEstudianteService
                    ->obtenerHistorial($estudiante),

                'resumen' => $this->grupoEstudianteService
                    ->resumenEstudiante($estudiante),
            ]
        );
    }


    /*
    |--------------------------------------------------------------------------
    | COMPROBAR PERTENENCIA AL GRUPO
    |--------------------------------------------------------------------------
    */

    private function comprobarPertenencia(
        int $grupo,
        int $estudiante
    ): void {

        \App\Models\ConfiguracionAcademica::query()
            ->lockForUpdate()
            ->findOrFail(
                \App\Models\ConfiguracionAcademica::CONFIGURACION_ID
            );

        if (
            !$this->grupoEstudianteService
                ->perteneceAlGrupo($estudiante, $grupo)
        ) {

            throw ValidationException::withMessages([
                'estudiante' =>
                    'El estudiante ya no pertenece al grupo seleccionado.',
            ]);

        }
    }


    /*
    |--------------------------------------------------------------------------
    | RESPUESTA DE ERROR
    |--------------------------------------------------------------------------
    */

    private function respuestaError(
        ValidationException $exception
    ): RedirectResponse {

        return back()
            ->withInput()
            ->withErrors($exception->errors())
            ->with(
                'error',
                $exception->validator->errors()->first()
            );
    }
}