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
                'reprogramacion_estudiante_maxima'
            )
                ->default(2)
                ->after('restitucion_estudiante_maxima');

        });
    }


    public function down(): void
    {
        Schema::table('configuracion_academica', function (Blueprint $table) {

            $table->dropColumn(
                'reprogramacion_estudiante_maxima'
            );

        });
    }
};