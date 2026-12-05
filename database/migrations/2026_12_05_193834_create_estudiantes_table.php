<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /*
    |--------------------------------------------------------------------------
    | Crear tabla de estudiantes
    |--------------------------------------------------------------------------
    */

    public function up(): void
    {
        Schema::create('estudiantes', function (Blueprint $table) {

            $table->id();


            // Usuario asociado

            $table->foreignId('user_id')
                ->unique()
                ->constrained('users')
                ->restrictOnDelete();


            // Información lingüística

            $table->string('idioma_nativo', 100)
                ->nullable();

            $table->string('nivel_espanol', 2)
                ->nullable();


            // Objetivos de aprendizaje

            $table->text('objetivos')
                ->nullable();


            // Intereses personales

            $table->text('intereses')
                ->nullable();


            // Observaciones internas

            $table->text('observaciones')
                ->nullable();


            // Fecha de incorporación

            $table->date('fecha_alta');


            // Estado del perfil académico

            $table->boolean('activo')
                ->default(true);


            // Fechas de registro y modificación

            $table->timestamps();


            // Índices

            $table->index('activo');

            $table->index('nivel_espanol');

            $table->index('fecha_alta');

        });
    }


    /*
    |--------------------------------------------------------------------------
    | Revertir migración
    |--------------------------------------------------------------------------
    */

    public function down(): void
    {
        Schema::dropIfExists('estudiantes');
    }
};