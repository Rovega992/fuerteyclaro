<?php

namespace App\Services;

use App\Models\Pago;
use App\Services\Academico\CreditoClaseService;
use App\Services\Academico\PeriodoMembresiaService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class PostPagoContratacionService
{
    /*
    |--------------------------------------------------------------------------
    | ESTADOS DEL PROCESAMIENTO
    |--------------------------------------------------------------------------
    */

    public const ESTADO_COMPLETADO = 'completado';

    public const ESTADO_DESHABILITADO = 'deshabilitado';

    public const ESTADO_PENDIENTE = 'pendiente';

    public const ESTADO_FALLIDO = 'fallido';


    /*
    |--------------------------------------------------------------------------
    | SERVICIOS
    |--------------------------------------------------------------------------
    */

    public function __construct(
        private readonly ProcesamientoContratacionService $procesamiento,
        private readonly EnvioActivacionCuentaService $envios,
        private readonly CreditoClaseService $creditos,
        private readonly PeriodoMembresiaService $periodos
    ) {
    }


    /*
    |--------------------------------------------------------------------------
    | PROCESAMIENTO POSTERIOR AL PAGO
    |--------------------------------------------------------------------------
    |
    | Este método debe ejecutarse después de confirmar
    | definitivamente la transacción financiera.
    |
    | No realiza solicitudes de cobro a PayPal.
    |
    */

    public function procesar(Pago $pago): array
    {
        $this->validarFueraDeTransaccion();

        if (!$pago->exists) {

            throw new RuntimeException(
                'El pago debe estar registrado.'
            );

        }

        if (!$this->procesamiento->isHabilitado()) {

            return $this->resultado(
                self::ESTADO_DESHABILITADO,
                $pago
            );

        }

        /*
        |--------------------------------------------------------------------------
        | PROCESAR CONTRATACIÓN
        |--------------------------------------------------------------------------
        */

        try {

            $pago = Pago::query()->findOrFail($pago->id);

            $resultado = $this->procesamiento
                ->procesarPago($pago);

        } catch (Throwable $exception) {

            $this->registrarError(
                $pago,
                'procesamiento_contratacion',
                $exception
            );

            return $this->resultado(
                self::ESTADO_FALLIDO,
                $pago,
                motivo: 'error_procesamiento_contratacion'
            );

        }

        /*
        |--------------------------------------------------------------------------
        | PROCESAMIENTO DESHABILITADO
        |--------------------------------------------------------------------------
        */

        if (
            $resultado['estado']
            === ProcesamientoContratacionService::
                RESULTADO_DESHABILITADO
        ) {

            return $this->resultado(
                self::ESTADO_DESHABILITADO,
                $pago
            );

        }

        /*
        |--------------------------------------------------------------------------
        | CONTRATACIONES PENDIENTES DE REVISIÓN
        |--------------------------------------------------------------------------
        */

        if (
            !empty($resultado['requiere_revision_manual'])
            || !empty(
                $resultado['requiere_verificacion_titularidad']
            )
        ) {

            return $this->resultado(
                self::ESTADO_PENDIENTE,
                $pago,
                $resultado,
                motivo: $resultado['motivo'] ?? null
            );

        }

        /*
        |--------------------------------------------------------------------------
        | GENERACIÓN DE DERECHOS ACADÉMICOS
        |--------------------------------------------------------------------------
        */

        $errorAcademico = null;

        $etapaAcademica = $pago->isPagoUnico()
            ? 'generacion_creditos_individuales'
            : 'generacion_periodo_membresia';

        try {
            if ($pago->isPagoUnico()) {
                $this->creditos->generarDesdePago($pago->id);
            } elseif ($pago->isSuscripcion()) {
                $this->periodos->generarDesdePago($pago->id);
            }
        } catch (Throwable $exception) {
            $errorAcademico = 'error_' . $etapaAcademica;

            $this->registrarError(
                $pago,
                $etapaAcademica,
                $exception
            );
        }

        // Las renovaciones no requieren un nuevo envío de activación.
        if ($pago->isRenovacion()) {
            return $this->resultado(
                $errorAcademico ? self::ESTADO_PENDIENTE : self::ESTADO_COMPLETADO,
                $pago,
                $resultado,
                motivo: $errorAcademico
            );
        }

        /*
        |--------------------------------------------------------------------------
        | ENVÍO DE ACTIVACIÓN
        |--------------------------------------------------------------------------
        |
        | Adaptamos los nombres de los campos internos
        | al contrato esperado por el servicio de envío.
        |
        | El token nunca forma parte del resultado final.
        |
        */

        try {

            $datosEnvio = [

                'orden_id' =>
                    $resultado['orden_id'],

                'usuario_id' =>
                    $resultado['usuario_id'],

                'activacion_id' =>
                    $resultado['activacion_id'],

                'requiere_envio_activacion' =>
                    $resultado['requiere_envio_activacion'],

                'requiere_reenvio_activacion' =>
                    $resultado['requiere_reenvio'],

                'token_activacion' =>
                    $resultado['token'],

            ];

            $resultadoEnvio = $this->envios
                ->enviarDesdeProcesamiento($datosEnvio);

        } catch (Throwable $exception) {

            $this->registrarError(
                $pago,
                'envio_activacion',
                $exception
            );

            return $this->resultado(
                self::ESTADO_PENDIENTE,
                $pago,
                $resultado,
                motivo: 'error_envio_activacion',
                requiereReenvio: true
            );

        } finally {

            unset(
                $datosEnvio,
                $resultado['token']
            );

        }

        /*
        |--------------------------------------------------------------------------
        | EVALUAR RESULTADO DEL ENVÍO
        |--------------------------------------------------------------------------
        */

        if (
            !empty($resultadoEnvio['fallido'])
            || !empty($resultadoEnvio['requiere_reenvio'])
        ) {

            return $this->resultado(
                self::ESTADO_PENDIENTE,
                $pago,
                $resultado,
                $resultadoEnvio,
                motivo: 'requiere_reenvio_activacion',
                requiereReenvio: true
            );

        }

        if (
            !empty($resultado['requiere_envio_activacion'])
            && empty($resultadoEnvio['enviado'])
        ) {

            return $this->resultado(
                self::ESTADO_PENDIENTE,
                $pago,
                $resultado,
                $resultadoEnvio,
                motivo: 'envio_no_confirmado'
            );

        }

        /*
        |--------------------------------------------------------------------------
        | EVALUAR RESULTADO ACADÉMICO
        |--------------------------------------------------------------------------
        */

        if ($errorAcademico) {
            return $this->resultado(
                self::ESTADO_PENDIENTE,
                $pago,
                $resultado,
                $resultadoEnvio,
                motivo: $errorAcademico
            );
        }

        /*
        |--------------------------------------------------------------------------
        | PROCESAMIENTO COMPLETADO
        |--------------------------------------------------------------------------
        */

        return $this->resultado(
            self::ESTADO_COMPLETADO,
            $pago,
            $resultado,
            $resultadoEnvio
        );
    }


    /*
    |--------------------------------------------------------------------------
    | REPROCESAR CONTRATACIÓN
    |--------------------------------------------------------------------------
    |
    | Recupera un pago existente y vuelve a ejecutar
    | únicamente el procesamiento posterior al pago.
    |
    | No genera nuevos cobros ni operaciones financieras.
    |
    */

    public function reprocesar(int $pagoId): array
    {
        $this->validarFueraDeTransaccion();

        $pago = Pago::query()->findOrFail($pagoId);

        return $this->procesar($pago);
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDAR TRANSACCIÓN
    |--------------------------------------------------------------------------
    */

    private function validarFueraDeTransaccion(): void
    {
        if (DB::transactionLevel() > 0) {

            throw new RuntimeException(
                'El procesamiento posterior al pago debe '
                . 'ejecutarse fuera de una transacción.'
            );

        }
    }


    /*
    |--------------------------------------------------------------------------
    | REGISTRO SEGURO DE ERRORES
    |--------------------------------------------------------------------------
    |
    | No registramos mensajes originales de excepciones,
    | tokens, contraseñas ni enlaces de activación.
    |
    */

    private function registrarError(
        Pago $pago,
        string $etapa,
        Throwable $exception
    ): void {

        Log::error(
            'Error en el procesamiento posterior al pago.',
            [
                'pago_id' => $pago->id,
                'orden_id' => $pago->orden_id,
                'etapa' => $etapa,
                'tipo_error' => get_class($exception),
            ]
        );
    }


    /*
    |--------------------------------------------------------------------------
    | RESULTADO SEGURO
    |--------------------------------------------------------------------------
    |
    | Construimos explícitamente los campos permitidos.
    | Nunca devolvemos el resultado interno completo.
    |
    */

    private function resultado(
        string $estado,
        Pago $pago,
        ?array $procesamiento = null,
        ?array $envio = null,
        ?string $motivo = null,
        bool $requiereReenvio = false
    ): array {

        return [

            'estado' => $estado,

            'pago_id' => $pago->id,

            'orden_id' => $pago->orden_id,

            'usuario_id' =>
                $procesamiento['usuario_id'] ?? null,

            'usuario_creado' =>
                $procesamiento['usuario_creado'] ?? false,

            'estado_procesamiento' =>
                $procesamiento['estado'] ?? null,

            'activacion_id' =>
                $procesamiento['activacion_id'] ?? null,

            'estado_envio' =>
                $envio['estado'] ?? null,

            'correo_enviado' =>
                $envio['enviado'] ?? false,

            'requiere_reenvio' =>
                $requiereReenvio
                || ($procesamiento['requiere_reenvio'] ?? false)
                || ($envio['requiere_reenvio'] ?? false),

            'requiere_revision_manual' =>
                $procesamiento['requiere_revision_manual']
                ?? false,

            'requiere_verificacion_titularidad' =>
                $procesamiento[
                    'requiere_verificacion_titularidad'
                ] ?? false,

            'completado' =>
                $estado === self::ESTADO_COMPLETADO,

            'pendiente' =>
                $estado === self::ESTADO_PENDIENTE,

            'fallido' =>
                $estado === self::ESTADO_FALLIDO,

            'motivo' => $motivo,

        ];
    }
}
