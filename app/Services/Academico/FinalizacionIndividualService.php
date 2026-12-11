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
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FinalizacionIndividualService
{
    /*
    |--------------------------------------------------------------------------
    | RESULTADOS DE FINALIZACIÓN
    |--------------------------------------------------------------------------
    */

    public const RESULTADO_REALIZADO =
    'realizado';

    public const RESULTADO_AUSENCIA_ESTUDIANTE =
    'ausencia_estudiante';

    public const RESULTADO_AUSENCIA_JUSTIFICADA =
    'ausencia_justificada_estudiante';

    public const RESULTADO_AUSENCIA_PROFESORA =
    'ausencia_profesora';


    public function __construct(
        private readonly ConfiguracionAcademicaService $configuracion,
        private readonly AgendaService $agenda,
    ) {}


    /*
    |--------------------------------------------------------------------------
    | OBTENER RESULTADOS PERMITIDOS
    |--------------------------------------------------------------------------
    */

    public function resultadosPermitidos(): array
    {
        return [
            self::RESULTADO_REALIZADO,
            self::RESULTADO_AUSENCIA_ESTUDIANTE,
            self::RESULTADO_AUSENCIA_JUSTIFICADA,
            self::RESULTADO_AUSENCIA_PROFESORA,
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | OBTENER ENCUENTROS PENDIENTES DE FINALIZACIÓN
    |--------------------------------------------------------------------------
    */

    public function obtenerPendientes(
        int $usuarioId
    ) {

        $this->obtenerAdministrador(
            $usuarioId
        );

        return Encuentro::query()
            ->where('modalidad', 'individual')
            ->whereNull('grupo_id')
            ->where('estado', 'programado')
            ->where(
                'fin_at',
                '<=',
                CarbonImmutable::now('UTC')
            )
            ->orderBy('fin_at')
            ->orderBy('id')
            ->get();
    }


    /*
    |--------------------------------------------------------------------------
    | CONSULTAR CONDICIONES DE FINALIZACIÓN
    |--------------------------------------------------------------------------
    */

    public function consultarCondiciones(
        int $encuentroId,
        int $usuarioId
    ): array {

        $this->obtenerAdministrador(
            $usuarioId
        );

        $contexto = $this->obtenerContexto(
            $encuentroId
        );

        $encuentro = $contexto['encuentro'];

        $credito = $contexto['credito'];

        $ahora = CarbonImmutable::now('UTC')
            ->setMicrosecond(0);

        $fin = CarbonImmutable::instance(
            $encuentro->fin_at
        )->utc();

        $horarioFinalizado = $fin->lte(
            $ahora
        );

        $resultados = [];

        foreach (
            $this->resultadosPermitidos()
            as $resultado
        ) {

            $resultados[$resultado] =
                $this->calcularResolucion(
                    $resultado,
                    $credito,
                    $ahora
                );
        }

        return [
            'encuentro_id' =>
            $encuentro->id,

            'estudiante_id' =>
            $contexto['estudiante']->id,

            'credito_id' =>
            $credito->id,

            'credito_estado' =>
            $credito->estado,

            'inicio_at' =>
            $encuentro->inicio_at,

            'fin_at' =>
            $encuentro->fin_at,

            'fecha_consulta_at' =>
            $ahora,

            'horario_finalizado' =>
            $horarioFinalizado,

            'puede_finalizar' =>
            $horarioFinalizado,

            'resultados_permitidos' =>
            $resultados,

            'zona_horaria' =>
            $this->configuracion->zonaHoraria(),
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | FINALIZAR ENCUENTRO INDIVIDUAL
    |--------------------------------------------------------------------------
    */

    public function finalizar(
        int $encuentroId,
        int $usuarioId,
        string $resultado,
        ?string $motivo = null
    ): array {

        $motivo = trim($motivo ?? '');

        Validator::make(
            [
                'resultado' => $resultado,
                'motivo' => $motivo,
            ],
            [
                'resultado' => [
                    'required',
                    Rule::in(
                        $this->resultadosPermitidos()
                    ),
                ],

                'motivo' => [
                    'nullable',
                    'string',
                    'max:2000',

                    Rule::requiredIf(
                        in_array(
                            $resultado,
                            [
                                self::RESULTADO_AUSENCIA_JUSTIFICADA,
                                self::RESULTADO_AUSENCIA_PROFESORA,
                            ],
                            true
                        )
                    ),
                ],
            ]
        )->validate();


        return DB::transaction(function () use (
            $encuentroId,
            $usuarioId,
            $resultado,
            $motivo
        ) {

            /*
            |--------------------------------------------------------------------------
            | BLOQUEAR AGENDA Y VALIDAR ADMINISTRADOR
            |--------------------------------------------------------------------------
            */

            $this->agenda->bloquearAgenda();

            $usuario = $this->obtenerAdministrador(
                $usuarioId
            );


            /*
            |--------------------------------------------------------------------------
            | OBTENER ENCUENTRO
            |--------------------------------------------------------------------------
            */

            $encuentro = Encuentro::query()
                ->lockForUpdate()
                ->findOrFail($encuentroId);

            $this->validarModalidad(
                $encuentro
            );


            /*
            |--------------------------------------------------------------------------
            | CONTROL DE IDEMPOTENCIA
            |--------------------------------------------------------------------------
            */

            if (
                in_array(
                    $encuentro->estado,
                    ['realizado', 'no_realizado'],
                    true
                )
            ) {

                return $this->obtenerFinalizacionExistente(
                    $encuentro,
                    $resultado
                );
            }


            /*
            |--------------------------------------------------------------------------
            | OBTENER CONTEXTO Y BLOQUEAR REGISTROS
            |--------------------------------------------------------------------------
            */

            $contexto = $this->obtenerContexto(
                $encuentroId,
                true
            );

            $encuentro = $contexto['encuentro'];

            $credito = $contexto['credito'];

            $participacion =
                $contexto['participacion'];


            /*
            |--------------------------------------------------------------------------
            | VALIDAR HORARIO DE FINALIZACIÓN
            |--------------------------------------------------------------------------
            */

            $ahora = CarbonImmutable::now('UTC')
                ->setMicrosecond(0);

            $fin = CarbonImmutable::instance(
                $encuentro->fin_at
            )->utc();

            if ($fin->gt($ahora)) {

                throw ValidationException::withMessages([
                    'encuentro' =>
                    'El encuentro todavía no ha alcanzado su horario de finalización.',
                ]);
            }


            /*
            |--------------------------------------------------------------------------
            | CALCULAR RESOLUCIÓN
            |--------------------------------------------------------------------------
            */

            $resolucion = $this->calcularResolucion(
                $resultado,
                $credito,
                $ahora
            );


            /*
            |--------------------------------------------------------------------------
            | VALIDAR PAGO EN CASO DE RESTITUCIÓN
            |--------------------------------------------------------------------------
            */

            if (
                $resolucion['credito_restituido']
                && (
                    $credito->pago === null
                    || !$credito->pago
                        ->puedeGenerarCreditosIndividuales()
                )
            ) {

                throw ValidationException::withMessages([
                    'credito' =>
                    'El pago asociado no permite restituir este crédito.',
                ]);
            }


            /*
            |--------------------------------------------------------------------------
            | PREPARAR MOTIVO
            |--------------------------------------------------------------------------
            */

            $observacion = $motivo !== ''
                ? $motivo
                : $this->motivoPredeterminado(
                    $resultado
                );


            /*
            |--------------------------------------------------------------------------
            | FINALIZAR ENCUENTRO
            |--------------------------------------------------------------------------
            */

            $encuentro->estado =
                $resolucion['encuentro_estado'];

            $encuentro->realizado_at =
                $resultado === self::RESULTADO_REALIZADO
                ? $ahora
                : null;

            $encuentro->motivo_finalizacion =
                $resultado;

            $encuentro->finalizado_at =
                $ahora;

            $encuentro->finalizado_por =
                $usuario->id;

            $encuentro->observaciones =
                $this->agregarObservacion(
                    $encuentro->observaciones,
                    $observacion,
                    $usuario->id,
                    $ahora
                );

            $encuentro->save();


            /*
            |--------------------------------------------------------------------------
            | REGISTRAR ASISTENCIA
            |--------------------------------------------------------------------------
            */

            $participacion->asistencia =
                $resolucion['asistencia'];

            $participacion->asistencia_registrada_at =
                $ahora;

            $participacion->asistencia_registrada_por =
                $usuario->id;

            $participacion->observaciones =
                $this->agregarObservacion(
                    $participacion->observaciones,
                    $observacion,
                    $usuario->id,
                    $ahora
                );

            $participacion->save();


            /*
            |--------------------------------------------------------------------------
            | RESOLVER CRÉDITO
            |--------------------------------------------------------------------------
            */

            $vencimientoAnterior =
                $credito->vence_at;

            if ($resolucion['credito_restituido']) {

                $credito->estado =
                    CreditoClase::ESTADO_DISPONIBLE;

                $credito->encuentro_id = null;

                $credito->reservado_at = null;

                $credito->consumido_at = null;

                $credito->vence_at =
                    $resolucion['vencimiento_nuevo_at'];
            } else {

                $credito->estado =
                    CreditoClase::ESTADO_CONSUMIDO;

                $credito->consumido_at =
                    $ahora;
            }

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
                $resolucion['credito_restituido']
                    ? MovimientoCredito::TIPO_RESTITUCION
                    : MovimientoCredito::TIPO_CONSUMO,

                'estado_anterior' =>
                CreditoClase::ESTADO_RESERVADO,

                'estado_nuevo' =>
                $credito->estado,

                'encuentro_anterior_id' =>
                $encuentro->id,

                'encuentro_nuevo_id' =>
                $resolucion['credito_restituido']
                    ? null
                    : $encuentro->id,

                'vencimiento_anterior_at' =>
                $vencimientoAnterior,

                'vencimiento_nuevo_at' =>
                $credito->vence_at,

                'pago_reembolso_id' => null,

                'origen' =>
                MovimientoCredito::ORIGEN_ADMINISTRACION,

                'usuario_id' =>
                $usuario->id,

                'motivo' =>
                $resultado,

                'observaciones' =>
                $observacion,

                'clave_idempotencia' =>
                $this->claveFinalizacion(
                    $encuentro->id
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
                $encuentro->refresh(),
                $participacion->refresh(),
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
        bool $bloquear = false
    ): array {

        $consultaEncuentro =
            Encuentro::query();

        if ($bloquear) {

            $consultaEncuentro->lockForUpdate();
        }

        $encuentro = $consultaEncuentro
            ->findOrFail($encuentroId);

        $this->validarModalidad(
            $encuentro
        );

        if ($encuentro->estado !== 'programado') {

            throw ValidationException::withMessages([
                'encuentro' =>
                'Solamente pueden finalizarse encuentros programados.',
            ]);
        }


        /*
        |--------------------------------------------------------------------------
        | OBTENER REFERENCIA DEL CRÉDITO
        |--------------------------------------------------------------------------
        */

        $referenciaCredito = CreditoClase::query()
            ->where(
                'encuentro_id',
                $encuentro->id
            )
            ->first();

        if ($referenciaCredito === null) {

            throw ValidationException::withMessages([
                'credito' =>
                'El encuentro no posee un crédito asociado.',
            ]);
        }


        /*
        |--------------------------------------------------------------------------
        | OBTENER ESTUDIANTE
        |--------------------------------------------------------------------------
        */

        $consultaEstudiante =
            Estudiante::query();

        if ($bloquear) {

            $consultaEstudiante->lockForUpdate();
        }

        $estudiante = $consultaEstudiante
            ->findOrFail(
                $referenciaCredito->estudiante_id
            );


        /*
        |--------------------------------------------------------------------------
        | OBTENER CRÉDITO
        |--------------------------------------------------------------------------
        */

        $consultaCredito =
            CreditoClase::query();

        if ($bloquear) {

            $consultaCredito->lockForUpdate();
        }

        $credito = $consultaCredito
            ->findOrFail(
                $referenciaCredito->id
            );

        if (
            !$credito->estaReservado()
            || (int) $credito->encuentro_id !==
            (int) $encuentro->id
            || (int) $credito->estudiante_id !==
            (int) $estudiante->id
        ) {

            throw ValidationException::withMessages([
                'credito' =>
                'El encuentro no posee un crédito reservado válido.',
            ]);
        }


        /*
        |--------------------------------------------------------------------------
        | OBTENER PARTICIPACIÓN
        |--------------------------------------------------------------------------
        */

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

        $participacion =
            $consultaParticipacion->first();

        if (
            $participacion === null
            || $participacion->estado !== 'confirmado'
            || $participacion->asistencia !== 'pendiente'
            || $participacion->asistencia_registrada_at !== null
            || $participacion->asistencia_registrada_por !== null
        ) {

            throw ValidationException::withMessages([
                'participacion' =>
                'El encuentro no posee una participación pendiente de finalización válida.',
            ]);
        }

        return [
            'encuentro' => $encuentro,
            'estudiante' => $estudiante,
            'credito' => $credito,
            'participacion' => $participacion,
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDAR MODALIDAD
    |--------------------------------------------------------------------------
    */

    private function validarModalidad(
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
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDAR ADMINISTRADOR
    |--------------------------------------------------------------------------
    */

    private function obtenerAdministrador(
        int $usuarioId
    ): User {

        $usuario = User::query()
            ->findOrFail($usuarioId);

        if (
            !$usuario->isAdmin()
            || !$usuario->puedeAcceder()
            || !$usuario->hasVerifiedEmail()
        ) {

            throw ValidationException::withMessages([
                'usuario' =>
                'El usuario no está autorizado para finalizar encuentros.',
            ]);
        }

        return $usuario;
    }


    /*
    |--------------------------------------------------------------------------
    | CALCULAR RESOLUCIÓN
    |--------------------------------------------------------------------------
    */

    private function calcularResolucion(
        string $resultado,
        CreditoClase $credito,
        CarbonImmutable $ahora
    ): array {

        $resolucion = match ($resultado) {

            self::RESULTADO_REALIZADO => [
                'encuentro_estado' => 'realizado',
                'asistencia' => 'presente',
                'credito_restituido' => false,
                'dias_restitucion' => 0,
                'motivo_obligatorio' => false,
            ],

            self::RESULTADO_AUSENCIA_ESTUDIANTE => [
                'encuentro_estado' => 'no_realizado',
                'asistencia' => 'ausente',
                'credito_restituido' => false,
                'dias_restitucion' => 0,
                'motivo_obligatorio' => false,
            ],

            self::RESULTADO_AUSENCIA_JUSTIFICADA => [
                'encuentro_estado' => 'no_realizado',
                'asistencia' => 'justificado',
                'credito_restituido' => true,
                'dias_restitucion' =>
                $this->configuracion
                    ->restitucionExcepcionalDias(),
                'motivo_obligatorio' => true,
            ],

            self::RESULTADO_AUSENCIA_PROFESORA => [
                'encuentro_estado' => 'no_realizado',
                'asistencia' => 'no_aplica',
                'credito_restituido' => true,
                'dias_restitucion' =>
                $this->configuracion
                    ->restitucionProfesoraDias(),
                'motivo_obligatorio' => true,
            ],

            default => throw ValidationException::withMessages([
                'resultado' =>
                'El resultado de finalización no es válido.',
            ]),
        };

        $vencimientoAnterior =
            CarbonImmutable::instance(
                $credito->vence_at
            )->utc();

        $vencimientoNuevo =
            $vencimientoAnterior;

        if ($resolucion['credito_restituido']) {

            $vencimientoMinimo = $ahora
                ->addDays(
                    $resolucion['dias_restitucion']
                );

            if (
                $vencimientoMinimo->gt(
                    $vencimientoAnterior
                )
            ) {

                $vencimientoNuevo =
                    $vencimientoMinimo;
            }
        }

        $pagoValido = $credito->pago !== null
            && $credito->pago
            ->puedeGenerarCreditosIndividuales();

        return array_merge(
            $resolucion,
            [
                'resultado' => $resultado,

                'credito_consumido' =>
                !$resolucion['credito_restituido'],

                'credito_estado_resultante' =>
                $resolucion['credito_restituido']
                    ? CreditoClase::ESTADO_DISPONIBLE
                    : CreditoClase::ESTADO_CONSUMIDO,

                'vencimiento_anterior_at' =>
                $vencimientoAnterior,

                'vencimiento_nuevo_at' =>
                $vencimientoNuevo,

                'computa_restitucion_estudiante' =>
                false,

                'computa_reprogramacion_estudiante' =>
                false,

                'pago_valido' =>
                $pagoValido,

                'resultado_habilitado' =>
                !$resolucion['credito_restituido']
                    || $pagoValido,
            ]
        );
    }


    /*
    |--------------------------------------------------------------------------
    | MOTIVOS PREDETERMINADOS
    |--------------------------------------------------------------------------
    */

    private function motivoPredeterminado(
        string $resultado
    ): string {

        return match ($resultado) {

            self::RESULTADO_REALIZADO =>
            'Encuentro individual realizado correctamente.',

            self::RESULTADO_AUSENCIA_ESTUDIANTE =>
            'Encuentro no realizado por ausencia del estudiante.',

            self::RESULTADO_AUSENCIA_JUSTIFICADA =>
            'Restitución excepcional por ausencia justificada del estudiante.',

            self::RESULTADO_AUSENCIA_PROFESORA =>
            'Encuentro no realizado por ausencia de la profesora.',

            default =>
            'Finalización administrativa del encuentro.',
        };
    }


    /*
    |--------------------------------------------------------------------------
    | RECUPERAR FINALIZACIÓN EXISTENTE
    |--------------------------------------------------------------------------
    */

    private function obtenerFinalizacionExistente(
        Encuentro $encuentro,
        string $resultado
    ): array {

        $movimiento = MovimientoCredito::query()
            ->where(
                'clave_idempotencia',
                $this->claveFinalizacion(
                    $encuentro->id
                )
            )
            ->first();

        if (
            $movimiento === null
            || (int) $movimiento->encuentro_anterior_id !==
            (int) $encuentro->id
            || !in_array(
                $movimiento->tipo,
                [
                    MovimientoCredito::TIPO_CONSUMO,
                    MovimientoCredito::TIPO_RESTITUCION,
                ],
                true
            )
        ) {

            throw ValidationException::withMessages([
                'encuentro' =>
                'El encuentro ya fue finalizado, pero no posee un movimiento válido registrado.',
            ]);
        }

        if ($movimiento->motivo !== $resultado) {

            throw ValidationException::withMessages([
                'resultado' =>
                'El encuentro ya fue finalizado con un resultado diferente.',
            ]);
        }

        $credito = CreditoClase::query()
            ->findOrFail(
                $movimiento->credito_clase_id
            );

        $participacion =
            EncuentroEstudiante::query()
            ->where(
                'encuentro_id',
                $encuentro->id
            )
            ->where(
                'estudiante_id',
                $credito->estudiante_id
            )
            ->firstOrFail();

        return $this->prepararResultado(
            $encuentro,
            $participacion,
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

    private function claveFinalizacion(
        int $encuentroId
    ): string {

        return sprintf(
            'encuentro:%d:finalizacion',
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
        EncuentroEstudiante $participacion,
        MovimientoCredito $movimiento,
        bool $existente
    ): array {

        return [
            'finalizacion_confirmada' => true,

            'finalizacion_existente' =>
            $existente,

            'resultado' =>
            $movimiento->motivo,

            'encuentro_id' =>
            $encuentro->id,

            'encuentro_uuid' =>
            $encuentro->uuid,

            'encuentro_estado' =>
            $encuentro->estado,

            'estudiante_id' =>
            $participacion->estudiante_id,

            'participacion_id' =>
            $participacion->id,

            'participacion_estado' =>
            $participacion->estado,

            'asistencia' =>
            $participacion->asistencia,

            'asistencia_registrada_at' =>
            $participacion->asistencia_registrada_at,

            'asistencia_registrada_por' =>
            $participacion->asistencia_registrada_por,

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

            'inicio_at' =>
            $encuentro->inicio_at,

            'fin_at' =>
            $encuentro->fin_at,

            'realizado_at' =>
            $encuentro->realizado_at,

            'motivo_finalizacion' =>
            $encuentro->motivo_finalizacion
                ?? $movimiento->motivo,

            'finalizado_at' =>
            $encuentro->finalizado_at
                ?? $movimiento->fecha_at,

            'finalizado_por' =>
            $encuentro->finalizado_por
                ?? $movimiento->usuario_id,

            'vencimiento_anterior_at' =>
            $movimiento->vencimiento_anterior_at,

            'vencimiento_nuevo_at' =>
            $movimiento->vencimiento_nuevo_at,

            'computa_restitucion_estudiante' =>
            false,

            'computa_reprogramacion_estudiante' =>
            false,

            'motivo' =>
            $movimiento->observaciones,

            'zona_horaria' =>
            $this->configuracion->zonaHoraria(),
        ];
    }
}
