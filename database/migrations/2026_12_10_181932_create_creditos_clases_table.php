<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('creditos_clases', function (Blueprint $table) {

            $table->id();

            $table->uuid('uuid')
                ->unique();

            /*
            |--------------------------------------------------------------------------
            | Titular del crédito
            |--------------------------------------------------------------------------
            */

            $table->foreignId('estudiante_id')
                ->constrained('estudiantes')
                ->restrictOnDelete();

            /*
            |--------------------------------------------------------------------------
            | Origen comercial
            |--------------------------------------------------------------------------
            */

            $table->foreignId('orden_item_id')
                ->constrained('orden_items')
                ->restrictOnDelete();

            $table->foreignId('pago_id')
                ->constrained('pagos')
                ->restrictOnDelete();

            // Número correlativo dentro del ítem contratado.
            $table->unsignedInteger('numero_credito');

            /*
            |--------------------------------------------------------------------------
            | Encuentro asociado
            |--------------------------------------------------------------------------
            */

            $table->foreignId('encuentro_id')
                ->nullable()
                ->constrained('encuentros')
                ->restrictOnDelete();

            /*
            |--------------------------------------------------------------------------
            | Estado del crédito
            |--------------------------------------------------------------------------
            */

            $table->enum('estado', [
                'disponible',
                'reservado',
                'consumido',
                'vencido',
                'revocado',
            ])->default('disponible');

            /*
            |--------------------------------------------------------------------------
            | Generación y vencimiento
            |--------------------------------------------------------------------------
            |
            | Las fechas se almacenarán en UTC.
            |
            */

            $table->dateTime('generado_at');

            $table->dateTime('vence_at');

            /*
            |--------------------------------------------------------------------------
            | Reserva y consumo
            |--------------------------------------------------------------------------
            */

            $table->dateTime('reservado_at')
                ->nullable();

            $table->dateTime('consumido_at')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | Revocación
            |--------------------------------------------------------------------------
            */

            $table->dateTime('revocado_at')
                ->nullable();

            $table->text('motivo_revocacion')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | Información complementaria
            |--------------------------------------------------------------------------
            */

            $table->text('observaciones')
                ->nullable();

            $table->timestamps();

            /*
            |--------------------------------------------------------------------------
            | Restricciones
            |--------------------------------------------------------------------------
            */

            // Impedir la generación duplicada de créditos
            // correspondientes a un mismo pago.

            $table->unique([
                'pago_id',
                'orden_item_id',
                'numero_credito',
            ], 'creditos_clases_generacion_unique');

            // Un encuentro individual solamente puede
            // tener un crédito asociado.

            $table->unique(
                'encuentro_id',
                'creditos_clases_encuentro_unique'
            );

            /*
            |--------------------------------------------------------------------------
            | Índices
            |--------------------------------------------------------------------------
            */

            $table->index([
                'estudiante_id',
                'estado',
            ], 'creditos_clases_estudiante_estado_index');

            $table->index([
                'estado',
                'vence_at',
            ], 'creditos_clases_vencimiento_index');

            $table->index([
                'estudiante_id',
                'vence_at',
            ], 'creditos_clases_estudiante_vence_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('creditos_clases');
    }
};