<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CrearAdministrador extends Command
{
    protected $signature = 'usuario:crear-admin';

    protected $description = 'Crear un usuario administrador de FUERTEYCLARO';

    public function handle(): int
    {
        $this->info('========================================');
        $this->info(' FUERTEYCLARO - Crear administrador');
        $this->info('========================================');

        /*
        |--------------------------------------------------------------------------
        | Verificar que exista el rol administrador
        |--------------------------------------------------------------------------
        */

        $rol = Role::where('codigo', 'admin')->first();

        if (!$rol) {
            $this->error('No existe el rol administrador.');
            $this->warn('Ejecute primero: php artisan db:seed');

            return self::FAILURE;
        }

        /*
        |--------------------------------------------------------------------------
        | Solicitar datos del usuario
        |--------------------------------------------------------------------------
        */

        $nombre = trim((string) $this->ask('Nombre completo'));

        $email = mb_strtolower(
            trim((string) $this->ask('Correo electrónico'))
        );

        $password = $this->secret('Contraseña');

        $passwordConfirmation = $this->secret('Confirmar contraseña');

        /*
        |--------------------------------------------------------------------------
        | Validar los datos
        |--------------------------------------------------------------------------
        */

        $validator = Validator::make([
            'name' => $nombre,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ], [
            'name.required' => 'Debe ingresar el nombre completo.',
            'name.max' => 'El nombre no puede superar los 255 caracteres.',
            'email.required' => 'Debe ingresar un correo electrónico.',
            'email.email' => 'El correo electrónico no es válido.',
            'email.max' => 'El correo no puede superar los 255 caracteres.',
            'email.unique' => 'El correo electrónico ya está registrado.',
            'password.required' => 'Debe ingresar una contraseña.',
            'password.min' => 'La contraseña debe tener al menos 12 caracteres.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        /*
        |--------------------------------------------------------------------------
        | Confirmar la creación
        |--------------------------------------------------------------------------
        */

        $this->newLine();

        $this->table(
            ['Campo', 'Valor'],
            [
                ['Nombre', $nombre],
                ['Correo electrónico', $email],
                ['Rol', 'Administrador'],
            ]
        );

        if (!$this->confirm('¿Confirma la creación del administrador?', false)) {
            $this->warn('Operación cancelada.');

            return self::SUCCESS;
        }

        /*
        |--------------------------------------------------------------------------
        | Crear usuario y asignar rol
        |--------------------------------------------------------------------------
        */

        try {
            $usuario = DB::transaction(function () use (
                $nombre,
                $email,
                $password,
                $rol
            ) {
                $usuario = User::create([
                    'name' => $nombre,
                    'email' => $email,
                    'password' => Hash::make($password),
                ]);

                $usuario->roles()->attach($rol->id);

                return $usuario;
            });

            $this->newLine();
            $this->info('Administrador creado correctamente.');
            $this->info('ID del usuario: ' . $usuario->id);
            $this->info('Correo electrónico: ' . $usuario->email);

            return self::SUCCESS;

        } catch (\Throwable $e) {
            $this->error('No se pudo crear el administrador.');

            report($e);

            return self::FAILURE;
        }
    }
}
