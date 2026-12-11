<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | VINCULAR PAGOS CON SUSCRIPCIONES
        |--------------------------------------------------------------------------
        */

        Schema::table('pagos', function (Blueprint $table) {

            $table->foreignId('suscripcion_id')
                ->nullable()
                ->after('orden_id')
                ->constrained('suscripciones')
                ->restrictOnDelete();

            $table->index(
                [
                    'suscripcion_id',
                    'estado',
                ],
                'pagos_suscripcion_estado_index'
            );

            $table->index(
                [
                    'suscripcion_id',
                    'tipo',
                ],
                'pagos_suscripcion_tipo_index'
            );

            $table->index(
                [
                    'suscripcion_id',
                    'confirmado_at',
                ],
                'pagos_suscripcion_confirmacion_index'
            );

        });

        /*
        |--------------------------------------------------------------------------
        | VINCULAR OPERACIONES CON SUSCRIPCIONES
        |--------------------------------------------------------------------------
        */

        Schema::table('pagos_operaciones', function (Blueprint $table) {

            $table->foreignId('suscripcion_id')
                ->nullable()
                ->after('orden_id')
                ->constrained('suscripciones')
                ->restrictOnDelete();

            $table->index(
                [
                    'suscripcion_id',
                    'operacion',
                ],
                'pagos_operaciones_suscripcion_tipo_index'
            );

            $table->index(
                [
                    'suscripcion_id',
                    'estado',
                ],
                'pagos_operaciones_suscripcion_estado_index'
            );

        });

        /*
        |--------------------------------------------------------------------------
        | VINCULAR WEBHOOKS CON SUSCRIPCIONES
        |--------------------------------------------------------------------------
        */

        Schema::table('pagos_webhooks', function (Blueprint $table) {

            $table->foreignId('suscripcion_id')
                ->nullable()
                ->after('orden_id')
                ->constrained('suscripciones')
                ->restrictOnDelete();

            $table->index(
                [
                    'suscripcion_id',
                    'tipo_evento',
                ],
                'pagos_webhooks_suscripcion_evento_index'
            );

            $table->index(
                [
                    'suscripcion_id',
                    'estado',
                ],
                'pagos_webhooks_suscripcion_estado_index'
            );

        });
    }

    public function down(): void
    {
        /*
        |--------------------------------------------------------------------------
        | ELIMINAR VINCULACIÓN DE WEBHOOKS
        |--------------------------------------------------------------------------
        */

        Schema::table('pagos_webhooks', function (Blueprint $table) {

            $table->dropForeign(['suscripcion_id']);

            $table->dropIndex(
                'pagos_webhooks_suscripcion_evento_index'
            );

            $table->dropIndex(
                'pagos_webhooks_suscripcion_estado_index'
            );

            $table->dropColumn('suscripcion_id');

        });

        /*
        |--------------------------------------------------------------------------
        | ELIMINAR VINCULACIÓN DE OPERACIONES
        |--------------------------------------------------------------------------
        */

        Schema::table('pagos_operaciones', function (Blueprint $table) {

            $table->dropForeign(['suscripcion_id']);

            $table->dropIndex(
                'pagos_operaciones_suscripcion_tipo_index'
            );

            $table->dropIndex(
                'pagos_operaciones_suscripcion_estado_index'
            );

            $table->dropColumn('suscripcion_id');

        });

        /*
        |--------------------------------------------------------------------------
        | ELIMINAR VINCULACIÓN DE PAGOS
        |--------------------------------------------------------------------------
        */

        Schema::table('pagos', function (Blueprint $table) {

            $table->dropForeign(['suscripcion_id']);

            $table->dropIndex(
                'pagos_suscripcion_estado_index'
            );

            $table->dropIndex(
                'pagos_suscripcion_tipo_index'
            );

            $table->dropIndex(
                'pagos_suscripcion_confirmacion_index'
            );

            $table->dropColumn('suscripcion_id');

        });
    }
};