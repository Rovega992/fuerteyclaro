<?php

namespace App\Services;

use App\Models\Estudiante;
use App\Models\Orden;
use App\Models\Pago;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class EstudianteContratacionService
{
    /*
    |--------------------------------------------------------------------------
    | RESULTADOS DEL PROCESAMIENTO
    |--------------------------------------------------------------------------
    */

    public const RESULTADO_CREADO = 'creado';

    public const RESULTADO_EXISTENTE = 'existente';

    public const RESULTADO_PENDIENTE_TITULARIDAD =
        'pendiente_titularidad';

    public const RESULTADO_REVISION_MANUAL =
        'revision_manual';


    /*
    |--------------------------------------------------------------------------
    | IDENTIFICAR O CREAR ESTUDIANTE
    |--------------------------------------------------------------------------
    */

    public function procesar(Orden $orden): array
    {
        if (!config('contratacion.activacion.automatica')) {

            throw new RuntimeException(
                'La creación automática de estudiantes está deshabilitada.'
            );

        }

        return DB::transaction(function () use ($orden) {

            $orden = Orden::query()
                ->lockForUpdate()
                ->findOrFail($orden->id);

            $pago = $this->obtenerPagoValido($orden);

            $email = $this->normalizarEmail(
                $orden->email_comprador
            );

            /*
            |--------------------------------------------------------------------------
            | ORDEN CON USUARIO VINCULADO
            |--------------------------------------------------------------------------
            */

            if ($orden->tieneUsuarioVinculado()) {

                $usuario = User::query()
                    ->lockForUpdate()
                    ->findOrFail($orden->user_id);

                if (!$this->usuarioCompatible($usuario)) {

                    return $this->resultado(
                        self::RESULTADO_REVISION_MANUAL,
                        $orden,
                        null,
                        'usuario_no_habilitado'
                    );

                }

                if (
                    $this->normalizarEmail($usuario->email)
                    !== $email
                ) {

                    return $this->resultado(
                        self::RESULTADO_REVISION_MANUAL,
                        $orden,
                        null,
                        'email_no_coincidente'
                    );

                }

                $this->vincularRegistros(
                    $orden,
                    $usuario,
                    $pago
                );

                return $this->resultado(
                    self::RESULTADO_EXISTENTE,
                    $orden,
                    $usuario
                );

            }

            /*
            |--------------------------------------------------------------------------
            | BUSCAR CUENTA EXISTENTE
            |--------------------------------------------------------------------------
            */

            $usuario = User::query()
                ->where('email', $email)
                ->lockForUpdate()
                ->first();

            if ($usuario !== null) {

                if (!$this->usuarioCompatible($usuario)) {

                    return $this->resultado(
                        self::RESULTADO_REVISION_MANUAL,
                        $orden,
                        null,
                        'cuenta_existente_incompatible'
                    );

                }

                /*
                | Una coincidencia de correo no demuestra
                | la titularidad de una cuenta existente.
                */

                return $this->resultado(
                    self::RESULTADO_PENDIENTE_TITULARIDAD,
                    $orden,
                    null,
                    'requiere_verificacion_titularidad'
                );

            }

            /*
            |--------------------------------------------------------------------------
            | CREAR NUEVO ESTUDIANTE
            |--------------------------------------------------------------------------
            */

            $usuario = $this->crearUsuario(
                $orden,
                $email
            );

            $this->asignarRolEstudiante($usuario);

            $this->crearPerfilEstudiante($usuario);

            $this->vincularRegistros(
                $orden,
                $usuario,
                $pago
            );

            return $this->resultado(
                self::RESULTADO_CREADO,
                $orden,
                $usuario
            );

        }, 3);
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDAR ORDEN Y PAGO
    |--------------------------------------------------------------------------
    */

    private function obtenerPagoValido(Orden $orden): Pago
    {
        if (
            !$orden->isPagada()
            || !$orden->tienePagoConfirmado()
            || !$orden->items()->exists()
            || !$orden->tieneTerminosAceptados()
            || !$orden->tienePrivacidadAceptada()
            || $orden->total <= 0
        ) {

            throw new RuntimeException(
                'La orden no reúne las condiciones de procesamiento.'
            );

        }

        if (
            !$orden->isPagoUnico()
            && !$orden->isSuscripcion()
        ) {

            throw new RuntimeException(
                'El tipo de contratación no es válido.'
            );

        }

        $tipoPago = $orden->isSuscripcion()
            ? 'suscripcion_inicial'
            : 'unico';

        $pagos = $orden->pagos()
            ->where('tipo', $tipoPago)
            ->where('proveedor', 'paypal')
            ->where('estado', 'completado')
            ->whereNotNull('confirmado_at')
            ->where('importe_reembolsado', '0.00')
            ->where('importe', $orden->total)
            ->where('moneda', $orden->moneda)
            ->lockForUpdate()
            ->get();

        if ($pagos->count() !== 1) {

            throw new RuntimeException(
                'No existe un único pago confirmado válido.'
            );

        }

        $pago = $pagos->first();

        if (
            !$pago->tieneConfirmacion()
            || !$pago->tieneIdentificadorTransaccion()
            || !$pago->perteneceAlComercioActual()
        ) {

            throw new RuntimeException(
                'El pago no reúne las condiciones de seguridad.'
            );

        }

        if (
            $pago->entorno === 'sandbox'
            && app()->environment('production')
        ) {

            throw new RuntimeException(
                'No se permiten activaciones Sandbox en producción.'
            );

        }

        return $pago;
    }


    /*
    |--------------------------------------------------------------------------
    | NORMALIZACIÓN DEL CORREO ELECTRÓNICO
    |--------------------------------------------------------------------------
    */

    private function normalizarEmail(string $email): string
    {
        $email = Str::lower(trim($email));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

            throw new RuntimeException(
                'El correo electrónico del comprador no es válido.'
            );

        }

        return $email;
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDAR COMPATIBILIDAD DEL USUARIO
    |--------------------------------------------------------------------------
    */

    private function usuarioCompatible(User $usuario): bool
    {
        return $usuario->isActivo()
            && !$usuario->hasAnyRole([
                'admin',
                'profesor',
            ])
            && $usuario->isEstudianteActivo();
    }


    /*
    |--------------------------------------------------------------------------
    | CREAR USUARIO
    |--------------------------------------------------------------------------
    */

    private function crearUsuario(
        Orden $orden,
        string $email
    ): User {

        $nombre = trim($orden->nombre_comprador);

        if ($nombre === '') {

            throw new RuntimeException(
                'El nombre del comprador no es válido.'
            );

        }

        $idioma = in_array(
            $orden->idioma,
            ['es', 'en'],
            true
        ) ? $orden->idioma : 'es';

        $zonaHoraria = $orden->zona_horaria ?: 'UTC';

        if (
            !in_array(
                $zonaHoraria,
                timezone_identifiers_list(
                    \DateTimeZone::ALL_WITH_BC
                ),
                true
            )
            && $zonaHoraria !== 'UTC'
        ) {

            $zonaHoraria = 'UTC';

        }

        $usuario = new User();

        $usuario->name = $nombre;

        $usuario->email = $email;

        /*
        |--------------------------------------------------------------------------
        | Contraseña provisional
        |--------------------------------------------------------------------------
        |
        | Se genera un valor aleatorio que nunca será
        | comunicado al estudiante.
        |
        | El cast "hashed" del modelo User se encarga
        | de almacenar únicamente su hash.
        |
        */

        $usuario->password = bin2hex(random_bytes(32));

        $usuario->telefono = $orden->telefono_comprador;

        $usuario->pais = $orden->pais_comprador;

        $usuario->idioma = $idioma;

        $usuario->zona_horaria = $zonaHoraria;

        $usuario->activo = true;

        $usuario->email_verified_at = null;

        $usuario->remember_token = null;

        $usuario->save();

        return $usuario;
    }


    /*
    |--------------------------------------------------------------------------
    | ASIGNAR ROL ESTUDIANTE
    |--------------------------------------------------------------------------
    */

    private function asignarRolEstudiante(
        User $usuario
    ): void {

        $rol = Role::query()
            ->where('codigo', 'estudiante')
            ->firstOrFail();

        $usuario->roles()->syncWithoutDetaching([
            $rol->id,
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | CREAR PERFIL ACADÉMICO
    |--------------------------------------------------------------------------
    */

    private function crearPerfilEstudiante(
        User $usuario
    ): Estudiante {

        $estudiante = new Estudiante();

        $estudiante->user_id = $usuario->id;

        $estudiante->idioma_nativo = null;

        $estudiante->nivel_espanol = null;

        $estudiante->objetivos = null;

        $estudiante->intereses = null;

        $estudiante->fecha_alta = now()->toDateString();

        $estudiante->activo = true;

        $estudiante->save();

        return $estudiante;
    }


    /*
    |--------------------------------------------------------------------------
    | VINCULAR REGISTROS COMERCIALES
    |--------------------------------------------------------------------------
    */

    private function vincularRegistros(
        Orden $orden,
        User $usuario,
        Pago $pago
    ): void {

        if (
            $orden->user_id !== null
            && (int) $orden->user_id !== (int) $usuario->id
        ) {

            throw new RuntimeException(
                'La orden pertenece a otro usuario.'
            );

        }

        if (
            $pago->user_id !== null
            && (int) $pago->user_id !== (int) $usuario->id
        ) {

            throw new RuntimeException(
                'El pago pertenece a otro usuario.'
            );

        }

        /*
        |--------------------------------------------------------------------------
        | Validar suscripción
        |--------------------------------------------------------------------------
        */

        $suscripcion = $orden->suscripcion()
            ->lockForUpdate()
            ->first();

        if ($orden->isSuscripcion()) {

            if ($suscripcion === null) {

                throw new RuntimeException(
                    'La orden no posee una suscripción asociada.'
                );

            }

            if (
                (int) $pago->suscripcion_id
                !== (int) $suscripcion->id
            ) {

                throw new RuntimeException(
                    'El pago no pertenece a la suscripción.'
                );

            }

        } elseif (
            $suscripcion !== null
            || $pago->suscripcion_id !== null
        ) {

            throw new RuntimeException(
                'La orden individual posee una suscripción incompatible.'
            );

        }

        if (
            $suscripcion !== null
            && $suscripcion->user_id !== null
            && (int) $suscripcion->user_id !== (int) $usuario->id
        ) {

            throw new RuntimeException(
                'La suscripción pertenece a otro usuario.'
            );

        }

        /*
        |--------------------------------------------------------------------------
        | Validar todos los pagos asociados
        |--------------------------------------------------------------------------
        */

        $pagos = $orden->pagos()
            ->lockForUpdate()
            ->get();

        foreach ($pagos as $pagoAsociado) {

            if (
                $pagoAsociado->user_id !== null
                && (int) $pagoAsociado->user_id
                    !== (int) $usuario->id
            ) {

                throw new RuntimeException(
                    'Existe un pago vinculado a otro usuario.'
                );

            }

            if (
                $pagoAsociado->proveedor !== $pago->proveedor
                || $pagoAsociado->entorno !== $pago->entorno
                || $pagoAsociado->merchant_id !== $pago->merchant_id
            ) {

                throw new RuntimeException(
                    'Existe un pago de otro entorno o comercio.'
                );

            }

            if (
                $suscripcion !== null
                && (int) $pagoAsociado->suscripcion_id
                    !== (int) $suscripcion->id
            ) {

                throw new RuntimeException(
                    'Existe un pago de otra suscripción.'
                );

            }

            if (
                $suscripcion === null
                && $pagoAsociado->suscripcion_id !== null
            ) {

                throw new RuntimeException(
                    'Existe un pago con suscripción incompatible.'
                );

            }

        }

        /*
        |--------------------------------------------------------------------------
        | Vincular orden
        |--------------------------------------------------------------------------
        */

        if ($orden->user_id === null) {

            $orden->user_id = $usuario->id;

            $orden->save();

        }

        /*
        |--------------------------------------------------------------------------
        | Vincular pagos
        |--------------------------------------------------------------------------
        */

        foreach ($pagos as $pagoAsociado) {

            if ($pagoAsociado->user_id === null) {

                $pagoAsociado->user_id = $usuario->id;

                $pagoAsociado->save();

            }

        }

        /*
        |--------------------------------------------------------------------------
        | Vincular suscripción
        |--------------------------------------------------------------------------
        */

        if (
            $suscripcion !== null
            && $suscripcion->user_id === null
        ) {

            $suscripcion->user_id = $usuario->id;

            $suscripcion->save();

        }
    }


    /*
    |--------------------------------------------------------------------------
    | RESULTADO DEL PROCESAMIENTO
    |--------------------------------------------------------------------------
    */

    private function resultado(
        string $estado,
        Orden $orden,
        ?User $usuario = null,
        ?string $motivo = null
    ): array {

        $requiereActivacion = $usuario !== null
            && !$usuario->hasVerifiedEmail()
            && (
                $estado === self::RESULTADO_CREADO
                || $usuario->tieneActivacionPendiente()
            );

        return [

            'estado' => $estado,

            'orden_id' => $orden->id,

            'orden_uuid' => $orden->uuid,

            'usuario_id' => $usuario?->id,

            'usuario_creado' =>
                $estado === self::RESULTADO_CREADO,

            'requiere_activacion' => $requiereActivacion,

            'requiere_verificacion_titularidad' =>
                $estado === self::RESULTADO_PENDIENTE_TITULARIDAD,

            'requiere_revision_manual' =>
                $estado === self::RESULTADO_REVISION_MANUAL,

            'motivo' => $motivo,

        ];
    }
}