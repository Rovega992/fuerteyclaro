<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pagos_webhooks', function (Blueprint $table) {

            /*
            |--------------------------------------------------------------------------
            | IDENTIFICACIÓN
            |--------------------------------------------------------------------------
            */

            $table->id();

            $table->uuid('uuid')->unique();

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

            $table->string('webhook_id', 100);

            /*
            |--------------------------------------------------------------------------
            | IDENTIFICACIÓN DEL EVENTO
            |--------------------------------------------------------------------------
            */

            $table->string('evento_id', 100);

            $table->string('tipo_evento', 150);

            $table->string('version_evento', 30)
                ->nullable();

            $table->string('tipo_recurso', 100)
                ->nullable();

            $table->string('recurso_id', 100)
                ->nullable();

            $table->string('version_recurso', 30)
                ->nullable();

            $table->string('resumen', 500)
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | RELACIONES INTERNAS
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

            /*
            |--------------------------------------------------------------------------
            | DATOS DE TRANSMISIÓN
            |--------------------------------------------------------------------------
            */

            $table->string('transmission_id', 150)
                ->nullable();

            $table->timestamp('transmission_at')
                ->nullable();

            $table->string('algoritmo_firma', 100)
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | VERIFICACIÓN DE AUTENTICIDAD
            |--------------------------------------------------------------------------
            */

            $table->enum('estado_verificacion', [
                'pendiente',
                'verificado',
                'invalido',
                'error',
            ])->default('pendiente');

            $table->timestamp('verificado_at')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | ESTADO DEL PROCESAMIENTO
            |--------------------------------------------------------------------------
            */

            $table->enum('estado', [
                'pendiente',
                'procesando',
                'procesado',
                'ignorado',
                'fallido',
                'rechazado',
            ])->default('pendiente');

            $table->unsignedInteger('intentos')
                ->default(0);

            $table->unsignedInteger('recepciones')
                ->default(1);

            /*
            |--------------------------------------------------------------------------
            | CONTENIDO DEL EVENTO
            |--------------------------------------------------------------------------
            |
            | El contenido deberá almacenarse de manera controlada.
            | No se guardarán credenciales ni tokens OAuth.
            |
            */

            $table->json('payload')
                ->nullable();

            $table->json('headers')
                ->nullable();

            $table->char('payload_hash', 64)
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | ERRORES Y OBSERVACIONES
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
            | SEGUIMIENTO TEMPORAL
            |--------------------------------------------------------------------------
            */

            $table->timestamp('evento_creado_at')
                ->nullable();

            $table->timestamp('recibido_at')->useCurrent();

            $table->timestamp('ultima_recepcion_at')
                ->nullable();

            $table->timestamp('procesamiento_iniciado_at')
                ->nullable();

            $table->timestamp('ultimo_intento_at')
                ->nullable();

            $table->timestamp('proximo_intento_at')
                ->nullable();

            $table->timestamp('procesado_at')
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

            $table->index('webhook_id');

            $table->index('tipo_evento');

            $table->index('recurso_id');

            $table->index('estado');

            $table->index('estado_verificacion');

            $table->index('recibido_at');

            $table->index('transmission_id');

            $table->index(
                [
                    'estado',
                    'proximo_intento_at',
                ],
                'pagos_webhooks_reintentos_index'
            );

            /*
            |--------------------------------------------------------------------------
            | PREVENCIÓN DE EVENTOS DUPLICADOS
            |--------------------------------------------------------------------------
            */

            $table->unique(
                [
                    'proveedor',
                    'entorno',
                    'evento_id',
                ],
                'pagos_webhooks_evento_unique'
            );

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagos_webhooks');
    }
};