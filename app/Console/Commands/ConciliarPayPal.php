<?php

namespace App\Console\Commands;

use App\Models\PagoOperacion;
use App\Models\PagoReembolso;
use App\Models\PagoWebhook;
use App\Services\PayPal\PayPalConciliacionService;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Throwable;

class ConciliarPayPal extends Command
{
    protected $signature = 'paypal:conciliar
        {--tipo= : operacion, reembolso o webhook}
        {--uuid= : UUID del registro a conciliar}
        {--ejecutar : Autoriza la conciliación individual}
        {--limite=100 : Máximo de registros por categoría}
        {--desde-id=0 : Mostrar registros posteriores a este ID}';

    protected $description = 'Consulta incidencias de PayPal y concilia un registro de forma controlada';

    public function handle(PayPalConciliacionService $servicio): int
    {
        $tipo = $this->option('tipo');
        $uuid = $this->option('uuid');
        $ejecutar = $this->option('ejecutar');
        $modelos = [
            'operacion' => PagoOperacion::class,
            'reembolso' => PagoReembolso::class,
            'webhook' => PagoWebhook::class,
        ];

        if ($tipo !== null && !isset($modelos[$tipo])) {
            $this->error('Tipo inválido.');
            return self::INVALID;
        }

        if ($ejecutar && (!$tipo || !$uuid || !Str::isUuid($uuid))) {
            $this->error('Indique --tipo y --uuid válidos junto con --ejecutar.');
            return self::INVALID;
        }

        if (!$ejecutar && $uuid !== null) {
            $this->error('Para conciliar un UUID debe indicar --ejecutar y --tipo.');
            return self::INVALID;
        }

        try {
            if (!$ejecutar) {
                $limite = filter_var($this->option('limite'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 500]]);
                $desde = filter_var($this->option('desde-id'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
                if ($limite === false || $desde === false) {
                    $this->error('Límite o ID inicial inválido.');
                    return self::INVALID;
                }
                $pendientes = $servicio->pendientes($limite, $desde);
                foreach (['operacion' => 'operaciones', 'reembolso' => 'reembolsos', 'webhook' => 'webhooks'] as $clave => $grupo) {
                    if ($tipo !== null && $tipo !== $clave) continue;
                    $this->info($grupo . ': ' . count($pendientes[$grupo]));
                    $this->table(['ID', 'UUID', 'Estado', 'Operación'], array_map(
                        fn (array $fila) => [$fila['id'], $fila['uuid'], $fila['estado'], $fila['operacion'] ?? '-'],
                        $pendientes[$grupo]
                    ));
                }
                return self::SUCCESS;
            }

            if (!config('paypal.habilitado')) {
                $this->error('PayPal está deshabilitado.');
                return self::FAILURE;
            }
            $modelo = $modelos[$tipo];
            $registro = $modelo::query()->where('uuid', $uuid)->firstOrFail();
            $resultado = match ($tipo) {
                'operacion' => $servicio->conciliarOperacion($registro),
                'reembolso' => $servicio->conciliarReembolso($registro),
                'webhook' => $servicio->conciliarWebhook($registro),
            };
            $this->line('Resultado: ' . ($resultado['resultado'] ?? 'desconocido'));
            foreach (['estado', 'codigo', 'pago_uuid'] as $campo) {
                if (isset($resultado[$campo])) $this->line($campo . ': ' . $resultado[$campo]);
            }
            if (in_array($resultado['resultado'] ?? '', ['revision_manual', 'evento_no_finalizado', 'desconocido', ''], true)) {
                return self::FAILURE;
            }
            if (($resultado['resultado'] ?? '') === 'reembolso_consultado' && ($resultado['estado'] ?? '') !== 'completado') {
                return self::FAILURE;
            }
            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('No se pudo completar la consulta o conciliación. Revise la configuración y el registro financiero.');
            return self::FAILURE;
        }
    }
}
