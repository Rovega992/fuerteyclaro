<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('configuracion_academica', function (Blueprint $table) {

            $table->unsignedSmallInteger('reserva_anticipacion_maxima_dias')
                ->default(60)
                ->after('cancelacion_anticipacion_horas');

        });
    }

    public function down(): void
    {
        Schema::table('configuracion_academica', function (Blueprint $table) {

            $table->dropColumn('reserva_anticipacion_maxima_dias');

        });
    }
};