<?php

namespace App\Services;

use App\Models\ActivacionCuenta;
use App\Models\User;
use App\Notifications\ActivacionCuentaNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class EnvioActivacionCuentaService
{
    /*
    |--------------------------------------------------------------------------
    | ESTADOS DEL ENVÍO
    |--------------------------------------------------------------------------
    */

    public const ESTADO_ENVIADO = 'enviado';

    public const ESTADO_FALLIDO = 'fallido';

    public const ESTADO_OMITIDO = 'omitido';

    public const ESTADO_REENVIO_REQUERIDO =
        'reenvio_requerido';


    /*
    |--------------------------------------------------------------------------
    | SERVICIOS
    |--------------------------------------------------------------------------
    */

    public function __construct(
        private ActivacionCuentaService $activaciones
    ) {
    }


    /*
    |--------------------------------------------------------------------------
    | ENVIAR ACTIVACIÓN
    |--------------------------------------------------------------------------
    |
    | El envío se realiza fuera de las transacciones
    | que crean usuarios y procesan contrataciones.
    |
    */

    public function enviar(
        ActivacionCuenta $activacion,
        #[\SensitiveParameter]
        string $token
    ): array {

        $this->validarFueraDeTransaccion();

        /*
        |--------------------------------------------------------------------------
        | REGISTRAR INTENTO DE ENVÍO
        |--------------------------------------------------------------------------
        */

        $activacion = DB::transaction(function () use (
            $activacion,
            $token
        ) {

            $usuario = User::query()
                ->lockForUpdate()
                ->findOrFail($activacion->user_id);

            $activacion = ActivacionCuenta::query()
                ->lockForUpdate()
                ->findOrFail($activacion->id);

            if (
                (int) $activacion->user_id
                !== (int) $usuario->id
            ) {

                throw new RuntimeException(
                    'El destinatario de la activación no es válido.'
                );

            }

            if (
                !$this->activaciones->validarEnlace(
                    $activacion,
                    $token
                )
            ) {

                throw new RuntimeException(
                    'El enlace de activación no es válido.'
                );

            }

            /*
            |--------------------------------------------------------------------------
            | EVITAR ENVÍOS DUPLICADOS
            |--------------------------------------------------------------------------
            |
            | Cada enlace admite un único intento de envío.
            | Si falla, deberá generarse un enlace nuevo.
            |
            */

            if (
                $activacion->tieneEnvioRegistrado()
                || $activacion->tieneIntentosEnvio()
            ) {

                return null;

            }

            $activacion->intentos_envio++;

            $activacion->ultimo_intento_envio_at = now();

            $activacion->ultimo_error_envio = null;

            $activacion->save();

            return $activacion;

        }, 3);

        if ($activacion === null) {

            return $this->resultado(
                self::ESTADO_OMITIDO,
                motivo: 'envio_previamente_intentado'
            );

        }

        /*
        |--------------------------------------------------------------------------
        | ENVIAR NOTIFICACIÓN
        |--------------------------------------------------------------------------
        |
        | No mantenemos bloqueos de base de datos
        | mientras nos comunicamos con el servidor de correo.
        |
        */

        try {

            $usuario = User::query()
                ->findOrFail($activacion->user_id);

            if (
                !$this->activaciones->validarEnlace(
                    $activacion,
                    $token
                )
            ) {

                throw new RuntimeException(
                    'La activación dejó de ser válida.'
                );

            }

            $usuario->notifyNow(
                new ActivacionCuentaNotification(
                    $activacion,
                    $token
                ),
                ['mail']
            );

        } catch (Throwable $exception) {

            return $this->registrarFallo(
                $activacion,
                $exception
            );

        }

        /*
        |--------------------------------------------------------------------------
        | REGISTRAR ENVÍO EXITOSO
        |--------------------------------------------------------------------------
        */

        return $this->registrarEnvio($activacion);
    }


    /*
    |--------------------------------------------------------------------------
    | ENVIAR DESDE EL PROCESAMIENTO DE UNA CONTRATACIÓN
    |--------------------------------------------------------------------------
    */

    public function enviarDesdeProcesamiento(
        #[\SensitiveParameter]
        array $resultadoProcesamiento
    ): array {

        $this->validarFueraDeTransaccion();

        if (
            empty(
                $resultadoProcesamiento['requiere_envio_activacion']
            )
        ) {

            if (
                !empty(
                    $resultadoProcesamiento['requiere_reenvio_activacion']
                )
            ) {

                return $this->resultado(
                    self::ESTADO_REENVIO_REQUERIDO,
                    motivo: 'requiere_nuevo_enlace'
                );

            }

            return $this->resultado(
                self::ESTADO_OMITIDO,
                motivo: 'no_requiere_envio'
            );

        }

        $activacionId =
            $resultadoProcesamiento['activacion_id'] ?? null;

        $token =
            $resultadoProcesamiento['token_activacion'] ?? null;

        if (
            empty($activacionId)
            || !is_string($token)
            || $token === ''
        ) {

            throw new RuntimeException(
                'Los datos del envío de activación son incompletos.'
            );

        }

        $activacion = ActivacionCuenta::query()
            ->findOrFail($activacionId);

        if (
            (int) $activacion->user_id
            !== (int) ($resultadoProcesamiento['usuario_id'] ?? 0)
        ) {

            throw new RuntimeException(
                'El usuario del procesamiento no coincide.'
            );

        }

        if (
            (int) $activacion->orden_id
            !== (int) ($resultadoProcesamiento['orden_id'] ?? 0)
        ) {

            throw new RuntimeException(
                'La orden del procesamiento no coincide.'
            );

        }

        return $this->enviar(
            $activacion,
            $token
        );
    }


    /*
    |--------------------------------------------------------------------------
    | REENVIAR ACTIVACIÓN
    |--------------------------------------------------------------------------
    |
    | Nunca se reutiliza el token original.
    | Se genera una nueva activación y se revocan
    | los enlaces pendientes anteriores.
    |
    */

    public function reenviar(User $usuario): array
    {
        $this->validarFueraDeTransaccion();

        $resultado = $this->activaciones
            ->regenerar($usuario);

        return $this->enviar(
            $resultado['activacion'],
            $resultado['token']
        );
    }


    /*
    |--------------------------------------------------------------------------
    | REGISTRAR ENVÍO EXITOSO
    |--------------------------------------------------------------------------
    */

    private function registrarEnvio(
        ActivacionCuenta $activacion
    ): array {

        $activacion = DB::transaction(function () use (
            $activacion
        ) {

            $activacion = ActivacionCuenta::query()
                ->lockForUpdate()
                ->findOrFail($activacion->id);

            $activacion->enviado_at =
                $activacion->enviado_at ?? now();

            $activacion->ultimo_error_envio = null;

            $activacion->save();

            return $activacion;

        }, 3);

        Log::info(
            'Notificación de activación procesada por el canal de correo.',
            [
                'activacion_uuid' => $activacion->uuid,
                'usuario_id' => $activacion->user_id,
                'orden_id' => $activacion->orden_id,
            ]
        );

        return $this->resultado(
            self::ESTADO_ENVIADO,
            $activacion
        );
    }


    /*
    |--------------------------------------------------------------------------
    | REGISTRAR ERROR DE ENVÍO
    |--------------------------------------------------------------------------
    */

    private function registrarFallo(
        ActivacionCuenta $activacion,
        Throwable $exception
    ): array {

        $activacion = DB::transaction(function () use (
            $activacion
        ) {

            $activacion = ActivacionCuenta::query()
                ->lockForUpdate()
                ->findOrFail($activacion->id);

            $activacion->ultimo_error_envio =
                'No se pudo confirmar el envío de la notificación.';

            $activacion->save();

            return $activacion;

        }, 3);

        /*
        |--------------------------------------------------------------------------
        | REGISTRO SEGURO DEL ERROR
        |--------------------------------------------------------------------------
        |
        | No registramos el token, la URL de activación,
        | el contenido del correo ni el mensaje original
        | de la excepción.
        |
        */

        Log::warning(
            'No se pudo confirmar el envío de la activación.',
            [
                'activacion_uuid' => $activacion->uuid,
                'usuario_id' => $activacion->user_id,
                'orden_id' => $activacion->orden_id,
                'tipo_error' => get_class($exception),
            ]
        );

        return $this->resultado(
            self::ESTADO_FALLIDO,
            $activacion,
            'error_envio_correo'
        );
    }


    /*
    |--------------------------------------------------------------------------
    | PROTECCIÓN DE TRANSACCIONES
    |--------------------------------------------------------------------------
    */

    private function validarFueraDeTransaccion(): void
    {
        if (DB::transactionLevel() > 0) {

            throw new RuntimeException(
                'El envío debe realizarse fuera de una transacción.'
            );

        }
    }


    /*
    |--------------------------------------------------------------------------
    | RESULTADO DEL ENVÍO
    |--------------------------------------------------------------------------
    |
    | El resultado no contiene tokens, contraseñas
    | ni enlaces privados de activación.
    |
    */

    private function resultado(
        string $estado,
        ?ActivacionCuenta $activacion = null,
        ?string $motivo = null
    ): array {

        return [

            'estado' => $estado,

            'activacion_id' => $activacion?->id,

            'activacion_uuid' => $activacion?->uuid,

            'usuario_id' => $activacion?->user_id,

            'orden_id' => $activacion?->orden_id,

            'enviado' =>
                $estado === self::ESTADO_ENVIADO,

            'fallido' =>
                $estado === self::ESTADO_FALLIDO,

            'omitido' =>
                $estado === self::ESTADO_OMITIDO,

            'requiere_reenvio' =>
                in_array(
                    $estado,
                    [
                        self::ESTADO_FALLIDO,
                        self::ESTADO_REENVIO_REQUERIDO,
                    ],
                    true
                ),

            'intentos_envio' =>
                $activacion?->intentos_envio ?? 0,

            'enviado_at' =>
                $activacion?->enviado_at?->toIso8601String(),

            'motivo' => $motivo,

        ];
    }
}