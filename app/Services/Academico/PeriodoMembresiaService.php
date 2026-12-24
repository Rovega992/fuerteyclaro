<?php

namespace App\Services\Academico;

use App\Models\Estudiante;
use App\Models\Orden;
use App\Models\Pago;
use App\Models\PeriodoMembresia;
use App\Models\Suscripcion;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PeriodoMembresiaService
{
    /*
    |--------------------------------------------------------------------------
    | Generación de períodos desde pagos confirmados
    |--------------------------------------------------------------------------
    */

    public function generarDesdePago(int $pagoId): array
    {
        return DB::transaction(function () use ($pagoId) {

            $referencia = Pago::query()
                ->findOrFail($pagoId);

            $orden = Orden::query()
                ->lockForUpdate()
                ->findOrFail($referencia->orden_id);

            $pago = Pago::query()
                ->lockForUpdate()
                ->findOrFail($pagoId);

            $pago->setRelation('orden', $orden);

            /*
            |--------------------------------------------------------------------------
            | Período previamente generado
            |--------------------------------------------------------------------------
            */

            $existente = PeriodoMembresia::query()
                ->delPago($pago->id)
                ->lockForUpdate()
                ->first();

            if ($existente) {

                return $this->resultado(
                    $existente,
                    false
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Condiciones comerciales
            |--------------------------------------------------------------------------
            */

            if (!$pago->puedeGenerarPeriodoMembresia()) {

                throw new RuntimeException(
                    'El pago no reúne las condiciones para generar una membresía.'
                );
            }

            $suscripcion = Suscripcion::query()
                ->lockForUpdate()
                ->findOrFail($pago->suscripcion_id);

            $estudiante = Estudiante::query()
                ->where('user_id', $pago->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            /*
            |--------------------------------------------------------------------------
            | Fechas de referencia
            |--------------------------------------------------------------------------
            */

            $ahora = CarbonImmutable::now('UTC')
                ->startOfSecond();

            $confirmado = CarbonImmutable::parse(
                $pago->confirmado_at
            )->utc();

            if ($confirmado->gt($ahora)) {

                throw new RuntimeException(
                    'La fecha de confirmación del pago es futura.'
                );
            }

            if (
                !$suscripcion->primer_pago_at
                || !$suscripcion->ultimo_pago_at
                || !$suscripcion->proximo_cobro_at
            ) {

                throw new RuntimeException(
                    'La suscripción no dispone de fechas de facturación suficientes.'
                );
            }

            $primerPago = CarbonImmutable::parse(
                $suscripcion->primer_pago_at
            )->utc();

            $ultimoPago = CarbonImmutable::parse(
                $suscripcion->ultimo_pago_at
            )->utc();

            $proximoCobro = CarbonImmutable::parse(
                $suscripcion->proximo_cobro_at
            )->utc();

            /*
            |--------------------------------------------------------------------------
            | Intervalo contratado
            |--------------------------------------------------------------------------
            */

            $intervalo = $suscripcion->intervalo_facturacion;

            $cantidad = (int) $suscripcion->intervalo_cantidad;

            if (
                $intervalo !== PeriodoMembresia::INTERVALO_MENSUAL
                || $cantidad !== 1
            ) {

                throw new RuntimeException(
                    'El intervalo de facturación no está contemplado.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Períodos anteriores
            |--------------------------------------------------------------------------
            */

            $periodos = PeriodoMembresia::query()
                ->deSuscripcion($suscripcion->id)
                ->orderByDesc('fin_at')
                ->lockForUpdate()
                ->get();

            $anterior = $periodos->first();

            /*
            |--------------------------------------------------------------------------
            | Determinación del tipo de período
            |--------------------------------------------------------------------------
            */

            $esInicial = $confirmado->equalTo($primerPago);

            /*
            |--------------------------------------------------------------------------
            | Correspondencia con el ciclo de facturación
            |--------------------------------------------------------------------------
            |
            | El próximo cobro representa el ciclo actual de PayPal.
            | No debe utilizarse para reconstruir pagos históricos
            | que correspondan a otros ciclos.
            |
            */

            if (!$confirmado->equalTo($ultimoPago)) {

                throw new RuntimeException(
                    'No se dispone de las fechas históricas del ciclo correspondiente al pago.'
                );
            }

            $ciclos = (int) $suscripcion->ciclos_completados;

            /*
            |--------------------------------------------------------------------------
            | Primer período
            |--------------------------------------------------------------------------
            */

            if ($esInicial) {

                if ($anterior || $ciclos !== 1) {

                    throw new RuntimeException(
                        'No se pudo identificar inequívocamente el primer ciclo.'
                    );
                }

                $tipo = PeriodoMembresia::TIPO_INICIAL;

                $inicio = $confirmado;

                $fin = $proximoCobro;

            } else {

                /*
                |--------------------------------------------------------------------------
                | Renovación
                |--------------------------------------------------------------------------
                */

                if (!$anterior) {

                    throw new RuntimeException(
                        'La renovación no dispone de un período académico anterior.'
                    );
                }

                if ($ciclos !== $periodos->count() + 1) {

                    throw new RuntimeException(
                        'Existen ciclos de facturación pendientes de conciliación.'
                    );
                }

                $tipo = PeriodoMembresia::TIPO_RENOVACION;

                $finAnterior = CarbonImmutable::parse(
                    $anterior->fin_at
                )->utc();

                /*
                |--------------------------------------------------------------------------
                | Inicio de cobertura
                |--------------------------------------------------------------------------
                |
                | Pago anticipado: final del período anterior.
                | Pago puntual: final del período anterior.
                | Pago atrasado: confirmación del nuevo pago.
                |
                | El fin mantiene el calendario de PayPal.
                |
                */

                $inicio = $confirmado->gt($finAnterior)
                    ? $confirmado
                    : $finAnterior;

                $fin = $proximoCobro;

                if ($fin->gt($finAnterior->addMonthNoOverflow())) {

                    throw new RuntimeException(
                        'El cierre informado supera el siguiente ciclo mensual esperado.'
                    );
                }
            }

            /*
            |--------------------------------------------------------------------------
            | Comprobación de vigencia
            |--------------------------------------------------------------------------
            */

            if ($fin->lte($inicio)) {

                throw new RuntimeException(
                    'Las fechas del período académico no son válidas.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Evitar superposición de períodos
            |--------------------------------------------------------------------------
            */

            $superpuesto = PeriodoMembresia::query()
                ->deSuscripcion($suscripcion->id)
                ->superpuestos($inicio, $fin)
                ->exists();

            if ($superpuesto) {

                throw new RuntimeException(
                    'El período académico se superpone con otro existente.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | Estado temporal
            |--------------------------------------------------------------------------
            */

            $estado = $this->determinarEstado(
                $inicio,
                $fin,
                $ahora
            );

            /*
            |--------------------------------------------------------------------------
            | Generación del período
            |--------------------------------------------------------------------------
            */

            $periodo = PeriodoMembresia::query()->create([

                'estudiante_id' => $estudiante->id,

                'suscripcion_id' => $suscripcion->id,

                'orden_item_id' => $suscripcion->orden_item_id,

                'pago_id' => $pago->id,

                'tipo' => $tipo,

                'intervalo_facturacion' => $intervalo,

                'intervalo_cantidad' => $cantidad,

                'inicio_at' => $inicio,

                'fin_at' => $fin,

                'estado' => $estado,

                'generado_at' => $ahora,

            ]);

            return $this->resultado(
                $periodo,
                true
            );

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Determinación del estado temporal
    |--------------------------------------------------------------------------
    */

    private function determinarEstado(
        CarbonImmutable $inicio,
        CarbonImmutable $fin,
        CarbonImmutable $ahora
    ): string {

        if ($fin->lte($ahora)) {

            return PeriodoMembresia::ESTADO_VENCIDO;
        }

        if ($inicio->gt($ahora)) {

            return PeriodoMembresia::ESTADO_PENDIENTE;
        }

        return PeriodoMembresia::ESTADO_VIGENTE;
    }

    /*
    |--------------------------------------------------------------------------
    | Actualización de estados temporales
    |--------------------------------------------------------------------------
    */

    public function actualizarEstados(): array
    {
        return DB::transaction(function () {

            $vencidos = PeriodoMembresia::query()
                ->pendientesDeVencimiento()
                ->update([
                    'estado' => PeriodoMembresia::ESTADO_VENCIDO,
                ]);

            $activados = PeriodoMembresia::query()
                ->pendientesDeActivacion()
                ->update([
                    'estado' => PeriodoMembresia::ESTADO_VIGENTE,
                ]);

            return [
                'activados' => $activados,
                'vencidos' => $vencidos,
            ];

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Resultado de la generación
    |--------------------------------------------------------------------------
    */

    private function resultado(
        PeriodoMembresia $periodo,
        bool $generado
    ): array {

        return [

            'pago_id' => $periodo->pago_id,

            'suscripcion_id' => $periodo->suscripcion_id,

            'estudiante_id' => $periodo->estudiante_id,

            'periodo_id' => $periodo->id,

            'generado' => $generado,

            'existente' => !$generado,

            'tipo' => $periodo->tipo,

            'estado' => $periodo->estado,

            'inicio_at' => $periodo->inicio_at->toIso8601String(),

            'fin_at' => $periodo->fin_at->toIso8601String(),

        ];
    }
}