<?php

namespace App\Services;

use App\Models\ActivacionCuenta;
use App\Models\Orden;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class ActivacionCuentaService
{
    /*
    |--------------------------------------------------------------------------
    | GENERACIÓN DE ACTIVACIONES
    |--------------------------------------------------------------------------
    */

    public function generar(
        User $usuario,
        Orden $orden
    ): array {

        return DB::transaction(function () use ($usuario, $orden) {

            $orden = Orden::query()
                ->lockForUpdate()
                ->findOrFail($orden->id);

            $usuario = User::query()
                ->lockForUpdate()
                ->findOrFail($usuario->id);

            $this->validarUsuario($usuario);

            $this->validarOrden($usuario, $orden);

            $this->validarLimitesGeneracion($usuario);

            $this->revocarPendientes($usuario);

            $token = ActivacionCuenta::generarToken();

            $activacion = new ActivacionCuenta();

            $activacion->user_id = $usuario->id;

            $activacion->orden_id = $orden->id;

            $activacion->email = $usuario->email;

            $activacion->token_hash =
                ActivacionCuenta::generarHashToken($token);

            $activacion->estado =
                ActivacionCuenta::ESTADO_PENDIENTE;

            $activacion->vence_at = now()->addHours(
                $this->getVencimientoHoras()
            );

            $activacion->save();

            return [
                'activacion' => $activacion,
                'token' => $token,
            ];

        }, 3);
    }


    /*
    |--------------------------------------------------------------------------
    | REGENERACIÓN DE ACTIVACIONES
    |--------------------------------------------------------------------------
    */

    public function regenerar(User $usuario): array
    {
        if (!config('contratacion.activacion.reenvio.habilitado')) {

            throw new RuntimeException(
                'El reenvío de activaciones está deshabilitado.'
            );

        }

        $activacion = $usuario
            ->activacionesCuenta()
            ->latest('id')
            ->first();

        if ($activacion === null) {

            throw new RuntimeException(
                'El usuario no posee una activación registrada.'
            );

        }

        return $this->generar(
            $usuario,
            $activacion->orden
        );
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDACIÓN DEL USUARIO
    |--------------------------------------------------------------------------
    */

    private function validarUsuario(User $usuario): void
    {
        if (!$usuario->isActivo()) {

            throw new RuntimeException(
                'La cuenta del usuario está deshabilitada.'
            );

        }

        if (
            $usuario->hasAnyRole([
                'admin',
                'profesor',
            ])
        ) {

            throw new RuntimeException(
                'El usuario posee un rol incompatible con la activación.'
            );

        }

        if (!$usuario->isEstudianteActivo()) {

            throw new RuntimeException(
                'El usuario no posee un perfil de estudiante activo.'
            );

        }

        if ($usuario->hasVerifiedEmail()) {

            throw new RuntimeException(
                'El correo electrónico ya fue verificado.'
            );

        }

        if (
            $usuario->activacionesCuenta()
                ->activadas()
                ->exists()
        ) {

            throw new RuntimeException(
                'La cuenta ya completó su activación.'
            );

        }

        if (!filter_var($usuario->email, FILTER_VALIDATE_EMAIL)) {

            throw new RuntimeException(
                'El correo electrónico del usuario no es válido.'
            );

        }
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDACIÓN DE LA CONTRATACIÓN
    |--------------------------------------------------------------------------
    */

    private function validarOrden(
        User $usuario,
        Orden $orden
    ): void {

        if ((int) $orden->user_id !== (int) $usuario->id) {

            throw new RuntimeException(
                'La orden no pertenece al usuario.'
            );

        }

        if (
            Str::lower(trim($orden->email_comprador))
            !== Str::lower(trim($usuario->email))
        ) {

            throw new RuntimeException(
                'El correo de la contratación no coincide con el usuario.'
            );

        }

        if (
            !$orden->isPagada()
            || !$orden->tienePagoConfirmado()
        ) {

            throw new RuntimeException(
                'La orden no posee un pago válido para la activación.'
            );

        }

        $tipoPago = $orden->isSuscripcion()
            ? 'suscripcion_inicial'
            : 'unico';

        $pagoValido = $orden->pagos()
            ->where('tipo', $tipoPago)
            ->where('estado', 'completado')
            ->whereNotNull('confirmado_at')
            ->where('importe_reembolsado', '0.00')
            ->where('importe', $orden->total)
            ->where('moneda', $orden->moneda)
            ->where('user_id', $usuario->id)
            ->exists();

        if (!$pagoValido) {

            throw new RuntimeException(
                'No se encontró un pago confirmado asociado al usuario.'
            );

        }
    }


    /*
    |--------------------------------------------------------------------------
    | LÍMITES DE GENERACIÓN Y REENVÍO
    |--------------------------------------------------------------------------
    */

    private function validarLimitesGeneracion(
        User $usuario
    ): void {

        $esperaMinutos = (int) config(
            'contratacion.activacion.reenvio.espera_minutos',
            5
        );

        $maximoDiario = (int) config(
            'contratacion.activacion.reenvio.maximo_envios_diarios',
            5
        );

        if ($esperaMinutos < 1 || $maximoDiario < 1) {

            throw new RuntimeException(
                'La configuración de reenvío no es válida.'
            );

        }

        $ultimaActivacion = $usuario
            ->activacionesCuenta()
            ->latest('id')
            ->first();

        if (
            $ultimaActivacion !== null
            && $ultimaActivacion->created_at
                ->greaterThan(
                    now()->subMinutes($esperaMinutos)
                )
        ) {

            throw new RuntimeException(
                'Debe esperar antes de solicitar otro enlace.'
            );

        }

        $cantidadDiaria = $usuario
            ->activacionesCuenta()
            ->where(
                'created_at',
                '>=',
                now()->subDay()
            )
            ->count();

        if ($cantidadDiaria >= $maximoDiario) {

            throw new RuntimeException(
                'Se alcanzó el límite diario de activaciones.'
            );

        }
    }


    /*
    |--------------------------------------------------------------------------
    | REVOCACIÓN DE ENLACES ANTERIORES
    |--------------------------------------------------------------------------
    |
    | Este método debe ejecutarse dentro de una transacción
    | que mantenga bloqueado el registro del usuario.
    |
    */

    private function revocarPendientes(User $usuario): void
    {
        $fecha = now();

        $usuario->activacionesCuenta()
            ->pendientes()
            ->where('vence_at', '<=', $fecha)
            ->update([
                'estado' => ActivacionCuenta::ESTADO_VENCIDA,
                'updated_at' => $fecha,
            ]);

        $usuario->activacionesCuenta()
            ->pendientes()
            ->update([
                'estado' => ActivacionCuenta::ESTADO_REVOCADA,
                'revocado_at' => $fecha,
                'updated_at' => $fecha,
            ]);
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDACIÓN DEL ENLACE
    |--------------------------------------------------------------------------
    |
    | Esta comprobación es informativa.
    | La activación efectiva vuelve a validar todos los datos
    | dentro de una transacción.
    |
    */

    public function validarEnlace(
        ActivacionCuenta $activacion,
        string $token
    ): bool {

        $activacion = ActivacionCuenta::query()
            ->with(['user', 'orden'])
            ->findOrFail($activacion->id);

        if (!$activacion->verificarToken($token)) {

            return false;

        }

        if (!$activacion->coincideConEmailUsuario()) {

            return false;

        }

        try {

            $this->validarUsuario($activacion->user);

            $this->validarOrden(
                $activacion->user,
                $activacion->orden
            );

        } catch (RuntimeException $exception) {

            return false;

        }

        return true;
    }


    /*
    |--------------------------------------------------------------------------
    | ACTIVACIÓN EFECTIVA DE LA CUENTA
    |--------------------------------------------------------------------------
    */

    public function activar(
        ActivacionCuenta $activacion,
        string $token,
        string $password
    ): User {

        $this->validarPassword($password);

        return DB::transaction(function () use (
            $activacion,
            $token,
            $password
        ) {

            $orden = Orden::query()
                ->lockForUpdate()
                ->findOrFail($activacion->orden_id);

            $usuario = User::query()
                ->lockForUpdate()
                ->findOrFail($activacion->user_id);

            $activacion = ActivacionCuenta::query()
                ->lockForUpdate()
                ->findOrFail($activacion->id);

            if (
                (int) $activacion->user_id !== (int) $usuario->id
                || (int) $activacion->orden_id !== (int) $orden->id
            ) {

                throw new RuntimeException(
                    'Las relaciones de la activación no son válidas.'
                );

            }

            if (!$activacion->verificarToken($token)) {

                throw new RuntimeException(
                    'El enlace de activación no es válido o ha vencido.'
                );

            }

            if (
                Str::lower(trim($activacion->email))
                !== Str::lower(trim($usuario->email))
            ) {

                throw new RuntimeException(
                    'El correo electrónico de la cuenta fue modificado.'
                );

            }

            $this->validarUsuario($usuario);

            $this->validarOrden($usuario, $orden);

            $fecha = now();

            /*
            |--------------------------------------------------------------------------
            | Establecer contraseña y verificar correo
            |--------------------------------------------------------------------------
            |
            | El modelo User ya posee el cast "hashed".
            | Laravel se encarga de almacenar la contraseña
            | mediante el algoritmo de hash configurado.
            |
            */

            $usuario->password = $password;

            $usuario->email_verified_at = $fecha;

            $usuario->remember_token = null;

            $usuario->save();

            /*
            |--------------------------------------------------------------------------
            | Consumir el enlace
            |--------------------------------------------------------------------------
            */

            $activacion->estado =
                ActivacionCuenta::ESTADO_ACTIVADA;

            $activacion->activado_at = $fecha;

            $activacion->save();

            /*
            |--------------------------------------------------------------------------
            | Invalidar cualquier otro enlace pendiente
            |--------------------------------------------------------------------------
            */

            $this->revocarPendientes($usuario);

            return $usuario;

        }, 3);
    }


    /*
    |--------------------------------------------------------------------------
    | VALIDACIÓN DE CONTRASEÑAS
    |--------------------------------------------------------------------------
    */

    private function validarPassword(string $password): void
    {
        $minimo = (int) config(
            'contratacion.activacion.password.longitud_minima',
            12
        );

        $maximo = (int) config(
            'contratacion.activacion.password.longitud_maxima',
            72
        );

        if (
            $minimo < 12
            || $maximo > 72
            || $maximo < $minimo
        ) {

            throw new RuntimeException(
                'La configuración de contraseñas no es válida.'
            );

        }

        if (
            mb_strlen($password) < $minimo
            || strlen($password) > $maximo
            || str_contains($password, "\0")
        ) {

            throw new InvalidArgumentException(
                'La contraseña no cumple los requisitos de seguridad.'
            );

        }
    }


    /*
    |--------------------------------------------------------------------------
    | REGISTRAR VENCIMIENTOS
    |--------------------------------------------------------------------------
    */

    public function registrarVencimientos(): int
    {
        $fecha = now();

        return ActivacionCuenta::query()
            ->pendientes()
            ->where('vence_at', '<=', $fecha)
            ->update([
                'estado' => ActivacionCuenta::ESTADO_VENCIDA,
                'updated_at' => $fecha,
            ]);
    }


    /*
    |--------------------------------------------------------------------------
    | CONFIGURACIÓN DE VIGENCIA
    |--------------------------------------------------------------------------
    */

    public function getVencimientoHoras(): int
    {
        $horas = (int) config(
            'contratacion.activacion.vencimiento_horas',
            48
        );

        if ($horas < 1 || $horas > 168) {

            throw new RuntimeException(
                'El plazo de activación configurado no es válido.'
            );

        }

        return $horas;
    }
}