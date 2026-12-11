<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pagos', function (Blueprint $table) {

            /*
            |--------------------------------------------------------------------------
            | IDENTIFICACIÓN
            |--------------------------------------------------------------------------
            */

            $table->id();

            $table->uuid('uuid')->unique();

            $table->foreignId('orden_id')
                ->constrained('ordenes')
                ->restrictOnDelete();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            /*
            |--------------------------------------------------------------------------
            | PROVEEDOR Y ENTORNO
            |--------------------------------------------------------------------------
            */

            $table->string('proveedor', 30)
                ->default('paypal');

            $table->enum('entorno', [
                'sandbox',
                'live',
            ]);

            $table->string('merchant_id', 100)
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | TIPO DE PAGO
            |--------------------------------------------------------------------------
            */

            $table->enum('tipo', [
                'unico',
                'suscripcion_inicial',
                'suscripcion_renovacion',
            ]);

            /*
            |--------------------------------------------------------------------------
            | IDENTIFICADORES EXTERNOS
            |--------------------------------------------------------------------------
            */

            $table->string('paypal_order_id', 100)
                ->nullable();

            $table->string('paypal_capture_id', 100)
                ->nullable();

            $table->string('paypal_subscription_id', 100)
                ->nullable();

            $table->string('paypal_transaction_id', 100)
                ->nullable();

            $table->string('paypal_payer_id', 100)
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | IMPORTES
            |--------------------------------------------------------------------------
            */

            $table->decimal('importe', 12, 2);

            $table->decimal('comision', 12, 2)
                ->nullable();

            $table->decimal('importe_neto', 12, 2)
                ->nullable();

            $table->decimal('importe_reembolsado', 12, 2)
                ->default(0);

            $table->char('moneda', 3)
                ->default('USD');

            /*
            |--------------------------------------------------------------------------
            | ESTADO DEL PAGO
            |--------------------------------------------------------------------------
            */

            $table->enum('estado', [
                'pendiente',
                'procesando',
                'completado',
                'fallido',
                'cancelado',
                'reembolsado',
                'reembolsado_parcialmente',
                'revertido',
            ])->default('pendiente');

            $table->string('estado_proveedor', 100)
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | CONFIRMACIÓN Y PROCESAMIENTO
            |--------------------------------------------------------------------------
            */

            $table->timestamp('confirmado_at')
                ->nullable();

            $table->timestamp('procesado_at')
                ->nullable();

            $table->timestamp('fallido_at')
                ->nullable();

            $table->timestamp('cancelado_at')
                ->nullable();

            $table->timestamp('reembolsado_at')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | INFORMACIÓN COMPLEMENTARIA
            |--------------------------------------------------------------------------
            */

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

            $table->index('estado');

            $table->index('tipo');

            $table->index('paypal_order_id');

            $table->index('paypal_subscription_id');

            $table->index('paypal_payer_id');

            $table->index('confirmado_at');

            $table->index([
                'estado',
                'procesado_at',
            ]);

            /*
            |--------------------------------------------------------------------------
            | PREVENCIÓN DE PAGOS DUPLICADOS
            |--------------------------------------------------------------------------
            */

            $table->unique(
                [
                    'proveedor',
                    'entorno',
                    'paypal_capture_id',
                ],
                'pagos_capture_unique'
            );

            $table->unique(
                [
                    'proveedor',
                    'entorno',
                    'paypal_transaction_id',
                ],
                'pagos_transaction_unique'
            );

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagos');
    }
};