<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('configuracion_academica', function (Blueprint $table) {

            $table->id();

            // Duración de los encuentros.
            $table->unsignedSmallInteger('duracion_individual_minutos')
                ->default(60);

            $table->unsignedSmallInteger('duracion_grupal_minutos')
                ->default(60);

            // Capacidad de los grupos.
            $table->unsignedSmallInteger('cupo_maximo_grupal')
                ->default(6);

            $table->unsignedSmallInteger('cupo_minimo_grupal')
                ->default(3);

            // Descanso entre encuentros.
            $table->unsignedSmallInteger('descanso_minutos')
                ->default(15);

            // Período de gracia de las membresías.
            $table->unsignedSmallInteger('periodo_gracia_dias')
                ->default(7);

            // Anticipación requerida para cancelar una clase.
            $table->unsignedSmallInteger('cancelacion_anticipacion_horas')
                ->default(24);

            // Zona horaria de referencia de la agenda.
            $table->string('zona_horaria', 64)
                ->default('America/Argentina/Buenos_Aires');

            $table->timestamps();
        });

        // Configuración académica inicial.
        DB::table('configuracion_academica')->insert([
            'id' => 1,
            'duracion_individual_minutos' => 60,
            'duracion_grupal_minutos' => 60,
            'cupo_maximo_grupal' => 6,
            'cupo_minimo_grupal' => 3,
            'descanso_minutos' => 15,
            'periodo_gracia_dias' => 7,
            'cancelacion_anticipacion_horas' => 24,
            'zona_horaria' => 'America/Argentina/Buenos_Aires',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('configuracion_academica');
    }
};