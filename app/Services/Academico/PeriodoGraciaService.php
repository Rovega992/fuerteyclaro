<?php

namespace App\Services\Academico;

use App\Models\ConfiguracionAcademica;
use App\Models\Estudiante;
use App\Models\GrupoEstudiante;
use App\Models\PeriodoMembresia;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class PeriodoGraciaService
{
    public function __construct(
        private readonly ConfiguracionAcademicaService $configuracion
    ) {
    }


    /*
    |--------------------------------------------------------------------------
    | SINCRONIZAR PERTENENCIA GRUPAL
    |--------------------------------------------------------------------------
    */

    public function sincronizarEstudiante(
        int $estudianteId
    ): array {

        return DB::transaction(function () use (
            $estudianteId
        ) {

            $this->bloquearAgenda();

            $estudiante = Estudiante::query()
                ->lockForUpdate()
                ->findOrFail($estudianteId);

            $pertenencia = GrupoEstudiante::query()
                ->delEstudiante($estudiante->id)
                ->vigentes()
                ->lockForUpdate()
                ->first();

            if ($pertenencia === null) {

                return $this->resultado(
                    'sin_grupo',
                    $estudiante->id
                );
            }

            $ahora = CarbonImmutable::now('UTC')
                ->setMicrosecond(0);

            $periodos = PeriodoMembresia::query()
                ->delEstudiante($estudiante->id)
                ->noRevocados()
                ->lockForUpdate()
                ->get();

            $coberturaActual = $periodos->first(
                fn (PeriodoMembresia $periodo) =>
                    $periodo->cubreFecha($ahora)
            );

            if ($pertenencia->estaEnGracia()) {

                return $this->procesarPertenenciaEnGracia(
                    $pertenencia,
                    $coberturaActual,
                    $ahora
                );
            }

            if ($coberturaActual !== null) {

                return $this->resultado(
                    'sin_cambios',
                    $estudiante->id,
                    $pertenencia
                );
            }

            $ultimoPeriodo = $periodos
                ->filter(
                    fn (PeriodoMembresia $periodo) =>
                        $periodo->fin_at->lessThanOrEqualTo(
                            $ahora
                        )
                )
                ->sortByDesc('fin_at')
                ->first();

            $inicioGracia = $ultimoPeriodo?->fin_at
                ?? $ahora;

            if (
                $inicioGracia->lessThan(
                    $pertenencia->fecha_ingreso
                )
            ) {
                $inicioGracia =
                    $pertenencia->fecha_ingreso;
            }

            return $this->iniciarGracia(
                $pertenencia,
                $inicioGracia,
                $ahora
            );

        }, 3);
    }


    /*
    |--------------------------------------------------------------------------
    | SINCRONIZAR TODAS LAS PERTENENCIAS
    |--------------------------------------------------------------------------
    */

    public function sincronizarTodas(): array
    {
        $resumen = [
            'procesados' => 0,
            'sin_grupo' => 0,
            'sin_cambios' => 0,
            'gracia_iniciada' => 0,
            'gracia_vigente' => 0,
            'recuperado' => 0,
            'finalizado' => 0,
            'errores' => 0,
        ];

        GrupoEstudiante::query()
            ->vigentes()
            ->chunkById(100, function ($pertenencias) use (
                &$resumen
            ) {

                foreach ($pertenencias as $pertenencia) {

                    $resumen['procesados']++;

                    try {

                        $resultado =
                            $this->sincronizarEstudiante(
                                $pertenencia->estudiante_id
                            );

                        $resumen[$resultado['accion']]++;

                    } catch (\Throwable $exception) {

                        $resumen['errores']++;

                        report($exception);
                    }
                }
            });

        return $resumen;
    }


    /*
    |--------------------------------------------------------------------------
    | INICIAR PERÍODO DE GRACIA
    |--------------------------------------------------------------------------
    */

    private function iniciarGracia(
        GrupoEstudiante $pertenencia,
        CarbonImmutable $inicio,
        CarbonImmutable $ahora
    ): array {

        $diasGracia =
            $this->configuracion->periodoGraciaDias();

        $fin = $inicio->addDays($diasGracia);

        $pertenencia->estado =
            GrupoEstudiante::ESTADO_EN_GRACIA;

        $pertenencia->gracia_inicio_at = $inicio;

        $pertenencia->gracia_fin_at = $fin;

        if ($ahora->greaterThanOrEqualTo($fin)) {

            return $this->finalizarPorVencimiento(
                $pertenencia,
                $ahora
            );
        }

        $pertenencia->save();

        return $this->resultado(
            'gracia_iniciada',
            $pertenencia->estudiante_id,
            $pertenencia->refresh()
        );
    }


    /*
    |--------------------------------------------------------------------------
    | PROCESAR PERTENENCIA EN GRACIA
    |--------------------------------------------------------------------------
    */

    private function procesarPertenenciaEnGracia(
        GrupoEstudiante $pertenencia,
        ?PeriodoMembresia $coberturaActual,
        CarbonImmutable $ahora
    ): array {

        if ($pertenencia->gracia_fin_at === null) {

            throw new \LogicException(
                'La pertenencia en gracia no tiene '
                . 'una fecha de vencimiento.'
            );
        }

        /*
         * Si existe cobertura vigente que comenzó
         * antes del vencimiento de la gracia,
         * se conserva la pertenencia.
         */

        if (
            $coberturaActual !== null
            && $coberturaActual->inicio_at->lessThan(
                $pertenencia->gracia_fin_at
            )
        ) {

            return $this->recuperarPertenencia(
                $pertenencia
            );
        }

        /*
         * Si venció la gracia, se libera el cupo.
         * Un pago posterior no recupera automáticamente
         * la pertenencia finalizada.
         */

        if (
            $ahora->greaterThanOrEqualTo(
                $pertenencia->gracia_fin_at
            )
        ) {

            return $this->finalizarPorVencimiento(
                $pertenencia,
                $ahora
            );
        }

        return $this->resultado(
            'gracia_vigente',
            $pertenencia->estudiante_id,
            $pertenencia
        );
    }


    /*
    |--------------------------------------------------------------------------
    | RECUPERAR PERTENENCIA
    |--------------------------------------------------------------------------
    */

    private function recuperarPertenencia(
        GrupoEstudiante $pertenencia
    ): array {

        $pertenencia->estado =
            GrupoEstudiante::ESTADO_ACTIVO;

        $pertenencia->gracia_inicio_at = null;

        $pertenencia->gracia_fin_at = null;

        $pertenencia->save();

        return $this->resultado(
            'recuperado',
            $pertenencia->estudiante_id,
            $pertenencia->refresh()
        );
    }


    /*
    |--------------------------------------------------------------------------
    | FINALIZAR POR VENCIMIENTO DE GRACIA
    |--------------------------------------------------------------------------
    */

    private function finalizarPorVencimiento(
        GrupoEstudiante $pertenencia,
        CarbonImmutable $ahora
    ): array {

        $pertenencia->estado =
            GrupoEstudiante::ESTADO_FINALIZADO;

        $pertenencia->fecha_egreso = $ahora;

        $pertenencia->motivo_egreso =
            GrupoEstudiante::MOTIVO_GRACIA_VENCIDA;

        $pertenencia->desvinculado_por = null;

        $pertenencia->save();

        return $this->resultado(
            'finalizado',
            $pertenencia->estudiante_id,
            $pertenencia->refresh()
        );
    }


    /*
    |--------------------------------------------------------------------------
    | RESULTADO DE SINCRONIZACIÓN
    |--------------------------------------------------------------------------
    */

    private function resultado(
        string $accion,
        int $estudianteId,
        ?GrupoEstudiante $pertenencia = null
    ): array {

        return [
            'accion' => $accion,

            'estudiante_id' => $estudianteId,

            'pertenencia_id' => $pertenencia?->id,

            'grupo_id' => $pertenencia?->grupo_id,

            'estado' => $pertenencia?->estado,

            'gracia_inicio_at' =>
                $pertenencia?->gracia_inicio_at,

            'gracia_fin_at' =>
                $pertenencia?->gracia_fin_at,

            'fecha_egreso' =>
                $pertenencia?->fecha_egreso,

            'motivo_egreso' =>
                $pertenencia?->motivo_egreso,
        ];
    }


    /*
    |--------------------------------------------------------------------------
    | BLOQUEO GLOBAL DE AGENDA
    |--------------------------------------------------------------------------
    */

    private function bloquearAgenda(): void
    {
        ConfiguracionAcademica::query()
            ->lockForUpdate()
            ->findOrFail(
                ConfiguracionAcademica::CONFIGURACION_ID
            );
    }
}