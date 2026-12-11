<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('encuentros', function (Blueprint $table) {

            $table->id();

            $table->uuid('uuid')
                ->unique();

            /*
            |--------------------------------------------------------------------------
            | Relaciones académicas
            |--------------------------------------------------------------------------
            */

            $table->foreignId('grupo_id')
                ->nullable()
                ->constrained('grupos')
                ->restrictOnDelete();

            $table->foreignId('disponibilidad_id')
                ->nullable()
                ->constrained('disponibilidades')
                ->nullOnDelete();

            /*
            |--------------------------------------------------------------------------
            | Modalidad
            |--------------------------------------------------------------------------
            */

            $table->enum('modalidad', [
                'individual',
                'grupal',
            ]);

            /*
            |--------------------------------------------------------------------------
            | Información del encuentro
            |--------------------------------------------------------------------------
            */

            $table->string('titulo', 150);

            $table->text('descripcion')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | Fecha y horario
            |--------------------------------------------------------------------------
            |
            | Las fechas y horas concretas se almacenarán en UTC.
            |
            */

            $table->dateTime('inicio_at');

            $table->dateTime('fin_at');

            $table->unsignedSmallInteger('duracion_minutos');

            $table->unsignedSmallInteger('descanso_minutos')
                ->default(15);

            /*
            |--------------------------------------------------------------------------
            | Estado del encuentro
            |--------------------------------------------------------------------------
            */

            $table->enum('estado', [
                'programado',
                'realizado',
                'cancelado',
                'reprogramado',
                'no_realizado',
            ])->default('programado');

            /*
            |--------------------------------------------------------------------------
            | Origen
            |--------------------------------------------------------------------------
            */

            $table->enum('origen', [
                'administracion',
                'reserva_estudiante',
                'automatico',
            ])->default('administracion');

            /*
            |--------------------------------------------------------------------------
            | Videollamada
            |--------------------------------------------------------------------------
            */

            $table->text('enlace_reunion')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | Reprogramaciones
            |--------------------------------------------------------------------------
            */

            $table->foreignId('encuentro_anterior_id')
                ->nullable()
                ->constrained('encuentros')
                ->restrictOnDelete();

            $table->unique(
                'encuentro_anterior_id',
                'encuentros_reprogramacion_unique'
            );

            /*
            |--------------------------------------------------------------------------
            | Cancelaciones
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
            | Realización del encuentro
            |--------------------------------------------------------------------------
            */

            $table->dateTime('realizado_at')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | Información administrativa
            |--------------------------------------------------------------------------
            */

            $table->text('observaciones')
                ->nullable();

            $table->timestamps();

            /*
            |--------------------------------------------------------------------------
            | Índices
            |--------------------------------------------------------------------------
            */

            $table->index([
                'estado',
                'inicio_at',
                'fin_at',
            ], 'encuentros_agenda_index');

            $table->index([
                'grupo_id',
                'inicio_at',
            ], 'encuentros_grupo_fecha_index');

            $table->index([
                'modalidad',
                'estado',
                'inicio_at',
            ], 'encuentros_modalidad_estado_index');

            $table->index('inicio_at');

            $table->index('cancelado_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('encuentros');
    }
};