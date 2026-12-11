<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suscripciones', function (Blueprint $table) {

            $table->id();

            $table->uuid('uuid')->unique();

            /*
            |--------------------------------------------------------------------------
            | RELACIONES PRINCIPALES
            |--------------------------------------------------------------------------
            */

            $table->foreignId('orden_id')
                ->unique()
                ->constrained('ordenes')
                ->restrictOnDelete();

            $table->foreignId('orden_item_id')
                ->unique()
                ->constrained('orden_items')
                ->restrictOnDelete();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->foreignId('producto_id')
                ->constrained('productos')
                ->restrictOnDelete();

            $table->foreignId('producto_paypal_id')
                ->constrained('productos_paypal')
                ->restrictOnDelete();

            /*
            |--------------------------------------------------------------------------
            | PROVEEDOR Y CONFIGURACIÓN COMERCIAL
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
            | IDENTIFICADORES EXTERNOS
            |--------------------------------------------------------------------------
            */

            $table->string('paypal_product_id', 100);

            $table->string('paypal_plan_id', 100);

            $table->string('paypal_subscription_id', 100)
                ->nullable();

            $table->string('paypal_payer_id', 100)
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | CONDICIONES COMERCIALES CONTRATADAS
            |--------------------------------------------------------------------------
            |
            | Conservamos las condiciones originales para
            | no depender de futuras modificaciones del
            | catálogo comercial.
            |
            */

            $table->string('nombre_es', 150);

            $table->string('nombre_en', 150);

            $table->decimal('precio', 12, 2);

            $table->char('moneda', 3)
                ->default('USD');

            $table->unsignedSmallInteger('cantidad_encuentros');

            $table->unsignedSmallInteger('plazo_reserva_dias')
                ->default(14);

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
            | ESTADO LOCAL DE LA SUSCRIPCIÓN
            |--------------------------------------------------------------------------
            */

            $table->enum('estado', [

                'pendiente',

                'creando',

                'pendiente_aprobacion',

                'aprobada',

                'activa',

                'suspendida',

                'cancelada',

                'vencida',

                'error',

            ])->default('pendiente');

            /*
            |--------------------------------------------------------------------------
            | ESTADO INFORMADO POR PAYPAL
            |--------------------------------------------------------------------------
            */

            $table->string('estado_proveedor', 100)
                ->nullable();

            $table->text('motivo_estado_proveedor')
                ->nullable();

            $table->timestamp('estado_proveedor_actualizado_at')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | FECHAS DE LA SUSCRIPCIÓN
            |--------------------------------------------------------------------------
            */

            $table->timestamp('creada_paypal_at')
                ->nullable();

            $table->timestamp('aprobada_at')
                ->nullable();

            $table->timestamp('inicio_at')
                ->nullable();

            $table->timestamp('activada_at')
                ->nullable();

            $table->timestamp('suspendida_at')
                ->nullable();

            $table->timestamp('cancelada_at')
                ->nullable();

            $table->timestamp('vencida_at')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | CONTROL DE FACTURACIÓN
            |--------------------------------------------------------------------------
            */

            $table->timestamp('primer_pago_at')
                ->nullable();

            $table->timestamp('ultimo_pago_at')
                ->nullable();

            $table->timestamp('proximo_cobro_at')
                ->nullable();

            $table->unsignedInteger('ciclos_completados')
                ->default(0);

            $table->unsignedInteger('pagos_fallidos')
                ->default(0);

            $table->decimal('saldo_pendiente', 12, 2)
                ->default(0);

            /*
            |--------------------------------------------------------------------------
            | CONTROL DE CANCELACIÓN
            |--------------------------------------------------------------------------
            */

            $table->timestamp('cancelacion_solicitada_at')
                ->nullable();

            $table->foreignId('cancelacion_solicitada_por')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->text('motivo_cancelacion')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | SINCRONIZACIÓN Y CONTROL DE ERRORES
            |--------------------------------------------------------------------------
            */

            $table->timestamp('sincronizado_at')
                ->nullable();

            $table->string('codigo_error', 100)
                ->nullable();

            $table->text('mensaje_error')
                ->nullable();

            $table->text('observaciones')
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

            $table->index('estado_proveedor');

            $table->index('paypal_plan_id');

            $table->index('paypal_payer_id');

            $table->index('proximo_cobro_at');

            $table->index('primer_pago_at');

            $table->index('ultimo_pago_at');

            $table->index('sincronizado_at');

            $table->index(
                [
                    'user_id',
                    'estado',
                ],
                'suscripciones_usuario_estado_index'
            );

            $table->index(
                [
                    'estado',
                    'proximo_cobro_at',
                ],
                'suscripciones_proximos_cobros_index'
            );

            $table->index(
                [
                    'producto_paypal_id',
                    'estado',
                ],
                'suscripciones_plan_estado_index'
            );

            /*
            |--------------------------------------------------------------------------
            | IDENTIFICADOR EXTERNO ÚNICO
            |--------------------------------------------------------------------------
            */

            $table->unique(
                [
                    'proveedor',
                    'entorno',
                    'paypal_subscription_id',
                ],
                'suscripciones_paypal_unique'
            );

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('suscripciones');
    }
};