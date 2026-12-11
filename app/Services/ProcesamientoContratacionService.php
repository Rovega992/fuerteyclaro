<?php

namespace App\Services;

use App\Models\ActivacionCuenta;
use App\Models\Orden;
use App\Models\Pago;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ProcesamientoContratacionService
{
    /*
    |--------------------------------------------------------------------------
    | RESULTADOS DEL PROCESAMIENTO
    |--------------------------------------------------------------------------
    */

    public const RESULTADO_DESHABILITADO =
        'deshabilitado';

    public const RESULTADO_ACTIVACION_GENERADA =
        'activacion_generada';

    public const RESULTADO_ACTIVACION_PENDIENTE =
        'activacion_pendiente';

    public const RESULTADO_USUARIO_VINCULADO =
        'usuario_vinculado';

    public const RESULTADO_PENDIENTE_TITULARIDAD =
        'pendiente_titularidad';

    public const RESULTADO_REVISION_MANUAL =
        'revision_manual';

    public const RESULTADO_RENOVACION =
        'renovacion';


    /*
    |--------------------------------------------------------------------------
    | SERVICIOS
    |--------------------------------------------------------------------------
    */

    public function __construct(
        private readonly EstudianteContratacionService $estudiantes,
        private readonly ActivacionCuentaService $activaciones
    ) {
    }


    /*
    |--------------------------------------------------------------------------
    | PROCESAR PAGO CONFIRMADO
    |--------------------------------------------------------------------------
    */

    public function procesarPago(Pago $pago): array
    {
        if (!$this->isHabilitado()) {

            return $this->resultado(
                self::RESULTADO_DESHABILITADO,
                $pago->orden_id,
                $pago->id
            );

        }

        return DB::transaction(function () use ($pago) {

            /*
            |--------------------------------------------------------------------------
            | Bloquear orden y pago
            |--------------------------------------------------------------------------
            */

            $orden = Orden::query()
                ->lockForUpdate()
                ->findOrFail($pago->orden_id);

            $pago = Pago::query()
                ->lockForUpdate()
                ->findOrFail($pago->id);

            $this->validarPago($pago, $orden);

            /*
            |--------------------------------------------------------------------------
            | Renovaciones de membresías
            |--------------------------------------------------------------------------
            |
            | Una renovación no debe generar una nueva cuenta
            | ni un nuevo enlace de activación.
            |
            */

            if ($pago->tipo === 'suscripcion_renovacion') {

                return $this->resultado(
                    self::RESULTADO_RENOVACION,
                    $orden->id,
                    $pago->id,
                    $orden->user_id
                );

            }

            /*
            |--------------------------------------------------------------------------
            | Procesar estudiante
            |--------------------------------------------------------------------------
            */

            $resultadoEstudiante = $this->estudiantes
                ->procesar($orden);

            if (
                $resultadoEstudiante['estado']
                === EstudianteContratacionService::
                    RESULTADO_PENDIENTE_TITULARIDAD
            ) {

                return $this->resultado(
                    self::RESULTADO_PENDIENTE_TITULARIDAD,
                    $orden->id,
                    $pago->id,
                    null,
                    null,
                    $resultadoEstudiante['motivo']
                );

            }

            if (
                $resultadoEstudiante['estado']
                === EstudianteContratacionService::
                    RESULTADO_REVISION_MANUAL
            ) {

                return $this->resultado(
                    self::RESULTADO_REVISION_MANUAL,
                    $orden->id,
                    $pago->id,
                    null,
                    null,
                    $resultadoEstudiante['motivo']
                );

            }

            /*
            |--------------------------------------------------------------------------
            | Recuperar usuario vinculado
            |--------------------------------------------------------------------------
            */

            if (empty($resultadoEstudiante['usuario_id'])) {

                throw new RuntimeException(
                    'No se obtuvo un usuario para la contratación.'
                );

            }

            $usuario = User::query()
                ->lockForUpdate()
                ->findOrFail(
                    $resultadoEstudiante['usuario_id']
                );

            $orden->refresh();

            $pago->refresh();

            $this->validarVinculacion(
                $usuario,
                $orden,
                $pago
            );

            /*
            |--------------------------------------------------------------------------
            | Usuario que requiere activación
            |--------------------------------------------------------------------------
            */

            if ($resultadoEstudiante['requiere_activacion']) {

                return $this->procesarActivacion(
                    $usuario,
                    $orden,
                    $pago,
                    $resultadoEstudiante['usuario_creado']
                );

            }

            /*
            |--------------------------------------------------------------------------
            | Usuario existente con correo verificado
            |--------------------------------------------------------------------------
            */

            if (!$usuario->hasVerifiedEmail()) {

                return $this->resultado(
                    self::RESULTADO_REVISION_MANUAL,
                    $orden->id,
                    $pago->id,
                    $usuario->id,
                    null,
                    'usuario_sin_email_verificado'
                );

            }

            return $this->resultado(
                self::RESULTADO_USUARIO_VINCULADO,
                $orden->id,
                $pago->id,
                $usuario->id
            );

        }, 3);
    }


    /*
    |--------------------------------------------------------------------------
    | PROCESAR ACTIVACIÓN DEL ESTUDIANTE
    |--------------------------------------------------------------------------
    */

    private function procesarActivacion(
        User $usuario,
        Orden $orden,
        Pago $pago,
        bool $usuarioCreado
    ): array {

        /*
        |--------------------------------------------------------------------------
        | Comprobar activaciones anteriores
        |--------------------------------------------------------------------------
        |
        | Una nueva notificación del mismo pago no debe
        | generar otro enlace ni invalidar el existente.
        |
        */

        $activacionExistente = $usuario
            ->activacionesCuenta()
            ->latest('id')
            ->first();

        if ($activacionExistente !== null) {

            return $this->resultado(
                self::RESULTADO_ACTIVACION_PENDIENTE,
                $orden->id,
                $pago->id,
                $usuario->id,
                $activacionExistente,
                match (true) {
                    !$activacionExistente->isVigente() =>
                        'enlace_no_vigente',
                    $activacionExistente->enviado_at !== null =>
                        'enlace_vigente',
                    $activacionExistente->ultimo_error_envio !== null =>
                        'envio_fallido',
                    $activacionExistente->tieneIntentosEnvio() =>
                        'envio_no_confirmado',
                    default => 'envio_pendiente',
                }
            );

        }

        /*
        |--------------------------------------------------------------------------
        | No activar cuentas preexistentes sin autorización
        |--------------------------------------------------------------------------
        */

        if (!$usuarioCreado) {

            return $this->resultado(
                self::RESULTADO_REVISION_MANUAL,
                $orden->id,
                $pago->id,
                $usuario->id,
                null,
                'cuenta_preexistente_sin_activacion'
            );

        }

        /*
        |--------------------------------------------------------------------------
        | Generar activación inicial
        |--------------------------------------------------------------------------
        */

        $datos = $this->activaciones->generar(
            $usuario,
            $orden
        );

        return $this->resultado(
            self::RESULTADO_ACTIVACION_GENERADA,
            $orden->id,
            $pago->id,
            $usuario->id,
            $datos['activacion'],
            null,
            true,
            $datos['token']
        );
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDACIÓN DEL PAGO
    |--------------------------------------------------------------------------
    */

    private function validarPago(
        Pago $pago,
        Orden $orden
    ): void {

        if ((int) $pago->orden_id !== (int) $orden->id) {

            throw new RuntimeException(
                'El pago no pertenece a la orden.'
            );

        }

        if (
            $pago->proveedor !== 'paypal'
            || !$pago->perteneceAlComercioActual()
        ) {

            throw new RuntimeException(
                'El pago pertenece a otro proveedor o comercio.'
            );

        }

        if (
            $pago->entorno === 'sandbox'
            && app()->environment('production')
        ) {

            throw new RuntimeException(
                'No se permiten pagos Sandbox en producción.'
            );

        }

        if (
            $pago->estado !== 'completado'
            || !$pago->tieneConfirmacion()
            || !$pago->tieneIdentificadorTransaccion()
            || $pago->importe <= 0
            || $pago->importe_reembolsado > 0
        ) {

            throw new RuntimeException(
                'El pago no reúne las condiciones de procesamiento.'
            );

        }

        if (
            !in_array($pago->tipo, [
                'unico',
                'suscripcion_inicial',
                'suscripcion_renovacion',
            ], true)
        ) {

            throw new RuntimeException(
                'El tipo de pago no es compatible.'
            );

        }

        if (
            $pago->tipo === 'unico'
            && !$orden->isPagoUnico()
        ) {

            throw new RuntimeException(
                'El pago individual no coincide con la orden.'
            );

        }

        if (
            in_array($pago->tipo, [
                'suscripcion_inicial',
                'suscripcion_renovacion',
            ], true)
            && !$orden->isSuscripcion()
        ) {

            throw new RuntimeException(
                'El pago de suscripción no coincide con la orden.'
            );

        }

        if (
            $pago->tipo !== 'suscripcion_renovacion'
            && (
                !$orden->isPagada()
                || !$orden->tienePagoConfirmado()
                || (string) $pago->importe
                    !== (string) $orden->total
                || $pago->moneda !== $orden->moneda
            )
        ) {

            throw new RuntimeException(
                'El pago no coincide con las condiciones de la orden.'
            );

        }
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDAR VINCULACIÓN COMERCIAL
    |--------------------------------------------------------------------------
    */

    private function validarVinculacion(
        User $usuario,
        Orden $orden,
        Pago $pago
    ): void {

        if (
            (int) $orden->user_id !== (int) $usuario->id
            || (int) $pago->user_id !== (int) $usuario->id
        ) {

            throw new RuntimeException(
                'La contratación no está correctamente vinculada.'
            );

        }

        if (
            !$usuario->isEstudianteActivo()
            || $usuario->hasAnyRole([
                'admin',
                'profesor',
            ])
        ) {

            throw new RuntimeException(
                'El usuario no está habilitado como estudiante.'
            );

        }

        if ($orden->isSuscripcion()) {

            $suscripcion = $orden->suscripcion()
                ->lockForUpdate()
                ->first();

            if (
                $suscripcion === null
                || (int) $suscripcion->user_id
                    !== (int) $usuario->id
                || (int) $pago->suscripcion_id
                    !== (int) $suscripcion->id
            ) {

                throw new RuntimeException(
                    'La suscripción no está correctamente vinculada.'
                );

            }

        }
    }


    /*
    |--------------------------------------------------------------------------
    | HABILITACIÓN
    |--------------------------------------------------------------------------
    */

    public function isHabilitado(): bool
    {
        return (bool) config(
            'contratacion.activacion.automatica',
            false
        );
    }


    /*
    |--------------------------------------------------------------------------
    | RESULTADO DEL PROCESAMIENTO
    |--------------------------------------------------------------------------
    |
    | El token original solamente se devuelve cuando se
    | genera una activación nueva.
    |
    | Este resultado es de uso interno. No debe enviarse
    | al navegador, registrarse en logs ni almacenarse.
    |
    */

    private function resultado(
        string $estado,
        int $ordenId,
        int $pagoId,
        ?int $usuarioId = null,
        ?ActivacionCuenta $activacion = null,
        ?string $motivo = null,
        bool $usuarioCreado = false,
        ?string $token = null
    ): array {

        return [

            'estado' => $estado,

            'orden_id' => $ordenId,

            'pago_id' => $pagoId,

            'usuario_id' => $usuarioId,

            'usuario_creado' => $usuarioCreado,

            'activacion_id' => $activacion?->id,

            'activacion_uuid' => $activacion?->uuid,

            'activacion_vigente' =>
                $activacion?->isVigente() ?? false,

            'requiere_envio_activacion' =>
                $estado === self::RESULTADO_ACTIVACION_GENERADA
                && $token !== null,

            'requiere_reenvio' =>
                $estado === self::RESULTADO_ACTIVACION_PENDIENTE
                && (
                    !($activacion?->isVigente() ?? false)
                    || $activacion?->enviado_at === null
                ),

            'requiere_verificacion_titularidad' =>
                $estado === self::RESULTADO_PENDIENTE_TITULARIDAD,

            'requiere_revision_manual' =>
                $estado === self::RESULTADO_REVISION_MANUAL,

            'motivo' => $motivo,

            'token' => $token,

        ];
    }
}