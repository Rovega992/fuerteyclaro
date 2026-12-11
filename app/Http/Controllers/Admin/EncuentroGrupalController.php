<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Encuentro;
use App\Services\Academico\EncuentroGrupalService;
use App\Services\Academico\GrupoService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class EncuentroGrupalController extends Controller
{
    public function __construct(
        private readonly EncuentroGrupalService $encuentroGrupalService,
        private readonly GrupoService $grupoService
    ) {
    }


    /*
    |--------------------------------------------------------------------------
    | ENCUENTROS DE UN GRUPO
    |--------------------------------------------------------------------------
    */

    public function index(int $grupo): View
    {
        $registro = $this->grupoService->obtener($grupo);

        $ahora = CarbonImmutable::now('UTC');

        $encuentros = Encuentro::query()
            ->where('grupo_id', $grupo)
            ->where('modalidad', 'grupal')
            ->withCount('participantesConfirmados')
            ->orderBy('inicio_at')
            ->orderBy('id')
            ->get();

        $proximos = $encuentros
            ->where('estado', 'programado')
            ->filter(
                fn (Encuentro $encuentro) =>
                    $encuentro->inicio_at->greaterThan($ahora)
            )
            ->values();

        $pendientes = $encuentros
            ->where('estado', 'programado')
            ->filter(
                fn (Encuentro $encuentro) =>
                    $encuentro->fin_at->lessThanOrEqualTo($ahora)
            )
            ->values();

        $historial = $encuentros
            ->where('estado', '!=', 'programado')
            ->sortByDesc('inicio_at')
            ->values();

        return view('admin.academico.grupos.encuentros', [

            'grupo' => $registro,

            'resumen' => $this->grupoService->resumen($grupo),

            'encuentros' => $encuentros,

            'proximos' => $proximos,

            'pendientes' => $pendientes,

            'historial' => $historial,

            'semanasPredeterminadas' =>
                EncuentroGrupalService::SEMANAS_ANTICIPACION,

            'ahora' => $ahora,

        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | GENERAR PRÓXIMOS ENCUENTROS
    |--------------------------------------------------------------------------
    */

    public function generar(
        Request $request,
        int $grupo
    ): RedirectResponse {

        try {

            $resultado = $this->encuentroGrupalService
                ->generarProximos(
                    $grupo,
                    $request->integer(
                        'semanas',
                        EncuentroGrupalService::SEMANAS_ANTICIPACION
                    )
                );

        } catch (ValidationException $exception) {

            return $this->respuestaError($exception);

        }

        return $this->respuestaGeneracion(
            $grupo,
            $resultado
        );
    }


    /*
    |--------------------------------------------------------------------------
    | GENERAR ENCUENTROS ENTRE FECHAS
    |--------------------------------------------------------------------------
    */

    public function generarEntreFechas(
        Request $request,
        int $grupo
    ): RedirectResponse {

        try {

            $resultado = $this->encuentroGrupalService
                ->generarEntreFechas(
                    $grupo,
                    $request->string('fecha_desde')->toString(),
                    $request->string('fecha_hasta')->toString()
                );

        } catch (ValidationException $exception) {

            return $this->respuestaError($exception);

        }

        return $this->respuestaGeneracion(
            $grupo,
            $resultado
        );
    }


    /*
    |--------------------------------------------------------------------------
    | GENERAR ENCUENTROS DE TODOS LOS GRUPOS ACTIVOS
    |--------------------------------------------------------------------------
    */

    public function generarTodos(
        Request $request
    ): RedirectResponse {

        try {

            $resultado = $this->encuentroGrupalService
                ->generarTodos(
                    $request->integer(
                        'semanas',
                        EncuentroGrupalService::SEMANAS_ANTICIPACION
                    )
                );

        } catch (ValidationException $exception) {

            return $this->respuestaError($exception);

        }

        $respuesta = redirect()
            ->route('admin.academico.grupos.index')
            ->with('resultado_generacion_global', $resultado);

        $mensaje = sprintf(
            'Grupos procesados: %d. Encuentros creados: %d. '
            . 'Encuentros existentes: %d. '
            . 'Participaciones incorporadas: %d.',
            $resultado['grupos_procesados'],
            $resultado['encuentros_creados'],
            $resultado['encuentros_existentes'],
            $resultado['participantes_incorporados']
        );

        if (
            $resultado['grupos_con_errores'] > 0
            || $resultado['encuentros_con_errores'] > 0
            || $resultado['encuentros_omitidos'] > 0
        ) {

            return $respuesta->with(
                'warning',
                $mensaje . ' Revisá el detalle de generación.'
            );

        }

        return $respuesta->with(
            'success',
            $mensaje
        );
    }


    /*
    |--------------------------------------------------------------------------
    | SINCRONIZAR PARTICIPANTES
    |--------------------------------------------------------------------------
    */

    public function sincronizar(
        int $grupo,
        int $encuentro
    ): RedirectResponse {

        $registro = Encuentro::query()
            ->where('grupo_id', $grupo)
            ->where('modalidad', 'grupal')
            ->findOrFail($encuentro);

        try {

            $resultado = $this->encuentroGrupalService
                ->sincronizarParticipantes($registro->id);

        } catch (ValidationException $exception) {

            return $this->respuestaError($exception);

        }

        $respuesta = redirect()
            ->route(
                'admin.academico.grupos.encuentros.index',
                $grupo
            )
            ->with('resultado_sincronizacion', $resultado);

        $mensaje = sprintf(
            'Participaciones incorporadas: %d. '
            . 'Existentes: %d. Omitidas: %d.',
            $resultado['incorporados'],
            $resultado['existentes'],
            $resultado['omitidos']
        );

        return $respuesta->with(
            $resultado['omitidos'] > 0
                ? 'warning'
                : 'success',
            $mensaje
        );
    }


    /*
    |--------------------------------------------------------------------------
    | DETALLE DE UN ENCUENTRO
    |--------------------------------------------------------------------------
    */

    public function show(
        int $grupo,
        int $encuentro
    ): View {

        $registro = $this->grupoService->obtener($grupo);

        $encuentroRegistro = Encuentro::query()
            ->where('grupo_id', $grupo)
            ->where('modalidad', 'grupal')
            ->with([
                'grupo',
                'participantesConfirmados.estudiante.user',
            ])
            ->findOrFail($encuentro);

        $participantes = $encuentroRegistro
            ->participantesConfirmados;

        return view(
            'admin.academico.grupos.encuentro',
            [

                'grupo' => $registro,

                'encuentro' => $encuentroRegistro,

                'participantes' => $participantes,

                'ahora' => CarbonImmutable::now('UTC'),

            ]
        );
    }


    /*
    |--------------------------------------------------------------------------
    | RESPUESTA DE GENERACIÓN
    |--------------------------------------------------------------------------
    */

    private function respuestaGeneracion(
        int $grupo,
        array $resultado
    ): RedirectResponse {

        $respuesta = redirect()
            ->route(
                'admin.academico.grupos.encuentros.index',
                $grupo
            )
            ->with('resultado_generacion', $resultado);

        $mensaje = sprintf(
            'Encuentros creados: %d. Existentes: %d. '
            . 'Omitidos: %d. Participaciones incorporadas: %d.',
            $resultado['creados'],
            $resultado['existentes'],
            $resultado['omitidos'],
            $resultado['participantes_incorporados']
        );

        if (
            $resultado['errores'] > 0
            || $resultado['omitidos'] > 0
        ) {

            return $respuesta->with(
                'warning',
                $mensaje . ' Revisá el detalle de generación.'
            );

        }

        return $respuesta->with(
            'success',
            $mensaje
        );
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
                collect($exception->errors())
                    ->flatten()
                    ->first()
            );
    }
}