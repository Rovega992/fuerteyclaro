<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grupo_estudiantes', function (Blueprint $table) {

            $table->id();

            /*
            |--------------------------------------------------------------------------
            | Grupo y estudiante
            |--------------------------------------------------------------------------
            */

            $table->foreignId('grupo_id')
                ->constrained('grupos')
                ->restrictOnDelete();

            $table->foreignId('estudiante_id')
                ->constrained('estudiantes')
                ->restrictOnDelete();

            /*
            |--------------------------------------------------------------------------
            | Estado de pertenencia
            |--------------------------------------------------------------------------
            */

            $table->enum('estado', [
                'activo',
                'en_gracia',
                'finalizado',
            ])->default('activo');

            /*
            |--------------------------------------------------------------------------
            | Origen de la incorporación
            |--------------------------------------------------------------------------
            */

            $table->enum('origen', [
                'estudiante',
                'administracion',
            ])->default('estudiante');

            /*
            |--------------------------------------------------------------------------
            | Período de pertenencia
            |--------------------------------------------------------------------------
            */

            // Fechas almacenadas en UTC.
            $table->dateTime('fecha_ingreso');

            $table->dateTime('fecha_egreso')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | Período de gracia
            |--------------------------------------------------------------------------
            */

            $table->dateTime('gracia_inicio_at')
                ->nullable();

            $table->dateTime('gracia_fin_at')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | Motivo de desvinculación
            |--------------------------------------------------------------------------
            */

            $table->enum('motivo_egreso', [
                'cambio_grupo',
                'gracia_vencida',
                'baja_administrativa',
                'grupo_finalizado',
                'otro',
            ])->nullable();

            /*
            |--------------------------------------------------------------------------
            | Responsables
            |--------------------------------------------------------------------------
            */

            $table->foreignId('asignado_por')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('desvinculado_por')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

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
            | Restricción de pertenencia vigente
            |--------------------------------------------------------------------------
            |
            | Un estudiante solamente puede ocupar una plaza
            | en un grupo al mismo tiempo.
            |
            | Los registros finalizados devuelven NULL,
            | permitiendo conservar múltiples antecedentes.
            |
            */

            $table->unsignedBigInteger('estudiante_vigente_id')
                ->nullable()
                ->storedAs(
                    "CASE WHEN estado IN ('activo', 'en_gracia')
                    THEN estudiante_id ELSE NULL END"
                );

            $table->unique(
                'estudiante_vigente_id',
                'grupo_estudiantes_vigente_unique'
            );

            /*
            |--------------------------------------------------------------------------
            | Índices
            |--------------------------------------------------------------------------
            */

            $table->index([
                'grupo_id',
                'estado',
            ], 'grupo_estudiantes_cupos_index');

            $table->index([
                'estudiante_id',
                'estado',
            ], 'grupo_estudiantes_estado_index');

            $table->index([
                'estado',
                'gracia_fin_at',
            ], 'grupo_estudiantes_gracia_index');

            $table->index([
                'estudiante_id',
                'fecha_ingreso',
            ], 'grupo_estudiantes_historial_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grupo_estudiantes');
    }
};