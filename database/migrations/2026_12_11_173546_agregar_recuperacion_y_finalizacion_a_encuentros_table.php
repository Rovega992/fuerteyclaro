<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('encuentros', function (Blueprint $table) {

            /*
            |--------------------------------------------------------------------------
            | ENCUENTRO RECUPERATORIO
            |--------------------------------------------------------------------------
            */

            $table->foreignId('encuentro_recuperado_id')
                ->nullable()
                ->after('encuentro_anterior_id')
                ->unique()
                ->constrained('encuentros')
                ->restrictOnDelete();


            /*
            |--------------------------------------------------------------------------
            | FINALIZACIÓN ADMINISTRATIVA
            |--------------------------------------------------------------------------
            */

            $table->string('motivo_finalizacion', 100)
                ->nullable()
                ->after('realizado_at');

            $table->dateTime('finalizado_at')
                ->nullable()
                ->after('motivo_finalizacion');

            $table->foreignId('finalizado_por')
                ->nullable()
                ->after('finalizado_at')
                ->constrained('users')
                ->restrictOnDelete();

        });
    }


    public function down(): void
    {
        Schema::table('encuentros', function (Blueprint $table) {

            $table->dropForeign([
                'encuentro_recuperado_id',
            ]);

            $table->dropForeign([
                'finalizado_por',
            ]);

            $table->dropUnique([
                'encuentro_recuperado_id',
            ]);

            $table->dropColumn([
                'encuentro_recuperado_id',
                'motivo_finalizacion',
                'finalizado_at',
                'finalizado_por',
            ]);

        });
    }
};