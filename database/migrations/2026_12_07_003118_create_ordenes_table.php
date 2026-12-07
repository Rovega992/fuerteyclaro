<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ordenes', function (Blueprint $table) {

            $table->id();

            /*
            |--------------------------------------------------------------------------
            | IDENTIFICACIÓN DE LA ORDEN
            |--------------------------------------------------------------------------
            */

            $table->uuid('uuid')->unique();

            /*
            |--------------------------------------------------------------------------
            | USUARIO VINCULADO
            |--------------------------------------------------------------------------
            |
            | Puede ser nulo porque el comprador no necesita
            | tener una cuenta al momento de contratar.
            |
            */

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            /*
            |--------------------------------------------------------------------------
            | DATOS DEL COMPRADOR
            |--------------------------------------------------------------------------
            */

            $table->string('nombre_comprador', 255);

            $table->string('email_comprador', 255);

            $table->string('telefono_comprador', 30)
                ->nullable();

            $table->char('pais_comprador', 2)
                ->nullable();

            $table->string('idioma', 5)
                ->default('es');

            $table->string('zona_horaria', 64)
                ->default('UTC');

            /*
            |--------------------------------------------------------------------------
            | INFORMACIÓN ECONÓMICA
            |--------------------------------------------------------------------------
            */

            $table->decimal('subtotal', 12, 2);

            $table->decimal('descuento', 12, 2)
                ->default(0);

            $table->decimal('total', 12, 2);

            $table->char('moneda', 3)
                ->default('USD');

            /*
            |--------------------------------------------------------------------------
            | TIPO DE CONTRATACIÓN
            |--------------------------------------------------------------------------
            */

            $table->enum('tipo_pago', [
                'unico',
                'suscripcion',
            ]);

            /*
            |--------------------------------------------------------------------------
            | ESTADO DE LA ORDEN
            |--------------------------------------------------------------------------
            */

            $table->enum('estado', [
                'pendiente',
                'procesando',
                'pagada',
                'cancelada',
                'vencida',
                'fallida',
                'reembolsada',
                'reembolsada_parcialmente',
            ])->default('pendiente');

            /*
            |--------------------------------------------------------------------------
            | ORIGEN DE LA CONTRATACIÓN
            |--------------------------------------------------------------------------
            */

            $table->enum('origen', [
                'web',
                'estudiante',
                'administracion',
            ])->default('web');

            /*
            |--------------------------------------------------------------------------
            | ACEPTACIÓN DE TÉRMINOS Y CONDICIONES
            |--------------------------------------------------------------------------
            */

            $table->timestamp('terminos_aceptados_at')
                ->nullable();

            $table->string('terminos_version', 50)
                ->nullable();

            $table->timestamp('privacidad_aceptada_at')
                ->nullable();

            $table->string('privacidad_version', 50)
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | FECHAS DE CONTROL
            |--------------------------------------------------------------------------
            */

            $table->timestamp('vence_at')
                ->nullable();

            $table->timestamp('pagada_at')
                ->nullable();

            $table->timestamp('cancelada_at')
                ->nullable();

            $table->timestamp('procesada_at')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | OBSERVACIONES ADMINISTRATIVAS
            |--------------------------------------------------------------------------
            */

            $table->text('observaciones')
                ->nullable();

            $table->timestamps();

            /*
            |--------------------------------------------------------------------------
            | ÍNDICES
            |--------------------------------------------------------------------------
            */

            $table->index('email_comprador');

            $table->index('estado');

            $table->index('tipo_pago');

            $table->index('created_at');

            $table->index([
                'estado',
                'vence_at',
            ]);

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ordenes');
    }
};