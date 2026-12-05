<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /*
    |--------------------------------------------------------------------------
    | Crear tabla de profesores
    |--------------------------------------------------------------------------
    */

    public function up(): void
    {
        Schema::create('profesores', function (Blueprint $table) {

            $table->id();


            // Usuario asociado

            $table->foreignId('user_id')
                ->unique()
                ->constrained('users')
                ->restrictOnDelete();


            // Formación profesional

            $table->string('titulo_profesional', 255)
                ->nullable();


            // Presentación bilingüe

            $table->text('biografia_es')
                ->nullable();

            $table->text('biografia_en')
                ->nullable();


            // Especialidades docentes

            $table->text('especialidades')
                ->nullable();


            // Fecha de incorporación

            $table->date('fecha_alta');


            // Visibilidad en el sitio web

            $table->boolean('visible_web')
                ->default(false);


            // Estado del perfil docente

            $table->boolean('activo')
                ->default(true);


            // Fechas de registro y modificación

            $table->timestamps();


            // Índices

            $table->index('activo');

            $table->index(['visible_web', 'activo']);

        });
    }


    /*
    |--------------------------------------------------------------------------
    | Revertir migración
    |--------------------------------------------------------------------------
    */

    public function down(): void
    {
        Schema::dropIfExists('profesores');
    }
};