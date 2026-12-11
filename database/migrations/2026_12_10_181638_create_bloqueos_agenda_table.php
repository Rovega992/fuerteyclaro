<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bloqueos_agenda', function (Blueprint $table) {

            $table->id();

            // Período durante el cual no habrá disponibilidad.
            // Las fechas se almacenarán en UTC.
            $table->dateTime('inicio_at');
            $table->dateTime('fin_at');

            // Información administrativa.
            $table->string('motivo', 255)
                ->nullable();

            $table->text('observaciones')
                ->nullable();

            // Permite desactivar un bloqueo sin eliminarlo.
            $table->boolean('activo')
                ->default(true);

            $table->timestamps();

            // Índices para consultas de disponibilidad.
            $table->index(
                ['activo', 'inicio_at', 'fin_at'],
                'bloqueos_agenda_periodo_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bloqueos_agenda');
    }
};