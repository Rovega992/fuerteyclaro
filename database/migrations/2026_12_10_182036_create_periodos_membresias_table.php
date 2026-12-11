<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('periodos_membresias', function (Blueprint $table) {

            $table->id();

            $table->uuid('uuid')
                ->unique();

            /*
            |--------------------------------------------------------------------------
            | Titular de la membresía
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

            $table->foreignId('suscripcion_id')
                ->constrained('suscripciones')
                ->restrictOnDelete();

            $table->foreignId('orden_item_id')
                ->constrained('orden_items')
                ->restrictOnDelete();

            $table->foreignId('pago_id')
                ->constrained('pagos')
                ->restrictOnDelete();

            /*
            |--------------------------------------------------------------------------
            | Tipo de período
            |--------------------------------------------------------------------------
            */

            $table->enum('tipo', [
                'inicial',
                'renovacion',
            ]);

            $table->enum('intervalo_facturacion', [
                'mensual',
                'anual',
            ]);

            $table->unsignedSmallInteger('intervalo_cantidad')
                ->default(1);

            /*
            |--------------------------------------------------------------------------
            | Vigencia académica
            |--------------------------------------------------------------------------
            |
            | Las fechas se almacenarán en UTC.
            | El inicio es inclusivo y el fin es exclusivo.
            |
            */

            $table->dateTime('inicio_at');

            $table->dateTime('fin_at');

            /*
            |--------------------------------------------------------------------------
            | Estado
            |--------------------------------------------------------------------------
            */

            $table->enum('estado', [
                'pendiente',
                'vigente',
                'vencido',
                'revocado',
            ])->default('pendiente');

            /*
            |--------------------------------------------------------------------------
            | Generación del derecho
            |--------------------------------------------------------------------------
            */

            $table->dateTime('generado_at');

            /*
            |--------------------------------------------------------------------------
            | Revocación
            |--------------------------------------------------------------------------
            */

            $table->dateTime('revocado_at')
                ->nullable();

            $table->foreignId('revocado_por')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('pago_reembolso_id')
                ->nullable()
                ->constrained('pagos_reembolsos')
                ->restrictOnDelete();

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

            // Cada pago genera un único período académico.

            $table->unique(
                'pago_id',
                'periodos_membresias_pago_unique'
            );

            /*
            |--------------------------------------------------------------------------
            | Índices
            |--------------------------------------------------------------------------
            */

            $table->index([
                'estudiante_id',
                'estado',
            ], 'periodos_membresias_estudiante_estado_index');

            $table->index([
                'estudiante_id',
                'inicio_at',
                'fin_at',
            ], 'periodos_membresias_vigencia_index');

            $table->index([
                'suscripcion_id',
                'inicio_at',
            ], 'periodos_membresias_suscripcion_index');

            $table->index([
                'estado',
                'fin_at',
            ], 'periodos_membresias_vencimiento_index');

            $table->index([
                'estado',
                'inicio_at',
            ], 'periodos_membresias_inicio_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('periodos_membresias');
    }
};