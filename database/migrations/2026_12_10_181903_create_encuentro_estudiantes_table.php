<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('encuentro_estudiantes', function (Blueprint $table) {

            $table->id();

            /*
            |--------------------------------------------------------------------------
            | Relaciones académicas
            |--------------------------------------------------------------------------
            */

            $table->foreignId('encuentro_id')
                ->constrained('encuentros')
                ->restrictOnDelete();

            $table->foreignId('estudiante_id')
                ->constrained('estudiantes')
                ->restrictOnDelete();

            $table->foreignId('grupo_estudiante_id')
                ->nullable()
                ->constrained('grupo_estudiantes')
                ->restrictOnDelete();

            /*
            |--------------------------------------------------------------------------
            | Estado de participación
            |--------------------------------------------------------------------------
            */

            $table->enum('estado', [
                'confirmado',
                'cancelado',
                'reprogramado',
                'inhabilitado',
            ])->default('confirmado');

            /*
            |--------------------------------------------------------------------------
            | Asistencia
            |--------------------------------------------------------------------------
            */

            $table->enum('asistencia', [
                'pendiente',
                'presente',
                'ausente',
                'justificado',
                'no_aplica',
            ])->default('pendiente');

            /*
            |--------------------------------------------------------------------------
            | Origen de la participación
            |--------------------------------------------------------------------------
            */

            $table->enum('origen', [
                'reserva_estudiante',
                'administracion',
                'automatico',
            ])->default('automatico');

            /*
            |--------------------------------------------------------------------------
            | Incorporación
            |--------------------------------------------------------------------------
            */

            // Fechas almacenadas en UTC.
            $table->dateTime('inscrito_at');

            /*
            |--------------------------------------------------------------------------
            | Cancelación
            |--------------------------------------------------------------------------
            */

            $table->dateTime('cancelado_at')
                ->nullable();

            $table->foreignId('cancelado_por')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->text('motivo_cancelacion')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | Registro de asistencia
            |--------------------------------------------------------------------------
            */

            $table->dateTime('asistencia_registrada_at')
                ->nullable();

            $table->foreignId('asistencia_registrada_por')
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
            | Restricciones
            |--------------------------------------------------------------------------
            */

            // Un estudiante no puede estar registrado
            // dos veces en el mismo encuentro.

            $table->unique([
                'encuentro_id',
                'estudiante_id',
            ], 'encuentro_estudiantes_participacion_unique');

            /*
            |--------------------------------------------------------------------------
            | Índices
            |--------------------------------------------------------------------------
            */

            $table->index([
                'estudiante_id',
                'estado',
            ], 'encuentro_estudiantes_estado_index');

            $table->index([
                'encuentro_id',
                'estado',
            ], 'encuentro_estudiantes_participantes_index');

            $table->index([
                'encuentro_id',
                'asistencia',
            ], 'encuentro_estudiantes_asistencia_index');

            $table->index([
                'estudiante_id',
                'asistencia',
            ], 'encuentro_estudiantes_historial_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('encuentro_estudiantes');
    }
};