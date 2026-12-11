<?php

namespace App\Services\Academico;

use App\Models\CreditoClase;
use App\Models\Encuentro;
use App\Models\EncuentroEstudiante;
use App\Models\Estudiante;
use App\Models\MovimientoCredito;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CancelacionIndividualService
{
    public function __construct(
        private readonly ConfiguracionAcademicaService $configuracion,
        private readonly AgendaService $agenda,
    ) {
    }


    /*
    |--------------------------------------------------------------------------
    | CONSULTAR CONDICIONES DE CANCELACIÓN
    |--------------------------------------------------------------------------
    */

    public function consultarCondiciones(
        int $encuentroId,
        int $usuarioId
    ): array {

        $encuentro = Encuentro::query()
            ->findOrFail($encuentroId);

        $this->validarEncuentro($encuentro);

        $credito = CreditoClase::query()
            ->where('encuentro_id', $encuentro->id)
            ->first();

        $this->validarCredito($credito);

        $estudiante = Estudiante::query()
            ->findOrFail($credito->estudiante_id);

        $usuario = User::query()
            ->findOrFail($usuarioId);

        $origen = $this->determinarOrigen(
            $usuario,
            $estudiante
        );

        $ahora = CarbonImmutable::now('UTC')
            ->setMicrosecond(0);

        $this->validarFechaEncuentro(
            $encuentro,
            $ahora
        );

        return $this->calcularCondiciones(
            $encuentro,
            $credito,
            $origen,
            $ahora
        );
    }


    /*
    |--------------------------------------------------------------------------
    | CANCELAR ENCUENTRO INDIVIDUAL
    |--------------------------------------------------------------------------
    */

    public function cancelar(
        int $encuentroId,
        int $usuarioId,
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
            $motivo
        ) {

            /*
            |--------------------------------------------------------------------------
            | BLOQUEO GENERAL DE AGENDA
            |--------------------------------------------------------------------------
            */

            $this->agenda->bloquearAgenda();


            /*
            |--------------------------------------------------------------------------
            | OBTENER ENCUENTRO Y USUARIO
            |--------------------------------------------------------------------------
            */

            $encuentro = Encuentro::query()
                ->lockForUpdate()
                ->findOrFail($encuentroId);

            $usuario = User::query()
                ->findOrFail($usuarioId);

            if ($encuentro->modalidad !== 'individual') {

                throw ValidationException::withMessages([
                    'encuentro' =>
                        'El encuentro seleccionado no es individual.',
                ]);
            }


            /*
            |--------------------------------------------------------------------------
            | CONTROL DE CANCELACIONES REPETIDAS
            |--------------------------------------------------------------------------
            */

            if ($encuentro->estado === 'cancelado') {

                return $this->obtenerCancelacionExistente(
                    $encuentro,
                    $usuario
                );
            }

            $this->validarEncuentro($encuentro);


            /*
            |--------------------------------------------------------------------------
            | IDENTIFICAR ESTUDIANTE Y CRÉDITO
            |--------------------------------------------------------------------------
            */

            $referenciaCredito = CreditoClase::query()
                ->where('encuentro_id', $encuentro->id)
                ->first();

            $this->validarCredito($referenciaCredito);

            $estudiante = Estudiante::query()
                ->lockForUpdate()
                ->findOrFail(
                    $referenciaCredito->estudiante_id
                );

            $credito = CreditoClase::query()
                ->lockForUpdate()
                ->findOrFail(
                    $referenciaCredito->id
                );

            $this->validarCredito($credito);

            if (
                (int) $credito->encuentro_id !== $encuentro->id
                || (int) $credito->estudiante_id !== $estudiante->id
            ) {

                throw ValidationException::withMessages([
                    'credito' =>
                        'El crédito no corresponde al encuentro seleccionado.',
                ]);
            }


            /*
            |--------------------------------------------------------------------------
            | VALIDAR RESPONSABLE DE LA CANCELACIÓN
            |--------------------------------------------------------------------------
            */

            $origen = $this->determinarOrigen(
                $usuario,
                $estudiante
            );


            /*
            |--------------------------------------------------------------------------
            | OBTENER PARTICIPACIÓN
            |--------------------------------------------------------------------------
            */

            $participacion = EncuentroEstudiante::query()
                ->where('encuentro_id', $encuentro->id)
                ->where('estudiante_id', $estudiante->id)
                ->lockForUpdate()
                ->first();

            if (
                $participacion === null
                || $participacion->estado !== 'confirmado'
                || $participacion->asistencia !== 'pendiente'
            ) {

                throw ValidationException::withMessages([
                    'participacion' =>
                        'El encuentro no posee una participación válida para cancelar.',
                ]);
            }


            /*
            |--------------------------------------------------------------------------
            | VALIDAR FECHA Y CALCULAR CONDICIONES
            |--------------------------------------------------------------------------
            */

            $ahora = CarbonImmutable::now('UTC')
                ->setMicrosecond(0);

            $this->validarFechaEncuentro(
                $encuentro,
                $ahora
            );

            $condiciones = $this->calcularCondiciones(
                $encuentro,
                $credito,
                $origen,
                $ahora
            );

            $motivoCancelacion = trim($motivo ?? '');

            if ($motivoCancelacion === '') {

                $motivoCancelacion =
                    $origen === MovimientoCredito::ORIGEN_ESTUDIANTE
                        ? 'Cancelación solicitada por el estudiante.'
                        : 'Cancelación realizada por la profesora.';
            }


            /*
            |--------------------------------------------------------------------------
            | CANCELAR ENCUENTRO
            |--------------------------------------------------------------------------
            */

            $encuentro->estado = 'cancelado';

            $encuentro->cancelado_at = $ahora;

            $encuentro->cancelado_por = $usuario->id;

            $encuentro->motivo_cancelacion =
                $motivoCancelacion;

            $encuentro->save();


            /*
            |--------------------------------------------------------------------------
            | CANCELAR PARTICIPACIÓN
            |--------------------------------------------------------------------------
            */

            $participacion->estado = 'cancelado';

            $participacion->asistencia = 'no_aplica';

            $participacion->cancelado_at = $ahora;

            $participacion->cancelado_por = $usuario->id;

            $participacion->motivo_cancelacion =
                $motivoCancelacion;

            $participacion->save();


            /*
            |--------------------------------------------------------------------------
            | RESOLVER CRÉDITO
            |--------------------------------------------------------------------------
            */

            if ($condiciones['corresponde_restitucion']) {

                $movimiento = $this->restituirCredito(
                    $credito,
                    $encuentro,
                    $usuario,
                    $origen,
                    $condiciones,
                    $motivoCancelacion,
                    $ahora
                );

            } else {

                $movimiento = $this->consumirCredito(
                    $credito,
                    $encuentro,
                    $usuario,
                    $origen,
                    $condiciones,
                    $motivoCancelacion,
                    $ahora
                );
            }


            /*
            |--------------------------------------------------------------------------
            | RESULTADO
            |--------------------------------------------------------------------------
            */

            return $this->prepararResultado(
                $encuentro->refresh(),
                $movimiento,
                false
            );

        }, 3);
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
                    'Solamente pueden cancelarse encuentros programados.',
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

        if ($credito === null) {

            throw ValidationException::withMessages([
                'credito' =>
                    'El encuentro no posee un crédito asociado.',
            ]);
        }

        if (
            !$credito->estaReservado()
            || $credito->encuentro_id === null
        ) {

            throw ValidationException::withMessages([
                'credito' =>
                    'El crédito asociado no se encuentra reservado.',
            ]);
        }
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDAR FECHA DEL ENCUENTRO
    |--------------------------------------------------------------------------
    */

    private function validarFechaEncuentro(
        Encuentro $encuentro,
        CarbonImmutable $ahora
    ): void {

        if ($encuentro->inicio_at->lte($ahora)) {

            throw ValidationException::withMessages([
                'encuentro' =>
                    'No puede cancelarse un encuentro que ya ha comenzado.',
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
            (int) $estudiante->user_id === $usuario->id
            && $estudiante->tieneAccesoAcademico()
        ) {

            return MovimientoCredito::ORIGEN_ESTUDIANTE;
        }

        throw ValidationException::withMessages([
            'usuario' =>
                'El usuario no está autorizado para cancelar este encuentro.',
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | CALCULAR CONDICIONES DE CANCELACIÓN
    |--------------------------------------------------------------------------
    */

    private function calcularCondiciones(
        Encuentro $encuentro,
        CreditoClase $credito,
        string $origen,
        CarbonImmutable $ahora
    ): array {

        $horasRequeridas = $this->configuracion
            ->cancelacionAnticipacionHoras();

        $maximoRestituciones = $this->configuracion
            ->restitucionEstudianteMaxima();

        $restitucionesUtilizadas = $this
            ->cantidadRestitucionesEstudiante(
                $credito->id
            );

        $inicio = CarbonImmutable::instance(
            $encuentro->inicio_at
        )->utc();

        $limiteCancelacion = $inicio
            ->subHours($horasRequeridas);

        $dentroDelPlazo = $ahora
            ->lte($limiteCancelacion);

        $esProfesora =
            $origen === MovimientoCredito::ORIGEN_ADMINISTRACION;

        $correspondeRestitucion = false;

        $diasRestitucion = null;

        $motivoResolucion = null;


        /*
        |--------------------------------------------------------------------------
        | CANCELACIÓN DE LA PROFESORA
        |--------------------------------------------------------------------------
        */

        if ($esProfesora) {

            $correspondeRestitucion = true;

            $diasRestitucion = $this->configuracion
                ->restitucionProfesoraDias();

            $motivoResolucion =
                'cancelacion_profesora';


        /*
        |--------------------------------------------------------------------------
        | CANCELACIÓN FUERA DE PLAZO
        |--------------------------------------------------------------------------
        */

        } elseif (!$dentroDelPlazo) {

            $motivoResolucion =
                'cancelacion_fuera_de_plazo';


        /*
        |--------------------------------------------------------------------------
        | LÍMITE DE RESTITUCIONES ALCANZADO
        |--------------------------------------------------------------------------
        */

        } elseif (
            $restitucionesUtilizadas >= $maximoRestituciones
        ) {

            $motivoResolucion =
                'limite_restituciones_alcanzado';


        /*
        |--------------------------------------------------------------------------
        | CANCELACIÓN DEL ESTUDIANTE DENTRO DEL PLAZO
        |--------------------------------------------------------------------------
        */

        } else {

            $correspondeRestitucion = true;

            $diasRestitucion = $this->configuracion
                ->restitucionEstudianteDias();

            $motivoResolucion =
                'cancelacion_estudiante_en_plazo';
        }


        /*
        |--------------------------------------------------------------------------
        | CALCULAR NUEVO VENCIMIENTO
        |--------------------------------------------------------------------------
        */

        $vencimientoAnterior = CarbonImmutable::instance(
            $credito->vence_at
        )->utc();

        $vencimientoNuevo = $vencimientoAnterior;

        if ($correspondeRestitucion) {

            $vencimientoMinimo = $ahora
                ->addDays($diasRestitucion);

            if (
                $vencimientoMinimo->gt(
                    $vencimientoAnterior
                )
            ) {

                $vencimientoNuevo = $vencimientoMinimo;
            }
        }

        return [
            'encuentro_id' => $encuentro->id,

            'credito_id' => $credito->id,

            'origen' => $origen,

            'inicio_at' => $inicio,

            'fecha_consulta_at' => $ahora,

            'anticipacion_horas' =>
                $ahora->diffInSeconds($inicio) / 3600,

            'anticipacion_requerida_horas' =>
                $horasRequeridas,

            'limite_cancelacion_at' =>
                $limiteCancelacion,

            'dentro_del_plazo' =>
                $dentroDelPlazo,

            'restituciones_utilizadas' =>
                $restitucionesUtilizadas,

            'restituciones_maximas' =>
                $maximoRestituciones,

            'restituciones_restantes' => max(
                0,
                $maximoRestituciones - $restitucionesUtilizadas
            ),

            'corresponde_restitucion' =>
                $correspondeRestitucion,

            'dias_restitucion' =>
                $diasRestitucion,

            'estado_credito_resultante' =>
                $correspondeRestitucion
                    ? CreditoClase::ESTADO_DISPONIBLE
                    : CreditoClase::ESTADO_CONSUMIDO,

            'vencimiento_anterior_at' =>
                $vencimientoAnterior,

            'vencimiento_nuevo_at' =>
                $vencimientoNuevo,

            'motivo_resolucion' =>
                $motivoResolucion,
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | CONTABILIZAR RESTITUCIONES DEL ESTUDIANTE
    |--------------------------------------------------------------------------
    */

    public function cantidadRestitucionesEstudiante(
        int $creditoId
    ): int {

        return MovimientoCredito::query()
            ->delCredito($creditoId)
            ->restituciones()
            ->where(
                'origen',
                MovimientoCredito::ORIGEN_ESTUDIANTE
            )
            ->count();
    }


    /*
    |--------------------------------------------------------------------------
    | RESTITUIR CRÉDITO
    |--------------------------------------------------------------------------
    */

    private function restituirCredito(
        CreditoClase $credito,
        Encuentro $encuentro,
        User $usuario,
        string $origen,
        array $condiciones,
        string $motivo,
        CarbonImmutable $ahora
    ): MovimientoCredito {

        $estadoAnterior = $credito->estado;

        $vencimientoAnterior = $credito->vence_at;

        $credito->estado =
            CreditoClase::ESTADO_DISPONIBLE;

        $credito->encuentro_id = null;

        $credito->reservado_at = null;

        $credito->consumido_at = null;

        $credito->vence_at =
            $condiciones['vencimiento_nuevo_at'];

        $credito->save();

        return MovimientoCredito::create([
            'credito_clase_id' => $credito->id,

            'tipo' =>
                MovimientoCredito::TIPO_RESTITUCION,

            'estado_anterior' =>
                $estadoAnterior,

            'estado_nuevo' =>
                CreditoClase::ESTADO_DISPONIBLE,

            'encuentro_anterior_id' =>
                $encuentro->id,

            'encuentro_nuevo_id' => null,

            'vencimiento_anterior_at' =>
                $vencimientoAnterior,

            'vencimiento_nuevo_at' =>
                $credito->vence_at,

            'pago_reembolso_id' => null,

            'origen' => $origen,

            'usuario_id' => $usuario->id,

            'motivo' =>
                $condiciones['motivo_resolucion'],

            'observaciones' => $motivo,

            'clave_idempotencia' =>
                $this->claveCancelacion(
                    $encuentro->id
                ),

            'fecha_at' => $ahora,
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | CONSUMIR CRÉDITO POR CANCELACIÓN
    |--------------------------------------------------------------------------
    */

    private function consumirCredito(
        CreditoClase $credito,
        Encuentro $encuentro,
        User $usuario,
        string $origen,
        array $condiciones,
        string $motivo,
        CarbonImmutable $ahora
    ): MovimientoCredito {

        $estadoAnterior = $credito->estado;

        $credito->estado =
            CreditoClase::ESTADO_CONSUMIDO;

        $credito->consumido_at = $ahora;

        $credito->save();

        return MovimientoCredito::create([
            'credito_clase_id' => $credito->id,

            'tipo' =>
                MovimientoCredito::TIPO_CONSUMO,

            'estado_anterior' =>
                $estadoAnterior,

            'estado_nuevo' =>
                CreditoClase::ESTADO_CONSUMIDO,

            'encuentro_anterior_id' =>
                $encuentro->id,

            'encuentro_nuevo_id' =>
                $encuentro->id,

            'vencimiento_anterior_at' =>
                $credito->vence_at,

            'vencimiento_nuevo_at' =>
                $credito->vence_at,

            'pago_reembolso_id' => null,

            'origen' => $origen,

            'usuario_id' => $usuario->id,

            'motivo' =>
                $condiciones['motivo_resolucion'],

            'observaciones' => $motivo,

            'clave_idempotencia' =>
                $this->claveCancelacion(
                    $encuentro->id
                ),

            'fecha_at' => $ahora,
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | RECUPERAR CANCELACIÓN EXISTENTE
    |--------------------------------------------------------------------------
    */

    private function obtenerCancelacionExistente(
        Encuentro $encuentro,
        User $usuario
    ): array {

        $movimiento = MovimientoCredito::query()
            ->where(
                'clave_idempotencia',
                $this->claveCancelacion(
                    $encuentro->id
                )
            )
            ->first();

        if ($movimiento === null) {

            throw ValidationException::withMessages([
                'encuentro' =>
                    'El encuentro ya fue cancelado, pero no posee un movimiento de cancelación registrado.',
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

        return $this->prepararResultado(
            $encuentro,
            $movimiento,
            true
        );
    }


    /*
    |--------------------------------------------------------------------------
    | CLAVE DE IDEMPOTENCIA
    |--------------------------------------------------------------------------
    */

    private function claveCancelacion(
        int $encuentroId
    ): string {

        return sprintf(
            'encuentro:%d:cancelacion',
            $encuentroId
        );
    }


    /*
    |--------------------------------------------------------------------------
    | PREPARAR RESULTADO
    |--------------------------------------------------------------------------
    */

    private function prepararResultado(
        Encuentro $encuentro,
        MovimientoCredito $movimiento,
        bool $existente
    ): array {

        return [
            'cancelacion_confirmada' => true,

            'cancelacion_existente' => $existente,

            'encuentro_id' => $encuentro->id,

            'encuentro_uuid' => $encuentro->uuid,

            'encuentro_estado' => $encuentro->estado,

            'credito_id' =>
                $movimiento->credito_clase_id,

            'credito_estado_resultante' =>
                $movimiento->estado_nuevo,

            'credito_restituido' =>
                $movimiento->tipo ===
                    MovimientoCredito::TIPO_RESTITUCION,

            'credito_consumido' =>
                $movimiento->tipo ===
                    MovimientoCredito::TIPO_CONSUMO,

            'movimiento_id' =>
                $movimiento->id,

            'origen' =>
                $movimiento->origen,

            'usuario_id' =>
                $movimiento->usuario_id,

            'motivo_cancelacion' =>
                $encuentro->motivo_cancelacion,

            'motivo_resolucion' =>
                $movimiento->motivo,

            'cancelado_at' =>
                $encuentro->cancelado_at,

            'vencimiento_anterior_at' =>
                $movimiento->vencimiento_anterior_at,

            'vencimiento_nuevo_at' =>
                $movimiento->vencimiento_nuevo_at,

            'zona_horaria' =>
                $this->configuracion->zonaHoraria(),
        ];
    }
}