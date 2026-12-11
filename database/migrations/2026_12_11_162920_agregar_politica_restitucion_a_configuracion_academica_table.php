<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('configuracion_academica', function (Blueprint $table) {

            $table->unsignedSmallInteger(
                'restitucion_estudiante_dias'
            )
                ->default(7)
                ->after('reserva_anticipacion_maxima_dias');

            $table->unsignedSmallInteger(
                'restitucion_profesora_dias'
            )
                ->default(14)
                ->after('restitucion_estudiante_dias');

            $table->unsignedSmallInteger(
                'restitucion_estudiante_maxima'
            )
                ->default(2)
                ->after('restitucion_profesora_dias');

        });
    }


    public function down(): void
    {
        Schema::table('configuracion_academica', function (Blueprint $table) {

            $table->dropColumn([
                'restitucion_estudiante_dias',
                'restitucion_profesora_dias',
                'restitucion_estudiante_maxima',
            ]);

        });
    }
};