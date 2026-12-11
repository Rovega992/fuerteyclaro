<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pagos_reembolsos', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('pago_id')->constrained('pagos')->restrictOnDelete();
            $table->foreignId('pago_operacion_id')->nullable()->constrained('pagos_operaciones')->restrictOnDelete();
            $table->foreignId('solicitado_por')->nullable()->constrained('users')->restrictOnDelete();

            $table->string('proveedor', 30)->default('paypal');
            $table->enum('entorno', ['sandbox', 'live']);
            $table->string('merchant_id', 100);
            $table->string('paypal_refund_id', 100)->nullable();
            $table->decimal('importe', 12, 2);
            $table->char('moneda', 3)->default('USD');
            $table->enum('origen', ['administracion', 'paypal'])->default('paypal');
            $table->enum('estado', [
                'pendiente', 'procesando', 'completado', 'fallido',
                'cancelado', 'indeterminado',
            ])->default('pendiente');
            $table->string('estado_proveedor', 100)->nullable();
            $table->text('motivo')->nullable();
            $table->timestamp('solicitado_at')->nullable();
            $table->timestamp('confirmado_at')->nullable();
            $table->timestamp('procesado_at')->nullable();
            $table->timestamp('fallido_at')->nullable();
            $table->timestamp('cancelado_at')->nullable();
            $table->timestamp('sincronizado_at')->nullable();
            $table->timestamp('estado_proveedor_actualizado_at')->nullable();
            $table->string('codigo_error', 100)->nullable();
            $table->text('mensaje_error')->nullable();
            $table->text('observaciones')->nullable();
            $table->timestamps();

            $table->unique(['proveedor', 'entorno', 'paypal_refund_id'], 'pagos_reembolsos_paypal_unique');
            $table->unique('pago_operacion_id', 'pagos_reembolsos_operacion_unique');
            $table->index(['pago_id', 'estado'], 'pagos_reembolsos_pago_estado_index');
            $table->index(['estado', 'procesado_at'], 'pagos_reembolsos_procesamiento_index');
            $table->index(['proveedor', 'entorno', 'merchant_id'], 'pagos_reembolsos_comercio_index');
            $table->index('confirmado_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagos_reembolsos');
    }
};
