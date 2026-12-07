<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('productos', function (Blueprint $table) {

            $table->id();

            /*
            |--------------------------------------------------------------------------
            | IDENTIFICACIÓN
            |--------------------------------------------------------------------------
            */

            $table->string('codigo', 50)->unique();

            $table->string('slug', 100)->unique();

            /*
            |--------------------------------------------------------------------------
            | INFORMACIÓN COMERCIAL BILINGÜE
            |--------------------------------------------------------------------------
            */

            $table->string('nombre_es', 150);

            $table->string('nombre_en', 150);

            $table->text('descripcion_es')->nullable();

            $table->text('descripcion_en')->nullable();

            /*
            |--------------------------------------------------------------------------
            | MODALIDAD Y TIPO DE CONTRATACIÓN
            |--------------------------------------------------------------------------
            */

            $table->enum('modalidad', [
                'grupal',
                'individual',
            ]);

            $table->enum('tipo_pago', [
                'suscripcion',
                'unico',
            ]);

            /*
            |--------------------------------------------------------------------------
            | PRECIO Y MONEDA
            |--------------------------------------------------------------------------
            */

            $table->decimal('precio', 10, 2);

            $table->char('moneda', 3)->default('USD');

            /*
            |--------------------------------------------------------------------------
            | CONDICIONES DEL SERVICIO
            |--------------------------------------------------------------------------
            */

            $table->unsignedSmallInteger('cantidad_encuentros');

            $table->unsignedSmallInteger('plazo_reserva_dias')
                ->default(14);

            $table->enum('intervalo_facturacion', [
                'mensual',
                'anual',
            ])->nullable();

            /*
            |--------------------------------------------------------------------------
            | INTEGRACIÓN CON PAYPAL
            |--------------------------------------------------------------------------
            */

            $table->string('paypal_product_id', 100)
                ->nullable();

            $table->string('paypal_plan_id', 100)
                ->nullable()
                ->unique();

            /*
            |--------------------------------------------------------------------------
            | ESTADO Y VISIBILIDAD
            |--------------------------------------------------------------------------
            */

            $table->boolean('destacado')
                ->default(false);

            $table->boolean('visible_web')
                ->default(false);

            $table->boolean('activo')
                ->default(false);

            $table->unsignedSmallInteger('orden')
                ->default(0);

            /*
            |--------------------------------------------------------------------------
            | AUDITORÍA
            |--------------------------------------------------------------------------
            */

            $table->timestamps();

            /*
            |--------------------------------------------------------------------------
            | ÍNDICES
            |--------------------------------------------------------------------------
            */

            $table->index('modalidad');

            $table->index('tipo_pago');

            $table->index([
                'visible_web',
                'activo',
                'orden',
            ]);

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('productos');
    }
};