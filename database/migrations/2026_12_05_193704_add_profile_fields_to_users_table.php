<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /*
    |--------------------------------------------------------------------------
    | Ampliación de la tabla de usuarios
    |--------------------------------------------------------------------------
    */

    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {

            // Información de contacto

            $table->string('telefono', 30)
                ->nullable()
                ->after('email');

            $table->char('pais', 2)
                ->nullable()
                ->after('telefono');


            // Preferencias del usuario

            $table->string('zona_horaria', 64)
                ->default('UTC')
                ->after('pais');

            $table->string('idioma', 5)
                ->default('es')
                ->after('zona_horaria');


            // Imagen de perfil

            $table->string('foto_perfil', 255)
                ->nullable()
                ->after('idioma');


            // Estado de la cuenta

            $table->boolean('activo')
                ->default(true)
                ->after('foto_perfil');


            // Último inicio de sesión

            $table->timestamp('ultimo_acceso')
                ->nullable()
                ->after('activo');


            // Índices

            $table->index('activo');

            $table->index('pais');

        });
    }


    /*
    |--------------------------------------------------------------------------
    | Revertir los cambios
    |--------------------------------------------------------------------------
    */

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {

            $table->dropIndex(['activo']);

            $table->dropIndex(['pais']);

            $table->dropColumn([
                'telefono',
                'pais',
                'zona_horaria',
                'idioma',
                'foto_perfil',
                'activo',
                'ultimo_acceso',
            ]);

        });
    }
};