<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orden_items', function (Blueprint $table) {

            $table->id();

            /*
            |--------------------------------------------------------------------------
            | RELACIONES
            |--------------------------------------------------------------------------
            */

            $table->foreignId('orden_id')
                ->constrained('ordenes')
                ->restrictOnDelete();

            $table->foreignId('producto_id')
                ->constrained('productos')
                ->restrictOnDelete();

            /*
            |--------------------------------------------------------------------------
            | INFORMACIÓN ORIGINAL DEL PRODUCTO
            |--------------------------------------------------------------------------
            |
            | Se conserva una copia de la información comercial
            | vigente al momento de generar la orden.
            |
            */

            $table->string('producto_codigo', 50);

            $table->string('producto_slug', 100);

            $table->string('nombre_es', 150);

            $table->string('nombre_en', 150);

            $table->text('descripcion_es')
                ->nullable();

            $table->text('descripcion_en')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | MODALIDAD Y TIPO DE PAGO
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

            $table->enum('intervalo_facturacion', [
                'mensual',
                'anual',
            ])->nullable();

            /*
            |--------------------------------------------------------------------------
            | CONDICIONES COMERCIALES
            |--------------------------------------------------------------------------
            */

            $table->unsignedSmallInteger('cantidad')
                ->default(1);

            $table->unsignedSmallInteger('cantidad_encuentros');

            $table->unsignedInteger('total_encuentros');

            $table->unsignedSmallInteger('plazo_reserva_dias')
                ->default(14);

            /*
            |--------------------------------------------------------------------------
            | INFORMACIÓN ECONÓMICA
            |--------------------------------------------------------------------------
            */

            $table->decimal('precio_unitario', 12, 2);

            $table->decimal('subtotal', 12, 2);

            $table->decimal('descuento', 12, 2)
                ->default(0);

            $table->decimal('total', 12, 2);

            $table->char('moneda', 3)
                ->default('USD');

            /*
            |--------------------------------------------------------------------------
            | REFERENCIAS DE PAYPAL
            |--------------------------------------------------------------------------
            |
            | Se conservan las referencias comerciales originales
            | utilizadas para la contratación.
            |
            */

            $table->string('paypal_product_id', 100)
                ->nullable();

            $table->string('paypal_plan_id', 100)
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | FECHAS E ÍNDICES
            |--------------------------------------------------------------------------
            */

            $table->timestamps();

            $table->index('producto_codigo');

            $table->index('modalidad');

            $table->index('tipo_pago');

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orden_items');
    }
};