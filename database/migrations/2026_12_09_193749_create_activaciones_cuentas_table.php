<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ejecutar la migración.
     */
    public function up(): void
    {
        Schema::create('activaciones_cuentas', function (Blueprint $table) {

            $table->id();

            $table->uuid('uuid')->unique();

            /*
            |--------------------------------------------------------------------------
            | Relaciones
            |--------------------------------------------------------------------------
            */

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('orden_id')
                ->constrained('ordenes')
                ->restrictOnDelete();

            /*
            |--------------------------------------------------------------------------
            | Identificación y seguridad
            |--------------------------------------------------------------------------
            */

            $table->string('email', 255);

            $table->char('token_hash', 64)
                ->unique();

            /*
            |--------------------------------------------------------------------------
            | Estado de la activación
            |--------------------------------------------------------------------------
            */

            $table->enum('estado', [
                'pendiente',
                'activada',
                'vencida',
                'revocada',
            ])->default('pendiente');

            /*
            |--------------------------------------------------------------------------
            | Vigencia y utilización
            |--------------------------------------------------------------------------
            */

            $table->dateTime('vence_at');
            $table->timestamp('activado_at')
                ->nullable();

            $table->timestamp('revocado_at')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | Seguimiento del envío
            |--------------------------------------------------------------------------
            */

            $table->timestamp('enviado_at')
                ->nullable();

            $table->unsignedInteger('intentos_envio')
                ->default(0);

            $table->timestamp('ultimo_intento_envio_at')
                ->nullable();

            $table->text('ultimo_error_envio')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | Auditoría
            |--------------------------------------------------------------------------
            */

            $table->timestamps();

            /*
            |--------------------------------------------------------------------------
            | Índices
            |--------------------------------------------------------------------------
            */

            $table->index('email');

            $table->index('estado');

            $table->index(
                ['user_id', 'estado'],
                'activaciones_usuario_estado_idx'
            );

            $table->index(
                ['estado', 'vence_at'],
                'activaciones_estado_vencimiento_idx'
            );
        });
    }

    /**
     * Revertir la migración.
     */
    public function down(): void
    {
        Schema::dropIfExists('activaciones_cuentas');
    }
};