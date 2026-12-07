<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const EMAIL_ANTERIOR = 'paulenbus@gmail.com';

    private const EMAIL_NUEVO = 'fuerteyclaro.ele@gmail.com';

    /*
    |--------------------------------------------------------------------------
    | ACTUALIZAR CORREO DEL ADMINISTRADOR
    |--------------------------------------------------------------------------
    */

    public function up(): void
    {
        $this->actualizarEmail(
            self::EMAIL_ANTERIOR,
            self::EMAIL_NUEVO
        );
    }

    /*
    |--------------------------------------------------------------------------
    | REVERTIR CAMBIO
    |--------------------------------------------------------------------------
    */

    public function down(): void
    {
        $this->actualizarEmail(
            self::EMAIL_NUEVO,
            self::EMAIL_ANTERIOR
        );
    }

    /*
    |--------------------------------------------------------------------------
    | PROCEDIMIENTO DE ACTUALIZACIÓN
    |--------------------------------------------------------------------------
    */

    private function actualizarEmail(
        string $emailAnterior,
        string $emailNuevo
    ): void {

        DB::transaction(function () use (
            $emailAnterior,
            $emailNuevo
        ) {

            $administrador = DB::table('users')
                ->join(
                    'role_user',
                    'users.id',
                    '=',
                    'role_user.user_id'
                )
                ->join(
                    'roles',
                    'role_user.role_id',
                    '=',
                    'roles.id'
                )
                ->where('users.email', $emailAnterior)
                ->where('roles.codigo', 'admin')
                ->select('users.id')
                ->lockForUpdate()
                ->first();

            /*
            |--------------------------------------------------------------------------
            | COMPROBAR EXISTENCIA DEL ADMINISTRADOR
            |--------------------------------------------------------------------------
            */

            if (!$administrador) {

                return;
            }

            /*
            |--------------------------------------------------------------------------
            | COMPROBAR DISPONIBILIDAD DEL NUEVO CORREO
            |--------------------------------------------------------------------------
            */

            $emailOcupado = DB::table('users')
                ->where('email', $emailNuevo)
                ->where('id', '!=', $administrador->id)
                ->exists();

            if ($emailOcupado) {

                throw new \RuntimeException(
                    'El nuevo correo del administrador '
                    . 'ya pertenece a otro usuario.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | ACTUALIZAR CORREO
            |--------------------------------------------------------------------------
            */

            DB::table('users')
                ->where('id', $administrador->id)
                ->update([

                    'email' => $emailNuevo,

                    'email_verified_at' => null,

                    'remember_token' => null,

                    'updated_at' => now(),

                ]);

        });
    }
};