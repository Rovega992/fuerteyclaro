<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('disponibilidades', function (Blueprint $table) {

            $table->id();

            // Día de la semana según ISO:
            // 1 = lunes, 7 = domingo.
            $table->unsignedTinyInteger('dia_semana');

            // Franja horaria recurrente.
            $table->time('hora_inicio');
            $table->time('hora_fin');

            // Modalidad habilitada.
            $table->enum('modalidad', [
                'individual',
                'grupal',
            ]);

            // Estado de la disponibilidad.
            $table->boolean('activo')
                ->default(true);

            $table->timestamps();

            // Índices para consultas de agenda.
            $table->index([
                'dia_semana',
                'activo',
            ]);

            $table->index([
                'modalidad',
                'activo',
            ]);

            // Evitar franjas exactamente duplicadas.
            $table->unique([
                'dia_semana',
                'hora_inicio',
                'hora_fin',
            ], 'disponibilidades_franja_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('disponibilidades');
    }
};