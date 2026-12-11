<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grupos', function (Blueprint $table) {

            $table->id();

            $table->uuid('uuid')
                ->unique();

            /*
            |--------------------------------------------------------------------------
            | Disponibilidad de origen
            |--------------------------------------------------------------------------
            */

            $table->foreignId('disponibilidad_id')
                ->nullable()
                ->constrained('disponibilidades')
                ->nullOnDelete();

            /*
            |--------------------------------------------------------------------------
            | Información general
            |--------------------------------------------------------------------------
            */

            $table->string('nombre', 100);

            $table->text('descripcion')
                ->nullable();

            $table->string('nivel_espanol', 2)
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | Horario semanal
            |--------------------------------------------------------------------------
            */

            // 1 = lunes, 7 = domingo.
            $table->unsignedTinyInteger('dia_semana');

            $table->time('hora_inicio');

            $table->time('hora_fin');

            $table->string('zona_horaria', 64)
                ->default('America/Argentina/Buenos_Aires');

            /*
            |--------------------------------------------------------------------------
            | Capacidad
            |--------------------------------------------------------------------------
            */

            $table->unsignedSmallInteger('cupo_maximo')
                ->default(6);

            $table->unsignedSmallInteger('cupo_minimo')
                ->default(3);

            /*
            |--------------------------------------------------------------------------
            | Estado e inscripciones
            |--------------------------------------------------------------------------
            */

            $table->enum('estado', [
                'borrador',
                'en_formacion',
                'activo',
                'suspendido',
                'finalizado',
            ])->default('borrador');

            $table->boolean('inscripciones_abiertas')
                ->default(false);

            /*
            |--------------------------------------------------------------------------
            | Período de funcionamiento
            |--------------------------------------------------------------------------
            */

            $table->date('fecha_inicio')
                ->nullable();

            $table->date('fecha_finalizacion')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | Origen del grupo
            |--------------------------------------------------------------------------
            */

            $table->enum('origen', [
                'administracion',
                'automatico',
            ])->default('administracion');

            /*
            |--------------------------------------------------------------------------
            | Información complementaria
            |--------------------------------------------------------------------------
            */

            $table->text('enlace_reunion')
                ->nullable();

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
                'inscripciones_abiertas',
            ], 'grupos_estado_inscripciones_index');

            $table->index([
                'dia_semana',
                'hora_inicio',
                'hora_fin',
            ], 'grupos_horario_index');

            $table->index('nivel_espanol');

            $table->index('fecha_inicio');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grupos');
    }
};