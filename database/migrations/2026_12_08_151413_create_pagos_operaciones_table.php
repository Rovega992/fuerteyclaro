<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pagos_operaciones', function (Blueprint $table) {

            /*
            |--------------------------------------------------------------------------
            | IDENTIFICACIÓN
            |--------------------------------------------------------------------------
            */

            $table->id();

            $table->uuid('uuid')->unique();

            /*
            |--------------------------------------------------------------------------
            | RELACIONES
            |--------------------------------------------------------------------------
            */

            $table->foreignId('orden_id')
                ->nullable()
                ->constrained('ordenes')
                ->restrictOnDelete();

            $table->foreignId('pago_id')
                ->nullable()
                ->constrained('pagos')
                ->restrictOnDelete();

            $table->foreignId('producto_id')
                ->nullable()
                ->constrained('productos')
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
            | TIPO DE OPERACIÓN
            |--------------------------------------------------------------------------
            */

            $table->string('operacion', 100);

            $table->string('metodo_http', 10);

            $table->string('endpoint', 500);

            /*
            |--------------------------------------------------------------------------
            | IDEMPOTENCIA
            |--------------------------------------------------------------------------
            */

            $table->uuid('clave_idempotencia')
                ->unique();

            $table->string('clave_operacion', 191);

            /*
            |--------------------------------------------------------------------------
            | IDENTIFICADORES EXTERNOS
            |--------------------------------------------------------------------------
            */

            $table->string('recurso_externo_id', 100)
                ->nullable();

            $table->string('paypal_debug_id', 100)
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | ESTADO DE LA OPERACIÓN
            |--------------------------------------------------------------------------
            */

            $table->enum('estado', [
                'pendiente',
                'procesando',
                'exitosa',
                'fallida',
                'indeterminada',
                'cancelada',
            ])->default('pendiente');

            $table->unsignedSmallInteger('codigo_http')
                ->nullable();

            $table->unsignedInteger('intentos')
                ->default(0);

            /*
            |--------------------------------------------------------------------------
            | SOLICITUD Y RESPUESTA
            |--------------------------------------------------------------------------
            |
            | Solamente se almacenará información previamente
            | filtrada. Nunca credenciales ni tokens de acceso.
            |
            */

            $table->json('solicitud')
                ->nullable();

            $table->json('respuesta')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | ERRORES
            |--------------------------------------------------------------------------
            */

            $table->string('codigo_error', 100)
                ->nullable();

            $table->text('mensaje_error')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | SEGUIMIENTO TEMPORAL
            |--------------------------------------------------------------------------
            */

            $table->timestamp('iniciada_at')
                ->nullable();

            $table->timestamp('ultimo_intento_at')
                ->nullable();

            $table->timestamp('finalizada_at')
                ->nullable();

            $table->timestamp('proximo_intento_at')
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

            $table->index('operacion');

            $table->index('estado');

            $table->index('recurso_externo_id');

            $table->index('paypal_debug_id');

            $table->index([
                'estado',
                'proximo_intento_at',
            ], 'pagos_operaciones_reintentos_index');

            /*
            |--------------------------------------------------------------------------
            | PREVENCIÓN DE OPERACIONES DUPLICADAS
            |--------------------------------------------------------------------------
            */

            $table->unique(
                [
                    'proveedor',
                    'entorno',
                    'clave_operacion',
                ],
                'pagos_operaciones_clave_unique'
            );

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagos_operaciones');
    }
};