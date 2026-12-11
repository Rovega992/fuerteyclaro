<?php

namespace App\Services\Academico;

use App\Models\CreditoClase;
use App\Models\Estudiante;
use App\Models\MovimientoCredito;
use App\Models\Orden;
use App\Models\OrdenItem;
use App\Models\Pago;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreditoClaseService
{
    /*
    |--------------------------------------------------------------------------
    | CONSULTAS
    |--------------------------------------------------------------------------
    */

    public function obtener(int $creditoId): CreditoClase
    {
        return CreditoClase::query()
            ->with([
                'estudiante.user',
                'ordenItem',
                'pago',
                'encuentro',
            ])
            ->findOrFail($creditoId);
    }

    public function obtenerPorUuid(string $uuid): CreditoClase
    {
        return CreditoClase::query()
            ->with([
                'estudiante.user',
                'ordenItem',
                'pago',
                'encuentro',
            ])
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    public function obtenerPorEstudiante(
        int $estudianteId,
        ?string $estado = null
    ): Collection {

        Estudiante::query()->findOrFail($estudianteId);

        $query = CreditoClase::query()
            ->delEstudiante($estudianteId)
            ->with([
                'ordenItem',
                'pago',
                'encuentro',
            ]);

        if ($estado !== null) {

            $this->validarEstado($estado);

            $query->where('estado', $estado);
        }

        return $query
            ->ordenados()
            ->get();
    }

    public function obtenerPorPago(int $pagoId): Collection
    {
        Pago::query()->findOrFail($pagoId);

        return CreditoClase::query()
            ->delPago($pagoId)
            ->with([
                'ordenItem',
                'estudiante.user',
                'encuentro',
            ])
            ->orderBy('orden_item_id')
            ->orderBy('numero_credito')
            ->get();
    }

    public function obtenerDisponibles(
        int $estudianteId
    ): Collection {

        Estudiante::query()->findOrFail($estudianteId);

        return CreditoClase::query()
            ->delEstudiante($estudianteId)
            ->disponiblesVigentes()
            ->with([
                'ordenItem',
                'pago',
            ])
            ->porVencimiento()
            ->get();
    }

    public function obtenerReservados(
        int $estudianteId
    ): Collection {

        return $this->obtenerPorEstudiante(
            $estudianteId,
            CreditoClase::ESTADO_RESERVADO
        );
    }

    public function obtenerProximosAVencer(
        int $estudianteId,
        int $dias = 3
    ): Collection {

        Estudiante::query()->findOrFail($estudianteId);

        if ($dias < 0) {

            throw ValidationException::withMessages([
                'dias' => 'La cantidad de días no puede ser negativa.',
            ]);
        }

        return CreditoClase::query()
            ->delEstudiante($estudianteId)
            ->proximosAVencer($dias)
            ->with('ordenItem')
            ->porVencimiento()
            ->get();
    }

    public function obtenerMovimientos(
        int $creditoId
    ): Collection {

        CreditoClase::query()->findOrFail($creditoId);

        return MovimientoCredito::query()
            ->delCredito($creditoId)
            ->with([
                'usuario',
                'encuentroAnterior',
                'encuentroNuevo',
                'pagoReembolso',
            ])
            ->cronologicos()
            ->get();
    }

    /*
    |--------------------------------------------------------------------------
    | GENERACIÓN DE CRÉDITOS
    |--------------------------------------------------------------------------
    */

    public function generarDesdePago(int $pagoId): array
    {
        return DB::transaction(function () use ($pagoId) {

            /*
            |--------------------------------------------------------------------------
            | Bloqueo de la orden y del pago
            |--------------------------------------------------------------------------
            */

            $referencia = Pago::query()->findOrFail($pagoId);

            $orden = Orden::query()
                ->lockForUpdate()
                ->findOrFail($referencia->orden_id);

            $pago = Pago::query()
                ->lockForUpdate()
                ->findOrFail($pagoId);

            if ((int) $pago->orden_id !== (int) $orden->id) {

                throw ValidationException::withMessages([
                    'pago' => 'La vinculación del pago con la orden no es válida.',
                ]);
            }

            $pago->setRelation('orden', $orden);

            /*
            |--------------------------------------------------------------------------
            | Validación comercial
            |--------------------------------------------------------------------------
            */

            if (!$pago->puedeGenerarCreditosIndividuales()) {

                throw ValidationException::withMessages([
                    'pago' => 'El pago no reúne las condiciones necesarias para generar créditos individuales.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Estudiante titular
            |--------------------------------------------------------------------------
            */

            $estudiante = Estudiante::query()
                ->where('user_id', $pago->user_id)
                ->lockForUpdate()
                ->first();

            if ($estudiante === null) {

                throw ValidationException::withMessages([
                    'estudiante' => 'El titular del pago no posee un perfil de estudiante.',
                ]);
            }

            /*
            |--------------------------------------------------------------------------
            | Datos históricos de la contratación
            |--------------------------------------------------------------------------
            */

            $items = $orden->items()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {

                throw ValidationException::withMessages([
                    'orden' => 'La orden no posee productos contratados.',
                ]);
            }

            foreach ($items as $item) {

                $this->validarItem($item);
            }

            /*
            |--------------------------------------------------------------------------
            | Fechas de generación y vencimiento
            |--------------------------------------------------------------------------
            */

            $ahora = CarbonImmutable::now('UTC')
                ->setMicrosecond(0);

            $confirmadoAt = CarbonImmutable::instance(
                $pago->confirmado_at
            )
                ->utc()
                ->setMicrosecond(0);

            if ($confirmadoAt->gt($ahora)) {

                throw ValidationException::withMessages([
                    'pago' => 'La fecha de confirmación del pago no puede ser futura.',
                ]);
            }

            $resultado = [
                'pago_id' => $pago->id,
                'orden_id' => $orden->id,
                'estudiante_id' => $estudiante->id,
                'creditos_esperados' => 0,
                'generados' => 0,
                'existentes' => 0,
                'vencidos' => 0,
                'creditos_ids' => [],
            ];

            /*
            |--------------------------------------------------------------------------
            | Generación por producto contratado
            |--------------------------------------------------------------------------
            */

            foreach ($items as $item) {

                $cantidad = $item->cantidadCreditosAGenerar();

                $venceAt = $confirmadoAt->addDays(
                    $item->plazo_reserva_dias
                );

                $resultado['creditos_esperados'] += $cantidad;

                $creditosExistentes = CreditoClase::query()
                    ->delItem($item->id)
                    ->lockForUpdate()
                    ->get();

                /*
                |--------------------------------------------------------------------------
                | Evitar duplicar derechos por otro pago de la misma orden
                |--------------------------------------------------------------------------
                */

                foreach ($creditosExistentes as $existente) {

                    if (
                        (int) $existente->pago_id !== (int) $pago->id
                        || (int) $existente->estudiante_id !== (int) $estudiante->id
                        || $existente->numero_credito < 1
                        || $existente->numero_credito > $cantidad
                    ) {

                        throw ValidationException::withMessages([
                            'credito' => 'Se detectaron créditos incompatibles con la contratación.',
                        ]);
                    }
                }

                $creditosExistentes = $creditosExistentes
                    ->keyBy('numero_credito');

                /*
                |--------------------------------------------------------------------------
                | Un crédito por cada encuentro contratado
                |--------------------------------------------------------------------------
                */

                for ($numero = 1; $numero <= $cantidad; $numero++) {

                    $credito = $creditosExistentes->get($numero);

                    if ($credito !== null) {

                        $this->validarGeneracionExistente($credito);

                        $resultado['existentes']++;

                    } else {

                        $credito = CreditoClase::create([
                            'estudiante_id' => $estudiante->id,
                            'orden_item_id' => $item->id,
                            'pago_id' => $pago->id,
                            'numero_credito' => $numero,
                            'encuentro_id' => null,
                            'estado' => CreditoClase::ESTADO_DISPONIBLE,
                            'generado_at' => $ahora,
                            'vence_at' => $venceAt,
                            'reservado_at' => null,
                            'consumido_at' => null,
                            'revocado_at' => null,
                            'motivo_revocacion' => null,
                            'observaciones' => null,
                        ]);

                        $this->registrarGeneracion(
                            $credito,
                            $ahora
                        );

                        $resultado['generados']++;
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | Pagos procesados fuera del plazo de reserva
                    |--------------------------------------------------------------------------
                    */

                    if (
                        $credito->estaDisponible()
                        && !$credito->tieneEncuentroAsignado()
                        && $credito->vence_at->lte($ahora)
                    ) {

                        $this->aplicarVencimiento(
                            $credito,
                            $ahora
                        );

                        $resultado['vencidos']++;
                    }

                    $resultado['creditos_ids'][] = $credito->id;
                }
            }

            return $resultado;

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | DISPONIBILIDAD DE CRÉDITOS
    |--------------------------------------------------------------------------
    */

    public function tieneCreditosDisponibles(
        int $estudianteId
    ): bool {

        return CreditoClase::query()
            ->delEstudiante($estudianteId)
            ->disponiblesVigentes()
            ->exists();
    }

    public function cantidadDisponibles(
        int $estudianteId
    ): int {

        return CreditoClase::query()
            ->delEstudiante($estudianteId)
            ->disponiblesVigentes()
            ->count();
    }

    public function obtenerSiguienteDisponible(
        int $estudianteId
    ): ?CreditoClase {

        return CreditoClase::query()
            ->delEstudiante($estudianteId)
            ->disponiblesVigentes()
            ->porVencimiento()
            ->first();
    }

    public function puedeReservar(
        int $estudianteId
    ): bool {

        $estudiante = Estudiante::query()
            ->findOrFail($estudianteId);

        return $estudiante->tieneAccesoAcademico()
            && $this->tieneCreditosDisponibles($estudianteId);
    }

    /*
    |--------------------------------------------------------------------------
    | VENCIMIENTO INDIVIDUAL
    |--------------------------------------------------------------------------
    */

    public function vencer(int $creditoId): CreditoClase
    {
        return DB::transaction(function () use ($creditoId) {

            $credito = CreditoClase::query()
                ->lockForUpdate()
                ->findOrFail($creditoId);

            if ($credito->estaVencido()) {

                return $credito;
            }

            $ahora = CarbonImmutable::now('UTC')
                ->setMicrosecond(0);

            if (
                !$credito->estaDisponible()
                || $credito->tieneEncuentroAsignado()
                || $credito->vence_at->gt($ahora)
            ) {

                throw ValidationException::withMessages([
                    'credito' => 'El crédito no reúne las condiciones para su vencimiento.',
                ]);
            }

            $this->aplicarVencimiento(
                $credito,
                $ahora
            );

            return $credito->refresh();

        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | PROCESAMIENTO MASIVO DE VENCIMIENTOS
    |--------------------------------------------------------------------------
    */

    public function procesarVencimientos(
        ?int $estudianteId = null
    ): array {

        if ($estudianteId !== null) {

            Estudiante::query()->findOrFail($estudianteId);
        }

        $resultado = [
            'procesados' => 0,
            'vencidos' => 0,
            'omitidos' => 0,
            'errores' => 0,
        ];

        $query = CreditoClase::query()
            ->pendientesDeVencimiento();

        if ($estudianteId !== null) {

            $query->delEstudiante($estudianteId);
        }

        $query->chunkById(100, function ($creditos) use (
            &$resultado
        ) {

            foreach ($creditos as $credito) {

                $resultado['procesados']++;

                try {

                    $vencido = DB::transaction(function () use (
                        $credito
                    ) {

                        $actual = CreditoClase::query()
                            ->lockForUpdate()
                            ->findOrFail($credito->id);

                        $ahora = CarbonImmutable::now('UTC')
                            ->setMicrosecond(0);

                        if (
                            !$actual->estaDisponible()
                            || $actual->tieneEncuentroAsignado()
                            || $actual->vence_at->gt($ahora)
                        ) {

                            return false;
                        }

                        $this->aplicarVencimiento(
                            $actual,
                            $ahora
                        );

                        return true;

                    }, 3);

                    if ($vencido) {

                        $resultado['vencidos']++;

                    } else {

                        $resultado['omitidos']++;
                    }

                } catch (\Throwable $exception) {

                    report($exception);

                    $resultado['errores']++;
                }
            }
        });

        return $resultado;
    }

    /*
    |--------------------------------------------------------------------------
    | RESUMEN DEL ESTUDIANTE
    |--------------------------------------------------------------------------
    */

    public function resumenEstudiante(
        int $estudianteId
    ): array {

        $estudiante = Estudiante::query()
            ->findOrFail($estudianteId);

        $creditos = CreditoClase::query()
            ->delEstudiante($estudianteId)
            ->get();

        $ahora = CarbonImmutable::now('UTC');

        $disponibles = $creditos->filter(
            fn (CreditoClase $credito) =>
                $credito->estaDisponible()
                && !$credito->tieneEncuentroAsignado()
                && $credito->vence_at->gt($ahora)
        );

        $pendientesVencimiento = $creditos->filter(
            fn (CreditoClase $credito) =>
                $credito->estaDisponible()
                && !$credito->tieneEncuentroAsignado()
                && $credito->vence_at->lte($ahora)
        );

        $proximoVencimiento = $disponibles
            ->sortBy('vence_at')
            ->first();

        $tieneAcceso = $estudiante->tieneAccesoAcademico();

        return [
            'estudiante_id' => $estudiante->id,

            'tiene_acceso_academico' => $tieneAcceso,

            'total_creditos' => $creditos->count(),

            'disponibles' => $disponibles->count(),

            'reservados' => $creditos
                ->where('estado', CreditoClase::ESTADO_RESERVADO)
                ->count(),

            'consumidos' => $creditos
                ->where('estado', CreditoClase::ESTADO_CONSUMIDO)
                ->count(),

            'vencidos' => $creditos
                ->where('estado', CreditoClase::ESTADO_VENCIDO)
                ->count(),

            'revocados' => $creditos
                ->where('estado', CreditoClase::ESTADO_REVOCADO)
                ->count(),

            'pendientes_vencimiento' => $pendientesVencimiento
                ->count(),

            'proximos_a_vencer' => $disponibles
                ->filter(
                    fn (CreditoClase $credito) =>
                        $credito->vence_at->lte(
                            $ahora->addDays(3)
                        )
                )
                ->count(),

            'proximo_vencimiento_at' => $proximoVencimiento
                ?->vence_at,

            'puede_reservar' => $tieneAcceso
                && $disponibles->isNotEmpty(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDACIONES INTERNAS
    |--------------------------------------------------------------------------
    */

    private function validarItem(OrdenItem $item): void
    {
        if (
            !$item->generaCreditosIndividuales()
            || $item->cantidad < 1
            || $item->cantidad_encuentros < 1
            || $item->total_encuentros !== (
                $item->cantidad * $item->cantidad_encuentros
            )
            || $item->plazo_reserva_dias < 1
            || $item->moneda !== 'USD'
        ) {

            throw ValidationException::withMessages([
                'orden_item' => 'El producto contratado no posee condiciones válidas para generar créditos individuales.',
            ]);
        }
    }

    private function validarEstado(string $estado): void
    {
        $estados = [
            CreditoClase::ESTADO_DISPONIBLE,
            CreditoClase::ESTADO_RESERVADO,
            CreditoClase::ESTADO_CONSUMIDO,
            CreditoClase::ESTADO_VENCIDO,
            CreditoClase::ESTADO_REVOCADO,
        ];

        if (!in_array($estado, $estados, true)) {

            throw ValidationException::withMessages([
                'estado' => 'El estado del crédito no es válido.',
            ]);
        }
    }

    private function validarGeneracionExistente(
        CreditoClase $credito
    ): void {

        $movimientos = MovimientoCredito::query()
            ->delCredito($credito->id)
            ->generaciones()
            ->lockForUpdate()
            ->get();

        $movimiento = $movimientos->first();

        if (
            $movimientos->count() !== 1
            || $movimiento->clave_idempotencia !==
                $this->claveGeneracion($credito)
            || $movimiento->estado_anterior !== null
            || $movimiento->estado_nuevo !==
                CreditoClase::ESTADO_DISPONIBLE
        ) {

            throw ValidationException::withMessages([
                'credito' => 'El crédito existente no posee un movimiento de generación válido.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | REGISTRO DE GENERACIÓN
    |--------------------------------------------------------------------------
    */

    private function registrarGeneracion(
        CreditoClase $credito,
        CarbonImmutable $fecha
    ): MovimientoCredito {

        return MovimientoCredito::create([
            'credito_clase_id' => $credito->id,

            'tipo' => MovimientoCredito::TIPO_GENERACION,

            'estado_anterior' => null,

            'estado_nuevo' => CreditoClase::ESTADO_DISPONIBLE,

            'encuentro_anterior_id' => null,

            'encuentro_nuevo_id' => null,

            'vencimiento_anterior_at' => null,

            'vencimiento_nuevo_at' => $credito->vence_at,

            'pago_reembolso_id' => null,

            'origen' => MovimientoCredito::ORIGEN_SISTEMA,

            'usuario_id' => null,

            'motivo' => 'Generación por pago individual confirmado.',

            'observaciones' => null,

            'clave_idempotencia' => $this->claveGeneracion(
                $credito
            ),

            'fecha_at' => $fecha,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | APLICACIÓN DEL VENCIMIENTO
    |--------------------------------------------------------------------------
    */

    private function aplicarVencimiento(
        CreditoClase $credito,
        CarbonImmutable $fecha
    ): void {

        $estadoAnterior = $credito->estado;

        $credito->estado = CreditoClase::ESTADO_VENCIDO;

        $credito->save();

        MovimientoCredito::create([
            'credito_clase_id' => $credito->id,

            'tipo' => MovimientoCredito::TIPO_VENCIMIENTO,

            'estado_anterior' => $estadoAnterior,

            'estado_nuevo' => CreditoClase::ESTADO_VENCIDO,

            'encuentro_anterior_id' => null,

            'encuentro_nuevo_id' => null,

            'vencimiento_anterior_at' => $credito->vence_at,

            'vencimiento_nuevo_at' => $credito->vence_at,

            'pago_reembolso_id' => null,

            'origen' => MovimientoCredito::ORIGEN_SISTEMA,

            'usuario_id' => null,

            'motivo' => 'Vencimiento del plazo para realizar la reserva.',

            'observaciones' => null,

            'clave_idempotencia' => sprintf(
                'credito:%d:vencimiento:%s',
                $credito->id,
                $credito->vence_at->format('YmdHis')
            ),

            'fecha_at' => $fecha,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | CLAVES DE IDEMPOTENCIA
    |--------------------------------------------------------------------------
    */

    private function claveGeneracion(
        CreditoClase $credito
    ): string {

        return sprintf(
            'pago:%d:item:%d:credito:%d:generacion',
            $credito->pago_id,
            $credito->orden_item_id,
            $credito->numero_credito
        );
    }
}