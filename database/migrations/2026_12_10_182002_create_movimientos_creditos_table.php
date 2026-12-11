<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('movimientos_creditos', function (Blueprint $table) {

            $table->id();

            $table->uuid('uuid')
                ->unique();

            /*
            |--------------------------------------------------------------------------
            | Crédito correspondiente
            |--------------------------------------------------------------------------
            */

            $table->foreignId('credito_clase_id')
                ->constrained('creditos_clases')
                ->restrictOnDelete();

            /*
            |--------------------------------------------------------------------------
            | Tipo de movimiento
            |--------------------------------------------------------------------------
            */

            $table->enum('tipo', [
                'generacion',
                'reserva',
                'consumo',
                'restitucion',
                'reprogramacion',
                'vencimiento',
                'revocacion',
                'ajuste',
            ]);

            /*
            |--------------------------------------------------------------------------
            | Cambio de estado
            |--------------------------------------------------------------------------
            */

            $table->enum('estado_anterior', [
                'disponible',
                'reservado',
                'consumido',
                'vencido',
                'revocado',
            ])->nullable();

            $table->enum('estado_nuevo', [
                'disponible',
                'reservado',
                'consumido',
                'vencido',
                'revocado',
            ]);

            /*
            |--------------------------------------------------------------------------
            | Encuentros asociados
            |--------------------------------------------------------------------------
            */

            $table->foreignId('encuentro_anterior_id')
                ->nullable()
                ->constrained('encuentros')
                ->restrictOnDelete();

            $table->foreignId('encuentro_nuevo_id')
                ->nullable()
                ->constrained('encuentros')
                ->restrictOnDelete();

            /*
            |--------------------------------------------------------------------------
            | Cambios de vencimiento
            |--------------------------------------------------------------------------
            */

            $table->dateTime('vencimiento_anterior_at')
                ->nullable();

            $table->dateTime('vencimiento_nuevo_at')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | Reembolso asociado
            |--------------------------------------------------------------------------
            */

            $table->foreignId('pago_reembolso_id')
                ->nullable()
                ->constrained('pagos_reembolsos')
                ->restrictOnDelete();

            /*
            |--------------------------------------------------------------------------
            | Origen y responsable
            |--------------------------------------------------------------------------
            */

            $table->enum('origen', [
                'sistema',
                'estudiante',
                'administracion',
            ])->default('sistema');

            $table->foreignId('usuario_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            /*
            |--------------------------------------------------------------------------
            | Información del movimiento
            |--------------------------------------------------------------------------
            */

            $table->string('motivo', 255);

            $table->text('observaciones')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | Idempotencia
            |--------------------------------------------------------------------------
            */

            $table->string('clave_idempotencia', 191)
                ->unique();

            /*
            |--------------------------------------------------------------------------
            | Fecha del movimiento
            |--------------------------------------------------------------------------
            */

            // Fecha almacenada en UTC.
            $table->dateTime('fecha_at');

            $table->timestamp('created_at')
                ->useCurrent();

            /*
            |--------------------------------------------------------------------------
            | Índices
            |--------------------------------------------------------------------------
            */

            $table->index([
                'credito_clase_id',
                'fecha_at',
            ], 'movimientos_creditos_historial_index');

            $table->index([
                'tipo',
                'fecha_at',
            ], 'movimientos_creditos_tipo_index');

            $table->index([
                'usuario_id',
                'fecha_at',
            ], 'movimientos_creditos_usuario_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos_creditos');
    }
};