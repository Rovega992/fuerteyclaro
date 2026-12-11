<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('productos_paypal', function (Blueprint $table) {

            $table->id();

            $table->uuid('uuid')->unique();

            /*
            |--------------------------------------------------------------------------
            | PRODUCTO LOCAL
            |--------------------------------------------------------------------------
            */

            $table->foreignId('producto_id')
                ->constrained('productos')
                ->restrictOnDelete();

            /*
            |--------------------------------------------------------------------------
            | IDENTIFICACIÓN DEL PROVEEDOR
            |--------------------------------------------------------------------------
            */

            $table->string('proveedor', 30)
                ->default('paypal');

            $table->enum('entorno', [
                'sandbox',
                'live',
            ]);

            $table->string('merchant_id', 100);

            $table->char('aplicacion_id', 64);

            /*
            |--------------------------------------------------------------------------
            | VERSIONADO COMERCIAL
            |--------------------------------------------------------------------------
            */

            $table->unsignedInteger('version')
                ->default(1);

            /*
            |--------------------------------------------------------------------------
            | IDENTIFICADORES EXTERNOS
            |--------------------------------------------------------------------------
            */

            $table->string('paypal_product_id', 100)
                ->nullable();

            $table->string('paypal_plan_id', 100)
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | INFORMACIÓN COMERCIAL
            |--------------------------------------------------------------------------
            |
            | Conservamos las condiciones comerciales
            | utilizadas al crear el plan externo.
            |
            */

            $table->string('nombre', 150);

            $table->text('descripcion')
                ->nullable();

            $table->decimal('precio', 12, 2);

            $table->char('moneda', 3)
                ->default('USD');

            $table->unsignedSmallInteger('cantidad_encuentros');

            $table->unsignedSmallInteger('plazo_reserva_dias')
                ->default(14);

            /*
            |--------------------------------------------------------------------------
            | CICLO DE FACTURACIÓN
            |--------------------------------------------------------------------------
            */

            $table->enum('intervalo_facturacion', [
                'mensual',
                'anual',
            ])->default('mensual');

            $table->unsignedSmallInteger('intervalo_cantidad')
                ->default(1);

            $table->boolean('renovacion_automatica')
                ->default(true);

            /*
            |--------------------------------------------------------------------------
            | ESTADOS
            |--------------------------------------------------------------------------
            */

            $table->enum('estado', [

                'pendiente',

                'creando_producto',

                'producto_creado',

                'creando_plan',

                'activo',

                'inactivo',

                'error',

                'archivado',

            ])->default('pendiente');

            $table->string('estado_producto_paypal', 100)
                ->nullable();

            $table->string('estado_plan_paypal', 100)
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | DISPONIBILIDAD COMERCIAL
            |--------------------------------------------------------------------------
            */

            $table->boolean('vigente')
                ->default(false);

            /*
            |--------------------------------------------------------------------------
            | CONTROL DE ERRORES
            |--------------------------------------------------------------------------
            */

            $table->string('codigo_error', 100)
                ->nullable();

            $table->text('mensaje_error')
                ->nullable();

            $table->text('observaciones')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | FECHAS DE CONTROL
            |--------------------------------------------------------------------------
            */

            $table->timestamp('producto_creado_at')
                ->nullable();

            $table->timestamp('plan_creado_at')
                ->nullable();

            $table->timestamp('activado_at')
                ->nullable();

            $table->timestamp('desactivado_at')
                ->nullable();

            $table->timestamp('sincronizado_at')
                ->nullable();

            $table->timestamp('archivado_at')
                ->nullable();

            $table->timestamps();

            /*
            |--------------------------------------------------------------------------
            | ÍNDICES
            |--------------------------------------------------------------------------
            */

            $table->index('proveedor');

            $table->index('entorno');

            $table->index('merchant_id');

            $table->index('aplicacion_id');

            $table->index('estado');

            $table->index('vigente');

            $table->index('paypal_product_id');

            $table->index(
                [
                    'producto_id',
                    'entorno',
                    'vigente',
                ],
                'productos_paypal_vigentes_index'
            );

            /*
            |--------------------------------------------------------------------------
            | VERSIONES ÚNICAS POR CONFIGURACIÓN
            |--------------------------------------------------------------------------
            */

            $table->unique(
                [
                    'producto_id',
                    'proveedor',
                    'entorno',
                    'merchant_id',
                    'aplicacion_id',
                    'version',
                ],
                'productos_paypal_version_unique'
            );

            /*
            |--------------------------------------------------------------------------
            | PLANES EXTERNOS ÚNICOS
            |--------------------------------------------------------------------------
            */

            $table->unique(
                [
                    'proveedor',
                    'entorno',
                    'merchant_id',
                    'paypal_plan_id',
                ],
                'productos_paypal_plan_unique'
            );

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('productos_paypal');
    }
};