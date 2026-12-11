<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BloqueoAgenda;
use App\Models\Disponibilidad;
use App\Services\Academico\AgendaService;
use App\Services\Academico\ConfiguracionAcademicaService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AgendaController extends Controller
{
    public function __construct(
        private readonly AgendaService $agendaService,
        private readonly ConfiguracionAcademicaService $configuracionService
    ) {
    }


    /*
    |--------------------------------------------------------------------------
    | PANTALLA PRINCIPAL
    |--------------------------------------------------------------------------
    */

    public function index(): View
    {
        $configuracion = $this->configuracionService->obtener();

        return view('admin.academico.agenda.index', [

            'configuracion' => $configuracion,

            'zonaHoraria' => $configuracion->zona_horaria,

        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | EVENTOS DEL CALENDARIO
    |--------------------------------------------------------------------------
    */

    public function eventos(Request $request): JsonResponse
    {
        $datos = $request->validate([

            'start' => ['required', 'date'],

            'end' => ['required', 'date'],

        ]);

        $zonaHoraria = $this->configuracionService->zonaHoraria();

        /*
        |--------------------------------------------------------------------------
        | PERÍODO SOLICITADO
        |--------------------------------------------------------------------------
        */

        $inicioLocal = CarbonImmutable::parse(
            substr($datos['start'], 0, 10),
            $zonaHoraria
        )->startOfDay();

        $finLocal = CarbonImmutable::parse(
            substr($datos['end'], 0, 10),
            $zonaHoraria
        )->startOfDay();

        $inicio = $inicioLocal->utc();

        $fin = $finLocal->utc();

        $ahora = CarbonImmutable::now('UTC');

        $eventos = [];


        /*
        |--------------------------------------------------------------------------
        | ENCUENTROS
        |--------------------------------------------------------------------------
        */

        $encuentros = $this->agendaService
            ->obtenerEncuentros($inicio, $fin);

        $encuentros->loadCount('participantesConfirmados');

        foreach ($encuentros as $encuentro) {

            $inicioEncuentro = CarbonImmutable::parse(
                $encuentro->inicio_at,
                'UTC'
            );

            $finEncuentro = CarbonImmutable::parse(
                $encuentro->fin_at,
                'UTC'
            );

            $esRecuperatorio = $encuentro->esRecuperatorio();

            $tipo = $esRecuperatorio
                ? 'recuperatorio'
                : $encuentro->modalidad;

            $estadoVisual = $encuentro->estado;

            if ($encuentro->estado === 'programado') {

                if ($finEncuentro->lessThanOrEqualTo($ahora)) {

                    $estadoVisual = 'pendiente_finalizacion';

                } elseif (
                    $inicioEncuentro->lessThanOrEqualTo($ahora)
                ) {

                    $estadoVisual = 'en_curso';

                }

            }

            $colores = $this->obtenerColores(
                $tipo,
                $estadoVisual
            );

            $urlDetalle = null;

            if (
                $encuentro->modalidad === 'grupal'
                && $encuentro->grupo_id
            ) {

                $urlDetalle = route(
                    'admin.academico.grupos.encuentros.show',
                    [
                        $encuentro->grupo_id,
                        $encuentro->id,
                    ]
                );

            }

            $eventos[] = [

                'id' => 'encuentro-' . $encuentro->id,

                'title' => $encuentro->titulo,

                'start' => $this->formatearFecha(
                    $inicioEncuentro,
                    $zonaHoraria
                ),

                'end' => $this->formatearFecha(
                    $finEncuentro,
                    $zonaHoraria
                ),

                'allDay' => false,

                'editable' => false,

                'backgroundColor' => $colores['fondo'],

                'borderColor' => $colores['borde'],

                'textColor' => $colores['texto'],

                'classNames' => [
                    'fc-encuentro',
                    'fc-tipo-' . $tipo,
                    'fc-estado-' . $estadoVisual,
                ],

                'extendedProps' => [

                    'tipo' => $tipo,

                    'encuentro_id' => $encuentro->id,

                    'modalidad' => $encuentro->modalidad,

                    'estado' => $encuentro->estado,

                    'estado_visual' => $estadoVisual,

                    'estado_nombre' => $this->nombreEstado(
                        $estadoVisual
                    ),

                    'grupo_id' => $encuentro->grupo_id,

                    'grupo_nombre' => $encuentro->grupo?->nombre,

                    'descripcion' => $encuentro->descripcion,

                    'duracion_minutos' => $encuentro->duracion_minutos,

                    'descanso_minutos' => $encuentro->descanso_minutos,

                    'participantes' => (int) $encuentro
                        ->participantes_confirmados_count,

                    'es_recuperatorio' => $esRecuperatorio,

                    'enlace_reunion' => $encuentro->enlace_reunion,

                    'url_detalle' => $urlDetalle,

                    'zona_horaria' => $zonaHoraria,

                ],

            ];

        }


        /*
        |--------------------------------------------------------------------------
        | BLOQUEOS DE AGENDA
        |--------------------------------------------------------------------------
        */

        $bloqueos = BloqueoAgenda::query()

            ->where('activo', true)

            ->where('inicio_at', '<', $fin)

            ->where('fin_at', '>', $inicio)

            ->orderBy('inicio_at')

            ->get();

        foreach ($bloqueos as $bloqueo) {

            $inicioBloqueo = CarbonImmutable::parse(
                $bloqueo->inicio_at,
                'UTC'
            )->setTimezone($zonaHoraria);

            $finBloqueo = CarbonImmutable::parse(
                $bloqueo->fin_at,
                'UTC'
            )->setTimezone($zonaHoraria);

            $diaCompleto =
                $inicioBloqueo->format('H:i:s') === '00:00:00'
                && $finBloqueo->format('H:i:s') === '00:00:00';

            $eventos[] = [

                'id' => 'bloqueo-' . $bloqueo->id,

                'title' => 'Bloqueo: ' . $bloqueo->motivo,

                'start' => $diaCompleto

                    ? $inicioBloqueo->toDateString()

                    : $this->formatearFecha(
                        $inicioBloqueo,
                        $zonaHoraria
                    ),

                'end' => $diaCompleto

                    ? $finBloqueo->toDateString()

                    : $this->formatearFecha(
                        $finBloqueo,
                        $zonaHoraria
                    ),

                'allDay' => $diaCompleto,

                'editable' => false,

                'backgroundColor' => '#92978E',

                'borderColor' => '#74796F',

                'textColor' => '#FFFFFF',

                'classNames' => [
                    'fc-bloqueo-agenda',
                ],

                'extendedProps' => [

                    'tipo' => 'bloqueo',

                    'bloqueo_id' => $bloqueo->id,

                    'motivo' => $bloqueo->motivo,

                    'observaciones' => $bloqueo->observaciones,

                    'zona_horaria' => $zonaHoraria,

                    'url_detalle' => route(
                        'admin.academico.bloqueos.index'
                    ),

                ],

            ];

        }


        /*
        |--------------------------------------------------------------------------
        | DISPONIBILIDADES SEMANALES
        |--------------------------------------------------------------------------
        */

        $disponibilidades = Disponibilidad::query()

            ->activas()

            ->orderBy('dia_semana')

            ->orderBy('hora_inicio')

            ->get()

            ->groupBy('dia_semana');

        $fecha = $inicioLocal;

        while ($fecha->lessThan($finLocal)) {

            $disponibilidadesDia = $disponibilidades->get(
                $fecha->dayOfWeekIso,
                collect()
            );

            foreach ($disponibilidadesDia as $disponibilidad) {

                $inicioDisponibilidad = CarbonImmutable::parse(

                    $fecha->toDateString()
                        . ' '
                        . $disponibilidad->hora_inicio,

                    $zonaHoraria

                );

                $finDisponibilidad = CarbonImmutable::parse(

                    $fecha->toDateString()
                        . ' '
                        . $disponibilidad->hora_fin,

                    $zonaHoraria

                );

                $esIndividual =
                    $disponibilidad->modalidad === 'individual';

                $eventos[] = [

                    'id' => 'disponibilidad-'
                        . $disponibilidad->id
                        . '-'
                        . $fecha->toDateString(),

                    'title' => $esIndividual

                        ? 'Disponibilidad individual'

                        : 'Disponibilidad grupal',

                    'start' => $this->formatearFecha(
                        $inicioDisponibilidad,
                        $zonaHoraria
                    ),

                    'end' => $this->formatearFecha(
                        $finDisponibilidad,
                        $zonaHoraria
                    ),

                    'allDay' => false,

                    'display' => 'background',

                    'editable' => false,

                    'backgroundColor' => $esIndividual

                        ? '#D5BFA5'

                        : '#A8BBA6',

                    'classNames' => [

                        'fc-disponibilidad',

                        'fc-disponibilidad-'
                            . $disponibilidad->modalidad,

                    ],

                    'extendedProps' => [

                        'tipo' => 'disponibilidad',

                        'disponibilidad_id' => $disponibilidad->id,

                        'modalidad' => $disponibilidad->modalidad,

                        'zona_horaria' => $zonaHoraria,

                    ],

                ];

            }

            $fecha = $fecha->addDay();

        }


        return response()->json($eventos);

    }


    /*
    |--------------------------------------------------------------------------
    | FORMATEAR FECHAS PARA EL CALENDARIO
    |--------------------------------------------------------------------------
    */

    private function formatearFecha(
        CarbonImmutable $fecha,
        string $zonaHoraria
    ): string {

        return $fecha

            ->setTimezone($zonaHoraria)

            ->format('Y-m-d\TH:i:s');

    }


    /*
    |--------------------------------------------------------------------------
    | NOMBRES DE ESTADOS
    |--------------------------------------------------------------------------
    */

    private function nombreEstado(string $estado): string
    {
        return match ($estado) {

            'programado' => 'Programado',

            'en_curso' => 'En curso',

            'pendiente_finalizacion' => 'Pendiente de finalización',

            'realizado' => 'Realizado',

            'cancelado' => 'Cancelado',

            'reprogramado' => 'Reprogramado',

            'no_realizado' => 'No realizado',

            default => ucfirst(
                str_replace('_', ' ', $estado)
            ),

        };
    }


    /*
    |--------------------------------------------------------------------------
    | COLORES DE LOS ENCUENTROS
    |--------------------------------------------------------------------------
    */

    private function obtenerColores(
        string $tipo,
        string $estado
    ): array {

        $fondo = match ($tipo) {

            'individual' => '#A66F50',

            'grupal' => '#65866B',

            'recuperatorio' => '#64849A',

            default => '#704735',

        };

        $borde = $fondo;

        $texto = '#FFFFFF';

        switch ($estado) {

            case 'realizado':

                $fondo = '#E1EBE0';

                $borde = '#65866B';

                $texto = '#343D32';

                break;

            case 'cancelado':

                $fondo = '#F3DFDA';

                $borde = '#B85C50';

                $texto = '#963F35';

                break;

            case 'reprogramado':

                $fondo = '#E2EAF0';

                $borde = '#64849A';

                $texto = '#405E70';

                break;

            case 'no_realizado':

                $fondo = '#F3E7CE';

                $borde = '#C69B52';

                $texto = '#80602D';

                break;

            case 'pendiente_finalizacion':

                $borde = '#C69B52';

                break;

            case 'en_curso':

                $borde = '#343D32';

                break;

        }

        return [

            'fondo' => $fondo,

            'borde' => $borde,

            'texto' => $texto,

        ];

    }

}