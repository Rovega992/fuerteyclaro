<?php

namespace App\Services\Academico;

use App\Models\CreditoClase;
use App\Models\Encuentro;
use App\Models\EncuentroEstudiante;
use App\Models\Estudiante;
use App\Models\MovimientoCredito;
use App\Models\Pago;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ReservaIndividualService
{
    public function __construct(
        private readonly ConfiguracionAcademicaService $configuracion,
        private readonly AgendaService $agenda,
        private readonly EncuentroService $encuentros,
        private readonly EncuentroEstudianteService $participantes,
        private readonly CreditoClaseService $creditos,
    ) {
    }


    /*
    |--------------------------------------------------------------------------
    | CONSULTAR OPCIONES DE RESERVA
    |--------------------------------------------------------------------------
    */

    public function obtenerOpciones(int $estudianteId): array
    {
        $estudiante = Estudiante::query()
            ->findOrFail($estudianteId);

        $resumen = $this->creditos
            ->resumenEstudiante($estudianteId);

        $ahora = CarbonImmutable::now('UTC');

        $fechaLimite = $this->calcularFechaLimite($ahora);

        $zonaHoraria = $this->configuracion
            ->zonaHoraria();

        $cantidadDisponibles = $this->obtenerCreditosUtilizables(
            $estudianteId
        )->count();

        return [
            'estudiante_id' => $estudiante->id,

            'tiene_acceso_academico' => $estudiante
                ->tieneAccesoAcademico(),

            'puede_reservar' => $estudiante
                ->tieneAccesoAcademico()
                && $cantidadDisponibles > 0,

            'creditos_disponibles' => $cantidadDisponibles,

            'resumen_creditos' => $resumen,

            'anticipacion_maxima_dias' => $this->configuracion
                ->reservaAnticipacionMaximaDias(),

            'fecha_desde' => $ahora
                ->setTimezone($zonaHoraria)
                ->toDateString(),

            'fecha_hasta' => $fechaLimite
                ->setTimezone($zonaHoraria)
                ->toDateString(),

            'limite_reserva_at' => $fechaLimite,

            'zona_horaria' => $zonaHoraria,
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | CONSULTAR HORARIOS DISPONIBLES
    |--------------------------------------------------------------------------
    */

    public function obtenerHorariosDisponibles(
        int $estudianteId,
        string $fecha
    ): array {

        $estudiante = Estudiante::query()
            ->findOrFail($estudianteId);

        $this->validarAccesoEstudiante($estudiante);

        $this->validarFechaConsulta($fecha);

        if (
            $this->obtenerCreditosUtilizables(
                $estudianteId
            )->isEmpty()
        ) {

            return [];
        }

        $ahora = CarbonImmutable::now('UTC');

        $fechaLimite = $this->calcularFechaLimite($ahora);

        $horarios = $this->agenda
            ->obtenerHorariosIndividuales($fecha);

        return collect($horarios)
            ->filter(function ($horario) use (
                $ahora,
                $fechaLimite
            ) {

                $inicio = $this->normalizarFecha(
                    $horario['inicio_at']
                );

                return $inicio->gt($ahora)
                    && $inicio->lte($fechaLimite);

            })
            ->values()
            ->all();
    }


    /*
    |--------------------------------------------------------------------------
    | RESERVAR ENCUENTRO INDIVIDUAL
    |--------------------------------------------------------------------------
    */

    public function reservar(
        int $estudianteId,
        CarbonInterface|string $inicioAt
    ): array {

        return DB::transaction(function () use (
            $estudianteId,
            $inicioAt
        ) {

            /*
            |--------------------------------------------------------------------------
            | BLOQUEO GENERAL DE AGENDA
            |--------------------------------------------------------------------------
            */

            $this->agenda->bloquearAgenda();


            /*
            |--------------------------------------------------------------------------
            | VALIDACIÓN DEL ESTUDIANTE
            |--------------------------------------------------------------------------
            */

            $estudiante = Estudiante::query()
                ->lockForUpdate()
                ->findOrFail($estudianteId);

            $this->validarAccesoEstudiante($estudiante);


            /*
            |--------------------------------------------------------------------------
            | NORMALIZACIÓN DEL HORARIO
            |--------------------------------------------------------------------------
            */

            $inicio = $this->normalizarFecha($inicioAt);


            /*
            |--------------------------------------------------------------------------
            | CONTROL DE RESERVAS REPETIDAS
            |--------------------------------------------------------------------------
            */

            $reservaExistente = $this->obtenerReservaExistente(
                $estudiante->id,
                $inicio
            );

            if ($reservaExistente !== null) {

                return $reservaExistente;
            }


            /*
            |--------------------------------------------------------------------------
            | VALIDACIÓN TEMPORAL
            |--------------------------------------------------------------------------
            */

            $ahora = CarbonImmutable::now('UTC')
                ->setMicrosecond(0);

            $this->validarAnticipacion(
                $inicio,
                $ahora
            );


            /*
            |--------------------------------------------------------------------------
            | VALIDACIÓN DEL HORARIO SELECCIONADO
            |--------------------------------------------------------------------------
            */

            $this->validarHorarioSeleccionado($inicio);


            /*
            |--------------------------------------------------------------------------
            | SELECCIÓN Y BLOQUEO DEL CRÉDITO
            |--------------------------------------------------------------------------
            */

            $credito = $this->seleccionarCredito(
                $estudiante->id
            );


            /*
            |--------------------------------------------------------------------------
            | CREACIÓN DEL ENCUENTRO
            |--------------------------------------------------------------------------
            */

            $encuentro = $this->encuentros
                ->crearIndividual([
                    'inicio_at' => $inicio,

                    'titulo' => 'Encuentro individual',

                    'descripcion' => null,

                    'origen' => 'reserva_estudiante',

                    'enlace_reunion' => null,

                    'observaciones' => null,
                ]);


            /*
            |--------------------------------------------------------------------------
            | INCORPORACIÓN DEL ESTUDIANTE
            |--------------------------------------------------------------------------
            */

            $participacion = $this->participantes
                ->incorporarIndividual(
                    $encuentro->id,
                    $estudiante->id,
                    'reserva_estudiante'
                );


            /*
            |--------------------------------------------------------------------------
            | VERIFICACIÓN FINAL DE VIGENCIA
            |--------------------------------------------------------------------------
            */

            $fechaReserva = CarbonImmutable::now('UTC')
                ->setMicrosecond(0);

            if (
                !$credito->estaDisponible()
                || $credito->tieneEncuentroAsignado()
                || $credito->vence_at->lte($fechaReserva)
            ) {

                throw ValidationException::withMessages([
                    'credito' =>
                        'El crédito seleccionado ya no se encuentra disponible.',
                ]);
            }

            $this->validarAnticipacion(
                $inicio,
                $fechaReserva
            );


            /*
            |--------------------------------------------------------------------------
            | RESERVAR CRÉDITO
            |--------------------------------------------------------------------------
            */

            $estadoAnterior = $credito->estado;

            $credito->estado = CreditoClase::ESTADO_RESERVADO;

            $credito->encuentro_id = $encuentro->id;

            $credito->reservado_at = $fechaReserva;

            $credito->save();


            /*
            |--------------------------------------------------------------------------
            | REGISTRAR MOVIMIENTO
            |--------------------------------------------------------------------------
            */

            $this->registrarMovimientoReserva(
                $credito,
                $encuentro,
                $estudiante,
                $estadoAnterior,
                $fechaReserva
            );


            /*
            |--------------------------------------------------------------------------
            | RESULTADO
            |--------------------------------------------------------------------------
            */

            return $this->prepararResultado(
                $credito->refresh(),
                $encuentro->refresh(),
                $participacion->refresh(),
                false
            );

        }, 3);
    }


    /*
    |--------------------------------------------------------------------------
    | CONSULTAR RESERVAS DEL ESTUDIANTE
    |--------------------------------------------------------------------------
    */

    public function obtenerReservas(
        int $estudianteId
    ): Collection {

        Estudiante::query()
            ->findOrFail($estudianteId);

        return CreditoClase::query()
            ->delEstudiante($estudianteId)
            ->reservados()
            ->whereNotNull('encuentro_id')
            ->with([
                'encuentro',
                'ordenItem',
            ])
            ->orderByDesc('reservado_at')
            ->orderByDesc('id')
            ->get();
    }


    public function obtenerProximasReservas(
        int $estudianteId
    ): Collection {

        Estudiante::query()
            ->findOrFail($estudianteId);

        return CreditoClase::query()
            ->delEstudiante($estudianteId)
            ->reservados()
            ->whereHas('encuentro', function ($query) {

                $query
                    ->where('modalidad', 'individual')
                    ->where('estado', 'programado')
                    ->where('inicio_at', '>', now('UTC'));

            })
            ->with([
                'encuentro',
                'ordenItem',
            ])
            ->get()
            ->sortBy(
                fn (CreditoClase $credito) =>
                    $credito->encuentro->inicio_at
            )
            ->values();
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDAR ACCESO ACADÉMICO
    |--------------------------------------------------------------------------
    */

    private function validarAccesoEstudiante(
        Estudiante $estudiante
    ): void {

        if (!$estudiante->tieneAccesoAcademico()) {

            throw ValidationException::withMessages([
                'estudiante' =>
                    'El estudiante no posee acceso académico habilitado.',
            ]);
        }
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDAR FECHA DE CONSULTA
    |--------------------------------------------------------------------------
    */

    private function validarFechaConsulta(
        string $fecha
    ): void {

        Validator::make(
            ['fecha' => $fecha],
            [
                'fecha' => [
                    'required',
                    'date_format:Y-m-d',
                ],
            ]
        )->validate();

        $zonaHoraria = $this->configuracion
            ->zonaHoraria();

        $ahora = CarbonImmutable::now('UTC');

        $hoy = $ahora
            ->setTimezone($zonaHoraria)
            ->toDateString();

        $fechaMaxima = $this->calcularFechaLimite($ahora)
            ->setTimezone($zonaHoraria)
            ->toDateString();

        if ($fecha < $hoy || $fecha > $fechaMaxima) {

            throw ValidationException::withMessages([
                'fecha' =>
                    'La fecha seleccionada se encuentra fuera del período permitido para realizar reservas.',
            ]);
        }
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDAR ANTICIPACIÓN
    |--------------------------------------------------------------------------
    */

    private function validarAnticipacion(
        CarbonImmutable $inicio,
        CarbonImmutable $ahora
    ): void {

        if ($inicio->lte($ahora)) {

            throw ValidationException::withMessages([
                'inicio_at' =>
                    'No se pueden reservar encuentros en fechas u horarios pasados.',
            ]);
        }

        $fechaLimite = $this->calcularFechaLimite($ahora);

        if ($inicio->gt($fechaLimite)) {

            $dias = $this->configuracion
                ->reservaAnticipacionMaximaDias();

            throw ValidationException::withMessages([
                'inicio_at' =>
                    "Las reservas individuales pueden realizarse con una anticipación máxima de {$dias} días.",
            ]);
        }
    }


    /*
    |--------------------------------------------------------------------------
    | CALCULAR FECHA LÍMITE
    |--------------------------------------------------------------------------
    */

    private function calcularFechaLimite(
        CarbonImmutable $ahora
    ): CarbonImmutable {

        return $ahora
            ->utc()
            ->addDays(
                $this->configuracion
                    ->reservaAnticipacionMaximaDias()
            );
    }


    /*
    |--------------------------------------------------------------------------
    | NORMALIZAR FECHA
    |--------------------------------------------------------------------------
    */

    private function normalizarFecha(
        CarbonInterface|string $fecha
    ): CarbonImmutable {

        if ($fecha instanceof CarbonInterface) {

            return CarbonImmutable::instance($fecha)
                ->utc()
                ->setMicrosecond(0);
        }

        return CarbonImmutable::instance(
            $this->agenda->interpretarFechaLocal($fecha)
        )
            ->utc()
            ->setMicrosecond(0);
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDAR HORARIO SELECCIONADO
    |--------------------------------------------------------------------------
    */

    private function validarHorarioSeleccionado(
        CarbonImmutable $inicio
    ): void {

        $zonaHoraria = $this->configuracion
            ->zonaHoraria();

        $fechaLocal = $inicio
            ->setTimezone($zonaHoraria)
            ->toDateString();

        $horarios = $this->agenda
            ->obtenerHorariosIndividuales($fechaLocal);

        $disponible = collect($horarios)
            ->contains(function ($horario) use ($inicio) {

                return $this->normalizarFecha(
                    $horario['inicio_at']
                )->equalTo($inicio);

            });

        if (!$disponible) {

            throw ValidationException::withMessages([
                'inicio_at' =>
                    'El horario seleccionado ya no se encuentra disponible.',
            ]);
        }
    }


    /*
    |--------------------------------------------------------------------------
    | CONSULTAR CRÉDITOS UTILIZABLES
    |--------------------------------------------------------------------------
    */

    private function obtenerCreditosUtilizables(
        int $estudianteId
    ): Collection {

        return $this->creditos
            ->obtenerDisponibles($estudianteId)
            ->filter(function (CreditoClase $credito) {

                return $credito->pago !== null

                    && $credito->pago
                        ->puedeGenerarCreditosIndividuales();

            })
            ->values();
    }


    /*
    |--------------------------------------------------------------------------
    | SELECCIONAR CRÉDITO
    |--------------------------------------------------------------------------
    */

    private function seleccionarCredito(
        int $estudianteId
    ): CreditoClase {

        $candidatos = CreditoClase::query()
            ->delEstudiante($estudianteId)
            ->disponiblesVigentes()
            ->porVencimiento()
            ->get();

        foreach ($candidatos as $candidato) {

            /*
            |--------------------------------------------------------------------------
            | VALIDAR Y BLOQUEAR PAGO DE ORIGEN
            |--------------------------------------------------------------------------
            */

            $pago = Pago::query()
                ->lockForUpdate()
                ->findOrFail($candidato->pago_id);

            if (!$pago->puedeGenerarCreditosIndividuales()) {

                continue;
            }


            /*
            |--------------------------------------------------------------------------
            | BLOQUEAR CRÉDITO
            |--------------------------------------------------------------------------
            */

            $credito = CreditoClase::query()
                ->lockForUpdate()
                ->findOrFail($candidato->id);

            if (
                (int) $credito->estudiante_id !== $estudianteId
                || (int) $credito->pago_id !== (int) $pago->id
                || !$credito->puedeReservarse()
            ) {

                continue;
            }

            return $credito;
        }

        throw ValidationException::withMessages([
            'credito' =>
                'El estudiante no posee créditos individuales disponibles y vigentes.',
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | CONTROL DE RESERVAS EXISTENTES
    |--------------------------------------------------------------------------
    */

    private function obtenerReservaExistente(
        int $estudianteId,
        CarbonImmutable $inicio
    ): ?array {

        $credito = CreditoClase::query()
            ->delEstudiante($estudianteId)
            ->reservados()
            ->whereHas('encuentro', function ($query) use (
                $inicio
            ) {

                $query
                    ->where('modalidad', 'individual')
                    ->where('estado', 'programado')
                    ->where('inicio_at', $inicio);

            })
            ->lockForUpdate()
            ->first();

        if ($credito === null) {

            return null;
        }

        $encuentro = Encuentro::query()
            ->lockForUpdate()
            ->findOrFail($credito->encuentro_id);

        $participacion = EncuentroEstudiante::query()
            ->where('encuentro_id', $encuentro->id)
            ->where('estudiante_id', $estudianteId)
            ->where('estado', 'confirmado')
            ->lockForUpdate()
            ->first();

        if ($participacion === null) {

            throw ValidationException::withMessages([
                'reserva' =>
                    'Se detectó una inconsistencia en la reserva existente.',
            ]);
        }

        $movimiento = MovimientoCredito::query()
            ->delCredito($credito->id)
            ->reservas()
            ->where(
                'clave_idempotencia',
                $this->claveReserva(
                    $credito->id,
                    $encuentro->id
                )
            )
            ->first();

        if ($movimiento === null) {

            throw ValidationException::withMessages([
                'reserva' =>
                    'La reserva existente no posee su correspondiente movimiento histórico.',
            ]);
        }

        return $this->prepararResultado(
            $credito,
            $encuentro,
            $participacion,
            true
        );
    }


    /*
    |--------------------------------------------------------------------------
    | REGISTRAR MOVIMIENTO DE RESERVA
    |--------------------------------------------------------------------------
    */

    private function registrarMovimientoReserva(
        CreditoClase $credito,
        Encuentro $encuentro,
        Estudiante $estudiante,
        string $estadoAnterior,
        CarbonImmutable $fecha
    ): MovimientoCredito {

        return MovimientoCredito::create([
            'credito_clase_id' => $credito->id,

            'tipo' => MovimientoCredito::TIPO_RESERVA,

            'estado_anterior' => $estadoAnterior,

            'estado_nuevo' => CreditoClase::ESTADO_RESERVADO,

            'encuentro_anterior_id' => null,

            'encuentro_nuevo_id' => $encuentro->id,

            'vencimiento_anterior_at' => $credito->vence_at,

            'vencimiento_nuevo_at' => $credito->vence_at,

            'pago_reembolso_id' => null,

            'origen' => MovimientoCredito::ORIGEN_ESTUDIANTE,

            'usuario_id' => $estudiante->user_id,

            'motivo' => 'Reserva de encuentro individual.',

            'observaciones' => null,

            'clave_idempotencia' => $this->claveReserva(
                $credito->id,
                $encuentro->id
            ),

            'fecha_at' => $fecha,
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | CLAVE DE IDEMPOTENCIA
    |--------------------------------------------------------------------------
    */

    private function claveReserva(
        int $creditoId,
        int $encuentroId
    ): string {

        return sprintf(
            'credito:%d:encuentro:%d:reserva',
            $creditoId,
            $encuentroId
        );
    }


    /*
    |--------------------------------------------------------------------------
    | PREPARAR RESULTADO
    |--------------------------------------------------------------------------
    */

    private function prepararResultado(
        CreditoClase $credito,
        Encuentro $encuentro,
        EncuentroEstudiante $participacion,
        bool $existente
    ): array {

        $zonaHoraria = $this->configuracion
            ->zonaHoraria();

        return [
            'reserva_confirmada' => true,

            'reserva_existente' => $existente,

            'estudiante_id' => $credito->estudiante_id,

            'credito_id' => $credito->id,

            'credito_uuid' => $credito->uuid,

            'credito_estado' => $credito->estado,

            'encuentro_id' => $encuentro->id,

            'encuentro_uuid' => $encuentro->uuid,

            'participacion_id' => $participacion->id,

            'participacion_estado' => $participacion->estado,

            'inicio_at' => $encuentro->inicio_at,

            'fin_at' => $encuentro->fin_at,

            'fecha_local' => $encuentro->inicio_at
                ->copy()
                ->setTimezone($zonaHoraria)
                ->toDateString(),

            'hora_inicio_local' => $encuentro->inicio_at
                ->copy()
                ->setTimezone($zonaHoraria)
                ->format('H:i'),

            'hora_fin_local' => $encuentro->fin_at
                ->copy()
                ->setTimezone($zonaHoraria)
                ->format('H:i'),

            'zona_horaria' => $zonaHoraria,

            'duracion_minutos' => $encuentro->duracion_minutos,

            'reservado_at' => $credito->reservado_at,

            'credito_vence_at' => $credito->vence_at,

            'creditos_disponibles' => $this
                ->obtenerCreditosUtilizables(
                    $credito->estudiante_id
                )
                ->count(),
        ];
    }
}