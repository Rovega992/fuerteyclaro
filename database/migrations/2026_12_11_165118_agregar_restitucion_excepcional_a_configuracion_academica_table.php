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
                'restitucion_excepcional_dias'
            )
                ->default(7)
                ->after('restitucion_profesora_dias');

        });
    }


    public function down(): void
    {
        Schema::table('configuracion_academica', function (Blueprint $table) {

            $table->dropColumn(
                'restitucion_excepcional_dias'
            );

        });
    }
};