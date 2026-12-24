<?php

namespace App\Services\PayPal;

use App\Models\Orden;

use App\Models\Producto;

use App\Models\Suscripcion;

use App\Models\PagoOperacion;

use Illuminate\Support\Facades\DB;

use Illuminate\Support\Str;

use RuntimeException;

class PayPalSuscripcionService

{

    private const BASE = '/v1/billing/subscriptions';

    public function __construct(

        private readonly PayPalAuthService $auth,

        private readonly PayPalHttpService $http,

        private readonly PayPalOperacionService $operaciones

    ) {}

    private function validarConfiguracion(): void

    {

        if (

            !$this->http->isHabilitado() || !$this->auth->tieneCredenciales()

            || !$this->http->tieneComercioConfigurado()

            || config('paypal.business.currency') !== 'USD'

        ) {

            throw new RuntimeException('PayPal no está habilitado o configurado correctamente.');

        }

    }

    public function prepararSuscripcion(Orden $orden): Suscripcion

    {

        $this->validarConfiguracion();

        return DB::transaction(function () use ($orden) {

            $orden = Orden::query()->lockForUpdate()->findOrFail($orden->id);

            $existente = Suscripcion::query()->where('orden_id', $orden->id)->first();

            if ($existente) {

                $this->validarSuscripcion($existente);

                return $existente;

            }

            if (!$orden->puedeCrearSuscripcion()) {

                throw new RuntimeException('La orden no admite una nueva suscripción.');

            }

            $item = $orden->items()->sole();

            $producto = Producto::query()->lockForUpdate()->findOrFail($item->producto_id);

            $plan = $producto->getProductoPayPalVigente();

            if (

                !$item->tieneCondicionesSuscripcionValidas() || !$plan || !$plan->puedeContratarse()

                || (string) $item->total !== (string) $plan->precio

                || (string) $orden->total !== (string) $plan->precio

                || $item->moneda !== $plan->moneda || $orden->moneda !== $plan->moneda

                || $item->intervalo_facturacion !== $plan->intervalo_facturacion

            ) {

                throw new RuntimeException('El plan vigente no coincide con la contratación.');

            }

            $s = new Suscripcion();

            $campos = [

                'orden_id' => $orden->id,

                'orden_item_id' => $item->id,

                'user_id' => $orden->user_id,

                'producto_id' => $producto->id,

                'producto_paypal_id' => $plan->id,

                'proveedor' => 'paypal',

                'entorno' => $plan->entorno,

                'merchant_id' => $plan->merchant_id,

                'aplicacion_id' => $plan->aplicacion_id,

                'paypal_product_id' => $plan->paypal_product_id,

                'paypal_plan_id' => $plan->paypal_plan_id,

                'nombre_es' => $item->nombre_es,

                'nombre_en' => $item->nombre_en,

                'precio' => $plan->precio,

                'moneda' => $plan->moneda,

                'cantidad_encuentros' => $item->cantidad_encuentros,

                'plazo_reserva_dias' => $item->plazo_reserva_dias,

                'intervalo_facturacion' => $plan->intervalo_facturacion,

                'intervalo_cantidad' => $plan->intervalo_cantidad,

                'renovacion_automatica' => true,

                'estado' => 'pendiente',

            ];

            foreach ($campos as $campo => $valor) {

                $s->{$campo} = $valor;

            }

            $s->save();

            $this->validarSuscripcion($s);

            return $s;

        }, 3);

    }

    private function validarSuscripcion(Suscripcion $s): void

    {

        if (

            !$s->exists || !$s->perteneceALaAplicacionActual()

            || !$s->tieneCondicionesComercialesValidas()

            || !$s->coincideConCondicionesContratadas()

        ) {

            throw new RuntimeException('La suscripción no coincide con las condiciones contratadas o la aplicación.');

        }

    }

    public function crearSuscripcion(Suscripcion $suscripcion): array

    {

        $this->validarConfiguracion();

        $s = $suscripcion->fresh();

        $this->validarSuscripcion($s);

        if ($s->tieneSuscripcionPayPal()) {

            return $this->sincronizarSuscripcion($s);

        }

        [$s, $op, $datos] = DB::transaction(function () use ($s) {

            $orden = Orden::query()->lockForUpdate()->findOrFail($s->orden_id);

            $s = Suscripcion::query()->lockForUpdate()->findOrFail($s->id);

            $this->validarSuscripcion($s);

            if (!$s->puedeCrearseEnPayPal()) {

                throw new RuntimeException('La creación ya fue iniciada o no está disponible. Requiere revisión.');

            }

            $datos = [

                'plan_id' => $s->paypal_plan_id,

                'custom_id' => $s->uuid,

                'quantity' => '1',

                'application_context' => [

                    'brand_name' => config('paypal.business.name', 'Fuerte y Claro'),

                    'shipping_preference' => 'NO_SHIPPING',

                    'user_action' => 'SUBSCRIBE_NOW',

                    'return_url' => route(

                        'contratacion.paypal.resultado',

                        $orden->uuid

                    ),

                    'cancel_url' => route(

                        'contratacion.paypal.resultado',

                        [

                            'orden' => $orden->uuid,

                            'retorno' => 'cancelado',

                        ]

                    ),

                ],

            ];

            $op = $this->operaciones->registrar(

                'crear_suscripcion',

                'POST',

                self::BASE,

                'crear_suscripcion:' . $s->uuid,

                $datos,

                $orden,

                null,

                $s->producto,

                $s

            );

            $s->estado = 'creando';

            $s->save();

            $orden->estado = Orden::ESTADO_PROCESANDO;

            $orden->save();

            return [$s, $op, $datos];

        }, 3);

        $op = $this->operaciones->ejecutar($op, $datos, true);

        if (!$op->isExitosa()) {

            throw new RuntimeException('Creación no confirmada. No se debe repetir sin conciliación.');

        }

        return $this->recuperarSuscripcion($s);

    }

    public function recuperarSuscripcion(Suscripcion $s): array

    {

        $this->validarConfiguracion();

        $s = $s->fresh();

        $this->validarSuscripcion($s);

        if ($s->tieneSuscripcionPayPal()) {

            return $this->sincronizarSuscripcion($s);

        }

        $op = PagoOperacion::query()->where('suscripcion_id', $s->id)

            ->where('proveedor', 'paypal')->where('entorno', $s->entorno)

            ->where('merchant_id', $s->merchant_id)->where('operacion', 'crear_suscripcion')

            ->where('estado', PagoOperacion::ESTADO_EXITOSA)->sole();

        $id = $op->recurso_externo_id;

        $remota = $this->consultarPorId($s, $id);

        return $this->guardarEstado($s, $remota);

    }

    private function consultarPorId(Suscripcion $s, ?string $id): array

    {

        if (!is_string($id) || !preg_match('/^I-[A-Za-z0-9]{1,98}$/D', $id)) {

            throw new RuntimeException('Identificador externo inválido.');

        }

        $respuesta = $this->http->get(self::BASE . '/' . $id);

        $datos = $respuesta->json();

        if (

            !$respuesta->successful() || !is_array($datos)

            || ($datos['id'] ?? null) !== $id

            || ($datos['plan_id'] ?? null) !== $s->paypal_plan_id

            || ($datos['custom_id'] ?? null) !== $s->uuid

            || (string) ($datos['quantity'] ?? '1') !== '1'

            || ($datos['plan_overridden'] ?? false) !== false

        ) {

            throw new RuntimeException('No se pudo verificar la identidad y el plan de la suscripción.');

        }

        return $datos;

    }

    public function consultarSuscripcion(Suscripcion $s): array

    {

        $this->validarConfiguracion();

        $s = $s->fresh();

        $this->validarSuscripcion($s);

        return $this->consultarPorId($s, $s->paypal_subscription_id);

    }

    public function sincronizarSuscripcion(Suscripcion $s): array

    {

        return $this->guardarEstado($s, $this->consultarSuscripcion($s));

    }

    private function guardarEstado(Suscripcion $s, array $datos): array

    {

        $estado = match ($datos['status'] ?? null) {

            'APPROVAL_PENDING' => 'pendiente_aprobacion',

            'APPROVED' => 'aprobada',

            'ACTIVE' => 'activa',

            'SUSPENDED' => 'suspendida',

            'CANCELLED' => 'cancelada',

            'EXPIRED' => 'vencida',

            default => throw new RuntimeException('Estado de PayPal desconocido.'),

        };

        $fecha = isset($datos['status_update_time'])

            ? \Illuminate\Support\Carbon::parse($datos['status_update_time'])->utc() : null;

        $s = DB::transaction(function () use ($s, $datos, $estado, $fecha) {

            $s = Suscripcion::query()->lockForUpdate()->findOrFail($s->id);

            $this->validarSuscripcion($s);

            if ($s->paypal_subscription_id && $s->paypal_subscription_id !== $datos['id']) {

                throw new RuntimeException('El identificador externo no coincide.');

            }

            if ($s->isFinalizada() && $s->estado !== $estado) {

                throw new RuntimeException('Una suscripción finalizada no puede retroceder de estado.');

            }

            if ($s->estado_proveedor_actualizado_at && (!$fecha || $fecha->lt($s->estado_proveedor_actualizado_at))) {

                throw new RuntimeException('Respuesta externa anterior al estado registrado.');

            }

            $s->paypal_subscription_id = $datos['id'];

            $s->estado = $estado;

            $s->estado_proveedor = $datos['status'];

            $s->estado_proveedor_actualizado_at = $fecha;

            $s->sincronizado_at = now();

            $s->creada_paypal_at = $s->creada_paypal_at ?? (isset($datos['create_time']) ? \Illuminate\Support\Carbon::parse($datos['create_time'])->utc() : null);

            $campo = match ($estado) {

                'aprobada' => 'aprobada_at',

                'activa' => 'activada_at',

                'suspendida' => 'suspendida_at',

                'cancelada' => 'cancelada_at',

                'vencida' => 'vencida_at',

                default => null,

            };

            if ($campo && !$s->{$campo}) {

                $s->{$campo} = $fecha ?? now();

            }

            $this->sincronizarFacturacion($s, $datos);

            $s->save();

            return $s;

        }, 3);

        return [

            'suscripcion_uuid' => $s->uuid,

            'paypal_subscription_id' => $s->paypal_subscription_id,

            'estado' => $s->estado,

            'estado_paypal' => $s->estado_proveedor,

            'url_aprobacion' => $s->isPendienteAprobacion() ? $this->extraerUrlAprobacion($datos) : null,

            'primer_pago_registrado' => $s->tienePrimerPagoRegistrado()

        ];

    }

    private function sincronizarFacturacion(Suscripcion $s, array $datos): void

    {

        if (isset($datos['start_time'])) {

            $s->inicio_at = \Illuminate\Support\Carbon::parse($datos['start_time'])->utc();

        }

        $payer = data_get($datos, 'subscriber.payer_id');

        if (is_string($payer) && preg_match('/^[A-Za-z0-9_-]{1,100}$/D', $payer)) {

            if ($s->paypal_payer_id && $s->paypal_payer_id !== $payer) {

                throw new RuntimeException('Identificador del comprador incompatible.');

            }

            $s->paypal_payer_id = $payer;

        }

        if (is_string($datos['status_change_note'] ?? null)) {

            $s->motivo_estado_proveedor = $datos['status_change_note'];

        }

        $billing = $datos['billing_info'] ?? [];

        if ($s->isFinalizada()) {

            $s->proximo_cobro_at = null;

        } elseif (isset($billing['next_billing_time'])) {

            $s->proximo_cobro_at = \Illuminate\Support\Carbon::parse($billing['next_billing_time'])->utc();

        }

        $fallidos = $billing['failed_payments_count'] ?? null;

        if (is_int($fallidos) && $fallidos >= 0 && $fallidos <= 4294967295) {

            $s->pagos_fallidos = $fallidos;

        }

        $ciclos = $billing['cycle_executions'] ?? [];

        if (is_array($ciclos)) {

            $total = 0;

            $encontrado = false;

            foreach ($ciclos as $ciclo) {

                if (($ciclo['tenure_type'] ?? null) !== 'REGULAR') {

                    continue;

                }

                $cantidad = $ciclo['cycles_completed'] ?? null;

                if (!is_int($cantidad) || $cantidad < 0 || $cantidad > 4294967295 - $total) {

                    throw new RuntimeException('Cantidad de ciclos inválida.');

                }

                $total += $cantidad;

                $encontrado = true;

            }

            if ($encontrado) {

                $s->ciclos_completados = max($s->ciclos_completados, $total);

            }

        }

        $saldo = $billing['outstanding_balance'] ?? null;

        if (is_array($saldo)) {

            $valor = $saldo['value'] ?? null;

            if (($saldo['currency_code'] ?? null) !== $s->moneda || !is_string($valor)

                || !preg_match('/^[0-9]{1,10}(?:\\.[0-9]{1,2})?$/D', $valor)

            ) {

                throw new RuntimeException('Saldo pendiente incompatible.');

            }

            $s->saldo_pendiente = $valor;

        }

    }

    public function getUrlAprobacion(Suscripcion $s): ?string

    {

        return $this->sincronizarSuscripcion($s)['url_aprobacion'];

    }

    private function extraerUrlAprobacion(array $datos): ?string

    {

        $host = $this->auth->getMode() === 'sandbox' ? 'www.sandbox.paypal.com' : 'www.paypal.com';

        foreach ($datos['links'] ?? [] as $link) {

            if (($link['rel'] ?? null) !== 'approve' || !is_string($link['href'] ?? null)) {

                continue;

            }

            $url = $link['href'];

            $p = parse_url($url);

            if (

                $p && ($p['scheme'] ?? null) === 'https' && ($p['host'] ?? null) === $host

                && !isset($p['user']) && !isset($p['pass']) && !isset($p['port'])

            ) {

                return $url;

            }

        }

        return null;

    }

    public function solicitarCancelacion(Suscripcion $s, ?int $usuarioId = null): array

    {

        $this->validarConfiguracion();

        $this->sincronizarSuscripcion($s);

        [$s, $op, $datos] = DB::transaction(function () use ($s, $usuarioId) {

            $s = Suscripcion::query()->lockForUpdate()->findOrFail($s->id);

            $this->validarSuscripcion($s);

            if (!$s->puedeSolicitarCancelacion()) {

                throw new RuntimeException('La cancelación no está disponible o ya fue solicitada.');

            }

            $datos = ['reason' => 'Cancellation requested by customer or administration'];

            $s->cancelacion_solicitada_at = now();

            $s->cancelacion_solicitada_por = $usuarioId;

            $s->motivo_cancelacion = $datos['reason'];

            $s->save();

            $op = $this->operaciones->registrar(

                'cancelar_suscripcion',

                'POST',

                self::BASE . '/' . $s->paypal_subscription_id . '/cancel',

                'cancelar_suscripcion:' . $s->uuid,

                $datos,

                $s->orden,

                null,

                $s->producto,

                $s

            );

            return [$s, $op, $datos];

        }, 3);

        $op = $this->operaciones->ejecutar($op, $datos, false);

        if (!$op->isExitosa()) {

            throw new RuntimeException('Cancelación no confirmada. Requiere conciliación.');

        }

        return $this->sincronizarSuscripcion($s);

    }

    public function getConfiguracion(): array

    {

        return [

            'habilitado' => $this->http->isHabilitado(),

            'entorno' => $this->auth->getMode(),

            'endpoint' => self::BASE,

            'credenciales_configuradas' => $this->auth->tieneCredenciales(),

            'comercio_configurado' => $this->http->tieneComercioConfigurado(),

            'activacion_por_estado_paypal' => false,

            'reintentos_automaticos' => false

        ];

    }

}
