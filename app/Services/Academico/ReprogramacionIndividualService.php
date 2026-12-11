<?php

namespace App\Services\Academico;

use App\Models\CreditoClase;
use App\Models\Encuentro;
use App\Models\EncuentroEstudiante;
use App\Models\Estudiante;
use App\Models\MovimientoCredito;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ReprogramacionIndividualService
{
    public function __construct(
        private readonly ConfiguracionAcademicaService $configuracion,
        private readonly AgendaService $agenda,
        private readonly EncuentroService $encuentros,
        private readonly EncuentroEstudianteService $participantes,
    ) {
    }


    /*
    |--------------------------------------------------------------------------
    | CONSULTAR CONDICIONES DE REPROGRAMACIÓN
    |--------------------------------------------------------------------------
    */

    public function consultarCondiciones(
        int $encuentroId,
        int $usuarioId
    ): array {

        $contexto = $this->obtenerContexto(
            $encuentroId,
            $usuarioId
        );

        $ahora = CarbonImmutable::now('UTC')
            ->setMicrosecond(0);

        return $this->calcularCondiciones(
            $contexto['encuentro'],
            $contexto['credito'],
            $contexto['origen'],
            $ahora
        );
    }


    /*
    |--------------------------------------------------------------------------
    | OBTENER HORARIOS DISPONIBLES
    |--------------------------------------------------------------------------
    */

    public function obtenerHorariosDisponibles(
        int $encuentroId,
        int $usuarioId,
        string $fecha
    ): array {

        Validator::make(
            ['fecha' => $fecha],
            [
                'fecha' => [
                    'required',
                    'date_format:Y-m-d',
                ],
            ]
        )->validate();

        $contexto = $this->obtenerContexto(
            $encuentroId,
            $usuarioId
        );

        $ahora = CarbonImmutable::now('UTC')
            ->setMicrosecond(0);

        $condiciones = $this->calcularCondiciones(
            $contexto['encuentro'],
            $contexto['credito'],
            $contexto['origen'],
            $ahora
        );

        $this->validarCondiciones($condiciones);

        $zonaHoraria = $this->configuracion
            ->zonaHoraria();

        $fechaDesde = $ahora
            ->setTimezone($zonaHoraria)
            ->toDateString();

        $fechaHasta = $condiciones['limite_reserva_at']
            ->setTimezone($zonaHoraria)
            ->toDateString();

        if (
            $fecha < $fechaDesde
            || $fecha > $fechaHasta
        ) {

            throw ValidationException::withMessages([
                'fecha' =>
                    'La fecha seleccionada se encuentra fuera del período permitido.',
            ]);
        }

        $horarios = $this->agenda
            ->obtenerHorariosIndividuales($fecha);

        return collect($horarios)
            ->filter(function ($horario) use (
                $ahora,
                $condiciones,
                $contexto
            ) {

                $inicio = CarbonImmutable::instance(
                    $horario['inicio_at']
                )->utc();

                return $inicio->gt($ahora)
                    && $inicio->lte(
                        $condiciones['limite_reserva_at']
                    )
                    && !$inicio->equalTo(
                        $contexto['encuentro']->inicio_at
                    );

            })
            ->values()
            ->all();
    }


    /*
    |--------------------------------------------------------------------------
    | REPROGRAMAR ENCUENTRO INDIVIDUAL
    |--------------------------------------------------------------------------
    */

    public function reprogramar(
        int $encuentroId,
        int $usuarioId,
        CarbonInterface|string $nuevoInicioAt,
        ?string $motivo = null
    ): array {

        Validator::make(
            ['motivo' => $motivo],
            [
                'motivo' => [
                    'nullable',
                    'string',
                    'max:2000',
                ],
            ]
        )->validate();

        return DB::transaction(function () use (
            $encuentroId,
            $usuarioId,
            $nuevoInicioAt,
            $motivo
        ) {

            /*
            |--------------------------------------------------------------------------
            | BLOQUEAR AGENDA
            |--------------------------------------------------------------------------
            */

            $this->agenda->bloquearAgenda();


            /*
            |--------------------------------------------------------------------------
            | OBTENER ENCUENTRO ORIGINAL
            |--------------------------------------------------------------------------
            */

            $encuentroOriginal = Encuentro::query()
                ->lockForUpdate()
                ->findOrFail($encuentroId);

            $usuario = User::query()
                ->findOrFail($usuarioId);

            if (
                $encuentroOriginal->modalidad !== 'individual'
                || $encuentroOriginal->grupo_id !== null
            ) {

                throw ValidationException::withMessages([
                    'encuentro' =>
                        'El encuentro seleccionado no es individual.',
                ]);
            }

            $nuevoInicio = $this->normalizarInicio(
                $nuevoInicioAt
            );


            /*
            |--------------------------------------------------------------------------
            | CONTROL DE REPROGRAMACIONES REPETIDAS
            |--------------------------------------------------------------------------
            */

            if (
                $encuentroOriginal->estado === 'reprogramado'
            ) {

                return $this->obtenerReprogramacionExistente(
                    $encuentroOriginal,
                    $usuario,
                    $nuevoInicio
                );
            }


            /*
            |--------------------------------------------------------------------------
            | OBTENER CONTEXTO Y BLOQUEAR REGISTROS
            |--------------------------------------------------------------------------
            */

            $contexto = $this->obtenerContexto(
                $encuentroId,
                $usuarioId,
                true
            );

            $encuentroOriginal = $contexto['encuentro'];

            $credito = $contexto['credito'];

            $estudiante = $contexto['estudiante'];

            $participacionOriginal =
                $contexto['participacion'];

            $origen = $contexto['origen'];


            /*
            |--------------------------------------------------------------------------
            | VALIDAR CONDICIONES
            |--------------------------------------------------------------------------
            */

            $ahora = CarbonImmutable::now('UTC')
                ->setMicrosecond(0);

            $condiciones = $this->calcularCondiciones(
                $encuentroOriginal,
                $credito,
                $origen,
                $ahora
            );

            $this->validarCondiciones(
                $condiciones
            );


            /*
            |--------------------------------------------------------------------------
            | VALIDAR NUEVO HORARIO
            |--------------------------------------------------------------------------
            */

            $this->validarNuevoHorario(
                $encuentroOriginal,
                $nuevoInicio,
                $condiciones,
                $ahora
            );


            /*
            |--------------------------------------------------------------------------
            | PREPARAR MOTIVO
            |--------------------------------------------------------------------------
            */

            $motivoReprogramacion = trim(
                $motivo ?? ''
            );

            if ($motivoReprogramacion === '') {

                $motivoReprogramacion =
                    $origen === MovimientoCredito::ORIGEN_ESTUDIANTE
                        ? 'Reprogramación solicitada por el estudiante.'
                        : 'Reprogramación realizada por la profesora.';
            }


            /*
            |--------------------------------------------------------------------------
            | CREAR NUEVO ENCUENTRO
            |--------------------------------------------------------------------------
            */

            $encuentroNuevo = $this->encuentros
                ->crearIndividual([
                    'titulo' =>
                        $encuentroOriginal->titulo,

                    'descripcion' =>
                        $encuentroOriginal->descripcion,

                    'inicio_at' =>
                        $nuevoInicio,

                    'origen' =>
                        $origen === MovimientoCredito::ORIGEN_ESTUDIANTE
                            ? 'reserva_estudiante'
                            : 'administracion',

                    'enlace_reunion' => null,

                    'observaciones' => null,
                ]);

            $encuentroNuevo->encuentro_anterior_id =
                $encuentroOriginal->id;

            $encuentroNuevo->save();


            /*
            |--------------------------------------------------------------------------
            | INCORPORAR ESTUDIANTE AL NUEVO ENCUENTRO
            |--------------------------------------------------------------------------
            */

            $participacionNueva = $this->participantes
                ->incorporarIndividual(
                    $encuentroNuevo->id,
                    $estudiante->id,
                    $origen === MovimientoCredito::ORIGEN_ESTUDIANTE
                        ? 'reserva_estudiante'
                        : 'administracion'
                );


            /*
            |--------------------------------------------------------------------------
            | REVALIDAR PLAZOS ANTES DE CONFIRMAR
            |--------------------------------------------------------------------------
            */

            $ahora = CarbonImmutable::now('UTC')
                ->setMicrosecond(0);

            $condiciones = $this->calcularCondiciones(
                $encuentroOriginal,
                $credito,
                $origen,
                $ahora
            );

            $this->validarCondiciones(
                $condiciones
            );

            if (
                $nuevoInicio->lte($ahora)
                || $nuevoInicio->gt(
                    $condiciones['limite_reserva_at']
                )
            ) {

                throw ValidationException::withMessages([
                    'horario' =>
                        'El nuevo horario ya no se encuentra dentro del período permitido.',
                ]);
            }


            /*
            |--------------------------------------------------------------------------
            | MARCAR ENCUENTRO ORIGINAL COMO REPROGRAMADO
            |--------------------------------------------------------------------------
            */

            $encuentroOriginal->estado =
                'reprogramado';

            $encuentroOriginal->observaciones =
                $this->agregarObservacion(
                    $encuentroOriginal->observaciones,
                    $motivoReprogramacion,
                    $usuario->id,
                    $ahora
                );

            $encuentroOriginal->save();


            /*
            |--------------------------------------------------------------------------
            | MARCAR PARTICIPACIÓN ORIGINAL COMO REPROGRAMADA
            |--------------------------------------------------------------------------
            */

            $participacionOriginal->estado =
                'reprogramado';

            $participacionOriginal->asistencia =
                'no_aplica';

            $participacionOriginal->observaciones =
                $this->agregarObservacion(
                    $participacionOriginal->observaciones,
                    $motivoReprogramacion,
                    $usuario->id,
                    $ahora
                );

            $participacionOriginal->save();


            /*
            |--------------------------------------------------------------------------
            | TRANSFERIR CRÉDITO RESERVADO
            |--------------------------------------------------------------------------
            */

            $vencimientoAnterior = $credito->vence_at;

            $credito->encuentro_id =
                $encuentroNuevo->id;

            $credito->save();


            /*
            |--------------------------------------------------------------------------
            | REGISTRAR MOVIMIENTO HISTÓRICO
            |--------------------------------------------------------------------------
            */

            $movimiento = MovimientoCredito::create([
                'credito_clase_id' =>
                    $credito->id,

                'tipo' =>
                    MovimientoCredito::TIPO_REPROGRAMACION,

                'estado_anterior' =>
                    CreditoClase::ESTADO_RESERVADO,

                'estado_nuevo' =>
                    CreditoClase::ESTADO_RESERVADO,

                'encuentro_anterior_id' =>
                    $encuentroOriginal->id,

                'encuentro_nuevo_id' =>
                    $encuentroNuevo->id,

                'vencimiento_anterior_at' =>
                    $vencimientoAnterior,

                'vencimiento_nuevo_at' =>
                    $credito->vence_at,

                'pago_reembolso_id' => null,

                'origen' =>
                    $origen,

                'usuario_id' =>
                    $usuario->id,

                'motivo' =>
                    $origen === MovimientoCredito::ORIGEN_ESTUDIANTE
                        ? 'reprogramacion_estudiante'
                        : 'reprogramacion_profesora',

                'observaciones' =>
                    $motivoReprogramacion,

                'clave_idempotencia' =>
                    $this->claveReprogramacion(
                        $encuentroOriginal->id
                    ),

                'fecha_at' =>
                    $ahora,
            ]);


            /*
            |--------------------------------------------------------------------------
            | PREPARAR RESULTADO
            |--------------------------------------------------------------------------
            */

            return $this->prepararResultado(
                $encuentroOriginal->refresh(),
                $encuentroNuevo->refresh(),
                $participacionNueva,
                $movimiento,
                false
            );

        }, 3);
    }


    /*
    |--------------------------------------------------------------------------
    | OBTENER CONTEXTO DEL ENCUENTRO
    |--------------------------------------------------------------------------
    */

    private function obtenerContexto(
        int $encuentroId,
        int $usuarioId,
        bool $bloquear = false
    ): array {

        $consultaEncuentro = Encuentro::query();

        if ($bloquear) {

            $consultaEncuentro->lockForUpdate();
        }

        $encuentro = $consultaEncuentro
            ->findOrFail($encuentroId);

        $this->validarEncuentro($encuentro);

        $referenciaCredito = CreditoClase::query()
            ->where('encuentro_id', $encuentro->id)
            ->first();

        $this->validarCredito(
            $referenciaCredito
        );

        $consultaEstudiante = Estudiante::query();

        if ($bloquear) {

            $consultaEstudiante->lockForUpdate();
        }

        $estudiante = $consultaEstudiante
            ->findOrFail(
                $referenciaCredito->estudiante_id
            );

        $consultaCredito = CreditoClase::query();

        if ($bloquear) {

            $consultaCredito->lockForUpdate();
        }

        $credito = $consultaCredito
            ->findOrFail(
                $referenciaCredito->id
            );

        $this->validarCredito($credito);

        if (
            (int) $credito->encuentro_id !==
                (int) $encuentro->id
            || (int) $credito->estudiante_id !==
                (int) $estudiante->id
        ) {

            throw ValidationException::withMessages([
                'credito' =>
                    'El crédito no corresponde al encuentro seleccionado.',
            ]);
        }

        $usuario = User::query()
            ->findOrFail($usuarioId);

        $origen = $this->determinarOrigen(
            $usuario,
            $estudiante
        );

        $consultaParticipacion =
            EncuentroEstudiante::query()
                ->where(
                    'encuentro_id',
                    $encuentro->id
                )
                ->where(
                    'estudiante_id',
                    $estudiante->id
                );

        if ($bloquear) {

            $consultaParticipacion->lockForUpdate();
        }

        $participacion = $consultaParticipacion
            ->first();

        if (
            $participacion === null
            || $participacion->estado !== 'confirmado'
            || $participacion->asistencia !== 'pendiente'
        ) {

            throw ValidationException::withMessages([
                'participacion' =>
                    'El encuentro no posee una participación válida para reprogramar.',
            ]);
        }

        if (!$estudiante->tieneAccesoAcademico()) {

            throw ValidationException::withMessages([
                'estudiante' =>
                    'El estudiante no posee acceso académico habilitado.',
            ]);
        }

        return [
            'encuentro' => $encuentro,
            'credito' => $credito,
            'estudiante' => $estudiante,
            'usuario' => $usuario,
            'participacion' => $participacion,
            'origen' => $origen,
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDAR ENCUENTRO
    |--------------------------------------------------------------------------
    */

    private function validarEncuentro(
        Encuentro $encuentro
    ): void {

        if (
            $encuentro->modalidad !== 'individual'
            || $encuentro->grupo_id !== null
        ) {

            throw ValidationException::withMessages([
                'encuentro' =>
                    'El encuentro seleccionado no es individual.',
            ]);
        }

        if ($encuentro->estado !== 'programado') {

            throw ValidationException::withMessages([
                'encuentro' =>
                    'Solamente pueden reprogramarse encuentros programados.',
            ]);
        }
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDAR CRÉDITO
    |--------------------------------------------------------------------------
    */

    private function validarCredito(
        ?CreditoClase $credito
    ): void {

        if (
            $credito === null
            || !$credito->estaReservado()
            || $credito->encuentro_id === null
        ) {

            throw ValidationException::withMessages([
                'credito' =>
                    'El encuentro no posee un crédito reservado válido.',
            ]);
        }
    }


    /*
    |--------------------------------------------------------------------------
    | DETERMINAR RESPONSABLE
    |--------------------------------------------------------------------------
    */

    private function determinarOrigen(
        User $usuario,
        Estudiante $estudiante
    ): string {

        if (
            !$usuario->puedeAcceder()
            || !$usuario->hasVerifiedEmail()
        ) {

            throw ValidationException::withMessages([
                'usuario' =>
                    'El usuario no posee acceso habilitado.',
            ]);
        }

        if ($usuario->isAdmin()) {

            return MovimientoCredito::ORIGEN_ADMINISTRACION;
        }

        if (
            (int) $estudiante->user_id ===
                (int) $usuario->id
            && $estudiante->tieneAccesoAcademico()
        ) {

            return MovimientoCredito::ORIGEN_ESTUDIANTE;
        }

        throw ValidationException::withMessages([
            'usuario' =>
                'El usuario no está autorizado para reprogramar este encuentro.',
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | CALCULAR CONDICIONES DE REPROGRAMACIÓN
    |--------------------------------------------------------------------------
    */

    private function calcularCondiciones(
        Encuentro $encuentro,
        CreditoClase $credito,
        string $origen,
        CarbonImmutable $ahora
    ): array {

        $inicio = CarbonImmutable::instance(
            $encuentro->inicio_at
        )->utc();

        $esProfesora =
            $origen === MovimientoCredito::ORIGEN_ADMINISTRACION;

        $horasRequeridas = $esProfesora
            ? 0
            : $this->configuracion
                ->cancelacionAnticipacionHoras();

        $maximoReprogramaciones = $this->configuracion
            ->reprogramacionEstudianteMaxima();

        $reprogramacionesUtilizadas = $this
            ->cantidadReprogramacionesEstudiante(
                $credito->id
            );

        $reprogramacionesRestantes = max(
            0,
            $maximoReprogramaciones -
                $reprogramacionesUtilizadas
        );

        $limiteReprogramacion = $inicio
            ->subHours($horasRequeridas);

        $encuentroFuturo = $inicio
            ->gt($ahora);

        $dentroDelPlazo = $encuentroFuturo
            && $ahora->lte(
                $limiteReprogramacion
            );

        $limiteAlcanzado =
            !$esProfesora
            && $reprogramacionesRestantes === 0;

        $pagoValido = $credito->pago !== null
            && $credito->pago
                ->puedeGenerarCreditosIndividuales();

        $puedeReprogramar = true;

        $motivo = null;

        if (!$encuentroFuturo) {

            $puedeReprogramar = false;

            $motivo = 'encuentro_iniciado';

        } elseif (!$dentroDelPlazo) {

            $puedeReprogramar = false;

            $motivo = 'reprogramacion_fuera_de_plazo';

        } elseif ($limiteAlcanzado) {

            $puedeReprogramar = false;

            $motivo = 'limite_reprogramaciones_alcanzado';

        } elseif (!$pagoValido) {

            $puedeReprogramar = false;

            $motivo = 'pago_no_valido';
        }

        $anticipacionMaxima = $this->configuracion
            ->reservaAnticipacionMaximaDias();

        return [
            'encuentro_id' =>
                $encuentro->id,

            'credito_id' =>
                $credito->id,

            'origen' =>
                $origen,

            'inicio_at' =>
                $inicio,

            'fecha_consulta_at' =>
                $ahora,

            'encuentro_futuro' =>
                $encuentroFuturo,

            'anticipacion_horas' =>
                $ahora->diffInSeconds($inicio) / 3600,

            'anticipacion_requerida_horas' =>
                $horasRequeridas,

            'limite_reprogramacion_at' =>
                $limiteReprogramacion,

            'dentro_del_plazo' =>
                $dentroDelPlazo,

            'reprogramaciones_utilizadas' =>
                $reprogramacionesUtilizadas,

            'reprogramaciones_maximas' =>
                $maximoReprogramaciones,

            'reprogramaciones_restantes' =>
                $reprogramacionesRestantes,

            'limite_aplicable' =>
                !$esProfesora,

            'limite_alcanzado' =>
                $limiteAlcanzado,

            'computa_reprogramacion' =>
                !$esProfesora,

            'pago_valido' =>
                $pagoValido,

            'puede_reprogramar' =>
                $puedeReprogramar,

            'motivo' =>
                $motivo,

            'anticipacion_maxima_dias' =>
                $anticipacionMaxima,

            'limite_reserva_at' =>
                $ahora->addDays(
                    $anticipacionMaxima
                ),

            'credito_vence_at' =>
                $credito->vence_at,

            'zona_horaria' =>
                $this->configuracion->zonaHoraria(),
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDAR CONDICIONES
    |--------------------------------------------------------------------------
    */

    private function validarCondiciones(
        array $condiciones
    ): void {

        if ($condiciones['puede_reprogramar']) {

            return;
        }

        $mensaje = match ($condiciones['motivo']) {

            'encuentro_iniciado' =>
                'No puede reprogramarse un encuentro que ya ha comenzado.',

            'reprogramacion_fuera_de_plazo' =>
                'No se cumple la anticipación mínima requerida para reprogramar el encuentro.',

            'limite_reprogramaciones_alcanzado' =>
                'El crédito ha alcanzado el máximo de reprogramaciones permitidas.',

            'pago_no_valido' =>
                'El pago asociado al crédito no se encuentra habilitado.',

            default =>
                'El encuentro no puede reprogramarse.',
        };

        throw ValidationException::withMessages([
            'reprogramacion' => $mensaje,
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | NORMALIZAR NUEVO HORARIO
    |--------------------------------------------------------------------------
    */

    private function normalizarInicio(
        CarbonInterface|string $inicioAt
    ): CarbonImmutable {

        if ($inicioAt instanceof CarbonInterface) {

            return CarbonImmutable::instance(
                $inicioAt
            )->utc();
        }

        return CarbonImmutable::instance(
            $this->agenda->interpretarFechaLocal(
                $inicioAt
            )
        )->utc();
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDAR NUEVO HORARIO
    |--------------------------------------------------------------------------
    */

    private function validarNuevoHorario(
        Encuentro $encuentroOriginal,
        CarbonImmutable $nuevoInicio,
        array $condiciones,
        CarbonImmutable $ahora
    ): void {

        if ($nuevoInicio->lte($ahora)) {

            throw ValidationException::withMessages([
                'horario' =>
                    'El nuevo horario debe ser posterior al momento actual.',
            ]);
        }

        if (
            $nuevoInicio->equalTo(
                $encuentroOriginal->inicio_at
            )
        ) {

            throw ValidationException::withMessages([
                'horario' =>
                    'Debe seleccionar un horario diferente al encuentro original.',
            ]);
        }

        if (
            $nuevoInicio->gt(
                $condiciones['limite_reserva_at']
            )
        ) {

            throw ValidationException::withMessages([
                'horario' =>
                    'El nuevo horario supera la anticipación máxima permitida.',
            ]);
        }

        $fechaLocal = $nuevoInicio
            ->setTimezone(
                $this->configuracion->zonaHoraria()
            )
            ->toDateString();

        $horarios = $this->agenda
            ->obtenerHorariosIndividuales(
                $fechaLocal
            );

        $horarioDisponible = collect($horarios)
            ->contains(function ($horario) use (
                $nuevoInicio
            ) {

                return CarbonImmutable::instance(
                    $horario['inicio_at']
                )
                    ->utc()
                    ->equalTo($nuevoInicio);
            });

        if (!$horarioDisponible) {

            throw ValidationException::withMessages([
                'horario' =>
                    'El horario seleccionado no se encuentra disponible.',
            ]);
        }
    }


    /*
    |--------------------------------------------------------------------------
    | CONTABILIZAR REPROGRAMACIONES DEL ESTUDIANTE
    |--------------------------------------------------------------------------
    */

    public function cantidadReprogramacionesEstudiante(
        int $creditoId
    ): int {

        return MovimientoCredito::query()
            ->delCredito($creditoId)
            ->reprogramaciones()
            ->where(
                'origen',
                MovimientoCredito::ORIGEN_ESTUDIANTE
            )
            ->count();
    }


    /*
    |--------------------------------------------------------------------------
    | RECUPERAR REPROGRAMACIÓN EXISTENTE
    |--------------------------------------------------------------------------
    */

    private function obtenerReprogramacionExistente(
        Encuentro $encuentroOriginal,
        User $usuario,
        CarbonImmutable $nuevoInicio
    ): array {

        $movimiento = MovimientoCredito::query()
            ->where(
                'clave_idempotencia',
                $this->claveReprogramacion(
                    $encuentroOriginal->id
                )
            )
            ->first();

        if (
            $movimiento === null
            || $movimiento->tipo !==
                MovimientoCredito::TIPO_REPROGRAMACION
            || $movimiento->encuentro_nuevo_id === null
            || (int) $movimiento->encuentro_anterior_id !==
                (int) $encuentroOriginal->id
        ) {

            throw ValidationException::withMessages([
                'encuentro' =>
                    'El encuentro ya fue reprogramado, pero no posee un movimiento válido registrado.',
            ]);
        }

        $credito = CreditoClase::query()
            ->findOrFail(
                $movimiento->credito_clase_id
            );

        $estudiante = Estudiante::query()
            ->findOrFail(
                $credito->estudiante_id
            );

        $this->determinarOrigen(
            $usuario,
            $estudiante
        );

        $encuentroNuevo = Encuentro::query()
            ->findOrFail(
                $movimiento->encuentro_nuevo_id
            );

        if (
            (int) $encuentroNuevo->encuentro_anterior_id !==
                (int) $encuentroOriginal->id
        ) {

            throw ValidationException::withMessages([
                'encuentro' =>
                    'La vinculación histórica de los encuentros no es válida.',
            ]);
        }

        if (
            !$encuentroNuevo->inicio_at
                ->equalTo($nuevoInicio)
        ) {

            throw ValidationException::withMessages([
                'encuentro' =>
                    'El encuentro original ya fue reprogramado. Debe operar sobre el encuentro vigente.',
            ]);
        }

        $participacionNueva =
            EncuentroEstudiante::query()
                ->where(
                    'encuentro_id',
                    $encuentroNuevo->id
                )
                ->where(
                    'estudiante_id',
                    $estudiante->id
                )
                ->firstOrFail();

        return $this->prepararResultado(
            $encuentroOriginal,
            $encuentroNuevo,
            $participacionNueva,
            $movimiento,
            true
        );
    }


    /*
    |--------------------------------------------------------------------------
    | AGREGAR OBSERVACIÓN HISTÓRICA
    |--------------------------------------------------------------------------
    */

    private function agregarObservacion(
        ?string $observacionAnterior,
        string $motivo,
        int $usuarioId,
        CarbonImmutable $fecha
    ): string {

        $fechaLocal = $fecha
            ->setTimezone(
                $this->configuracion->zonaHoraria()
            )
            ->format('d/m/Y H:i:s');

        $nuevaObservacion = sprintf(
            '[%s] Usuario #%d: %s',
            $fechaLocal,
            $usuarioId,
            $motivo
        );

        $observacionAnterior = trim(
            $observacionAnterior ?? ''
        );

        if ($observacionAnterior === '') {

            return $nuevaObservacion;
        }

        return $observacionAnterior
            . PHP_EOL
            . $nuevaObservacion;
    }


    /*
    |--------------------------------------------------------------------------
    | CLAVE DE IDEMPOTENCIA
    |--------------------------------------------------------------------------
    */

    private function claveReprogramacion(
        int $encuentroId
    ): string {

        return sprintf(
            'encuentro:%d:reprogramacion',
            $encuentroId
        );
    }


    /*
    |--------------------------------------------------------------------------
    | PREPARAR RESULTADO
    |--------------------------------------------------------------------------
    */

    private function prepararResultado(
        Encuentro $encuentroOriginal,
        Encuentro $encuentroNuevo,
        EncuentroEstudiante $participacionNueva,
        MovimientoCredito $movimiento,
        bool $existente
    ): array {

        $zonaHoraria = $this->configuracion
            ->zonaHoraria();

        $inicioLocal = CarbonImmutable::instance(
            $encuentroNuevo->inicio_at
        )->setTimezone($zonaHoraria);

        $finLocal = CarbonImmutable::instance(
            $encuentroNuevo->fin_at
        )->setTimezone($zonaHoraria);

        $reprogramacionesUtilizadas = $this
            ->cantidadReprogramacionesEstudiante(
                $movimiento->credito_clase_id
            );

        $maximoReprogramaciones = $this->configuracion
            ->reprogramacionEstudianteMaxima();

        return [
            'reprogramacion_confirmada' => true,

            'reprogramacion_existente' =>
                $existente,

            'encuentro_anterior_id' =>
                $encuentroOriginal->id,

            'encuentro_anterior_uuid' =>
                $encuentroOriginal->uuid,

            'encuentro_anterior_estado' =>
                $encuentroOriginal->estado,

            'encuentro_nuevo_id' =>
                $encuentroNuevo->id,

            'encuentro_nuevo_uuid' =>
                $encuentroNuevo->uuid,

            'encuentro_nuevo_estado' =>
                $encuentroNuevo->estado,

            'participacion_id' =>
                $participacionNueva->id,

            'participacion_estado' =>
                $participacionNueva->estado,

            'credito_id' =>
                $movimiento->credito_clase_id,

            'credito_estado_resultante' =>
                $movimiento->estado_nuevo,

            'movimiento_id' =>
                $movimiento->id,

            'origen' =>
                $movimiento->origen,

            'usuario_id' =>
                $movimiento->usuario_id,

            'inicio_anterior_at' =>
                $encuentroOriginal->inicio_at,

            'inicio_nuevo_at' =>
                $encuentroNuevo->inicio_at,

            'fin_nuevo_at' =>
                $encuentroNuevo->fin_at,

            'fecha_local' =>
                $inicioLocal->toDateString(),

            'hora_inicio_local' =>
                $inicioLocal->format('H:i'),

            'hora_fin_local' =>
                $finLocal->format('H:i'),

            'zona_horaria' =>
                $zonaHoraria,

            'reprogramado_at' =>
                $movimiento->fecha_at,

            'credito_vence_at' =>
                $movimiento->vencimiento_nuevo_at,

            'computa_reprogramacion' =>
                $movimiento->origen ===
                    MovimientoCredito::ORIGEN_ESTUDIANTE,

            'reprogramaciones_utilizadas' =>
                $reprogramacionesUtilizadas,

            'reprogramaciones_maximas' =>
                $maximoReprogramaciones,

            'reprogramaciones_restantes' => max(
                0,
                $maximoReprogramaciones -
                    $reprogramacionesUtilizadas
            ),

            'motivo' =>
                $movimiento->observaciones,
        ];
    }
}