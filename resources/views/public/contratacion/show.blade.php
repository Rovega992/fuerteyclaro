@extends('layouts.public')

@section('title', __('contratacion.summary.title') . ' | ' . config('app.name'))

@section('meta_description', __('contratacion.summary.description'))

@push('styles')
    <meta name="robots" content="noindex, nofollow">

    <link rel="stylesheet" href="{{ asset('css/contratacion.css') }}">
@endpush

@section('content')

    @php

        $idioma = app()->getLocale();

        $esSuscripcion = $orden->tipo_pago === 'suscripcion';

        $esPagada = $estadoVisible === 'pagada';

        $paypalDisponible = $pagosHabilitados && config('paypal.habilitado', false);

        $puedeCancelarse = $puedeCancelarse && !$orden->operaciones()->exists() && !$orden->suscripcion()->exists();

        $pagoEnCurso = in_array($estadoVisible, ['pendiente', 'procesando'], true);

        $suscripcionPendiente =
            $esSuscripcion &&
            $estadoVisible === 'procesando' &&
            $orden
                ->suscripcion()
                ->where('estado', 'pendiente_aprobacion')
                ->whereNotNull('paypal_subscription_id')
                ->exists();

        $puedeRetomarPago = $puedePagarse || $suscripcionPendiente;

        // Los parámetros de retorno solo orientan la interfaz; no acreditan pagos.
        $retornoPayPal = request()->has('token') || request()->has('subscription_id');

        $estadosIconos = [
            'pendiente' => 'bi-clock',

            'procesando' => 'bi-hourglass-split',

            'pagada' => 'bi-check-circle',

            'cancelada' => 'bi-x-circle',

            'vencida' => 'bi-calendar-x',

            'fallida' => 'bi-exclamation-circle',

            'reembolsada' => 'bi-arrow-counterclockwise',

            'reembolsada_parcialmente' => 'bi-arrow-counterclockwise',
        ];

        $iconoEstado = $estadosIconos[$estadoVisible] ?? 'bi-info-circle';

        /*
    |--------------------------------------------------------------------------
    | FORMATO DE IMPORTES
    |--------------------------------------------------------------------------
    */

        $formatearImporte = function ($importe) use ($idioma, $orden) {
            return number_format((float) $importe, 2, $idioma === 'en' ? '.' : ',', $idioma === 'en' ? ',' : '.') .
                ' ' .
                $orden->moneda;
        };

        /*
    |--------------------------------------------------------------------------
    | MENSAJES SEGÚN ESTADO
    |--------------------------------------------------------------------------
    */

        $mensajesEstado = [
            'pendiente' => [
                'titulo' => 'contratacion.payment.pending_title',
                'descripcion' => 'contratacion.payment.pending_description',
                'clase' => 'info',
            ],

            'procesando' => [
                'titulo' => 'contratacion.payment.processing_title',
                'descripcion' => 'contratacion.payment.processing_description',
                'clase' => 'info',
            ],

            'pagada' => [
                'titulo' => 'contratacion.payment.success_title',
                'descripcion' => 'contratacion.payment.success_description',
                'clase' => 'success',
            ],

            'cancelada' => [
                'titulo' => 'contratacion.status.cancelada',
                'descripcion' => 'contratacion.messages.order_cancelled',
                'clase' => 'secondary',
            ],

            'vencida' => [
                'titulo' => 'contratacion.payment.expired_title',
                'descripcion' => 'contratacion.payment.expired_description',
                'clase' => 'warning',
            ],

            'fallida' => [
                'titulo' => 'contratacion.payment.failed_title',
                'descripcion' => 'contratacion.payment.failed_description',
                'clase' => 'danger',
            ],

            'reembolsada' => [
                'titulo' => 'contratacion.status.reembolsada',
                'descripcion' => null,
                'clase' => 'secondary',
            ],

            'reembolsada_parcialmente' => [
                'titulo' => 'contratacion.status.reembolsada_parcialmente',
                'descripcion' => null,
                'clase' => 'warning',
            ],
        ];

        $mensajeEstado = $suscripcionPendiente
            ? $mensajesEstado['pendiente']
            : $mensajesEstado[$estadoVisible] ?? $mensajesEstado['pendiente'];

        if ($suscripcionPendiente) {
            $iconoEstado = 'bi-clock';
        }
    @endphp

    <section class="fc-checkout">
        <div class="container fc-checkout-container">
            <div class="mx-auto" style="max-width: 680px;">
                <header class="fc-checkout-header">
                    <span class="fc-eyebrow">Fuerte y Claro</span>
                    <h1>{{ __('contratacion.summary.title') }}</h1>
                </header>

                <div class="fc-checkout-card">
                    @if ($errors->any() || session()->has('error') || session()->has('warning'))
                        <div class="alert alert-warning" role="alert">
                            @if (session()->has('error') || session()->has('warning'))
                                {{ session('error') ?? session('warning') }}
                            @endif
                            @foreach ($errors->all() as $error)
                                <div>{{ $error }}</div>
                            @endforeach
                        </div>
                    @endif

                    <div class="text-center mb-4">
                        <i class="bi {{ $iconoEstado }} fs-2" aria-hidden="true"></i>
                        <h2 class="h4 mt-2">{{ __($mensajeEstado['titulo']) }}</h2>
                        @if ($mensajeEstado['descripcion'] && !$pagoEnCurso)
                            <p class="mb-0">{{ __($mensajeEstado['descripcion']) }}</p>
                        @endif
                    </div>

                    @foreach ($orden->items as $item)
                        <div class="text-center mb-3">
                            <h3 class="h5">
                                {{ $idioma === 'en' ? ($item->nombre_en ?: $item->nombre_es) : ($item->nombre_es ?: $item->nombre_en) }}
                            </h3>
                            <p class="small mb-1">
                                {{ trans_choice($item->modalidad === 'grupal' ? 'contratacion.product.group_sessions' : 'contratacion.product.individual_sessions', $item->total_encuentros) }}
                            </p>
                            <p class="small mb-0">
                                {{ __($item->tipo_pago === 'suscripcion' ? 'contratacion.product.monthly_renewal' : 'contratacion.product.one_time_description') }}
                            </p>
                        </div>
                    @endforeach

                    <div class="text-center mb-4">
                        <div class="fc-checkout-product-price justify-content-center">
                            <span>{{ $formatearImporte($orden->total) }}</span>
                            @if ($esSuscripcion)
                                <small>/ {{ __('contratacion.product.monthly') }}</small>
                            @endif
                        </div>
                    </div>

                    @if ($pagoEnCurso)
                        @if ($paypalDisponible)
                           @if ($puedeRetomarPago && !$retornoPayPal)
                                <form method="POST" action="{{ route('contratacion.paypal.iniciar', $orden) }}"
                                    data-checkout-payment>
                                    @csrf
                                    <button type="submit" class="btn btn-primary w-100 fc-checkout-submit">
                                        <i class="bi bi-paypal"></i>
                                        {{ __($esSuscripcion ? 'contratacion.actions.subscribe_with_paypal' : 'contratacion.actions.pay_with_paypal') }}
                                    </button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('contratacion.paypal.confirmar', $orden) }}"
                                data-checkout-payment class="mt-3">
                                @csrf
                                <button type="submit"
                                    class="btn {{ $retornoPayPal || !$puedeRetomarPago ? 'btn-primary' : 'btn-outline-primary' }} w-100">
                                    {{ __($esSuscripcion ? 'contratacion.actions.check_subscription_payment' : 'contratacion.actions.confirm_payment') }}
                                </button>
                            </form>
                        @else
                            @unless (session()->has('warning') || session()->has('error'))
                                <p class="text-center mb-3">{{ __('contratacion.payment.unavailable') }}</p>
                            @endunless
                        @endif
                       
                    @endif

                    {{-- ACCESO A LA CUENTA --}}

                    @if ($esPagada)

                        <div class="fc-checkout-information">

                            <div class="fc-checkout-information-icon">

                                <i class="bi bi-person-check"></i>

                            </div>

                            <div>

                                <h3>

                                    {{ __('contratacion.steps.activation') }}

                                </h3>

                                @if ($orden->procesada_at)

                                    <p>

                                        {{ __('contratacion.activation.completed') }}

                                    </p>

                                    @auth

                                        @if ((int) auth()->id() === (int) $orden->user_id && auth()->user()->isEstudianteActivo())
                                            <a href="{{ route('estudiante.dashboard') }}" class="btn btn-primary btn-sm">

                                                {{ __('contratacion.actions.dashboard') }}

                                            </a>
                                        @endif
                                    @else
                                        <a href="{{ route('login') }}" class="btn btn-primary btn-sm">

                                            {{ __('contratacion.actions.login') }}

                                        </a>

                                    @endauth
                                @else
                                    <p class="mb-0">

                                        {{ __('contratacion.activation.pending') }}

                                    </p>

                                @endif

                            </div>

                        </div>

                    @endif

                    <details class="mt-4 border-top pt-3">
                        <summary class="fw-semibold">{{ __('contratacion.summary.title') }}</summary>
                        <div class="mt-3">
                            <p class="small text-muted text-break">{{ __('contratacion.summary.order_number') }}:
                                {{ $orden->uuid }}</p>
                            @foreach ($orden->items as $item)
                                <p class="small">
                                    {{ __($item->modalidad === 'grupal' ? 'contratacion.product.group_deadline' : 'contratacion.product.individual_deadline', ['days' => $item->plazo_reserva_dias]) }}
                                </p>
                            @endforeach
                            @if ((float) $orden->descuento > 0)
                                <p class="small">{{ __('contratacion.summary.subtotal') }}:
                                    {{ $formatearImporte($orden->subtotal) }}<br>{{ __('contratacion.summary.discount') }}:
                                    {{ $formatearImporte($orden->descuento) }}</p>
                            @endif
                            {{-- DATOS DEL COMPRADOR --}}

                            <div class="fc-checkout-form-section">

                                <h3>

                                    <i class="bi bi-person"></i>

                                    {{ __('contratacion.summary.buyer') }}

                                </h3>

                                <dl class="fc-checkout-order-details">

                                    <div class="fc-checkout-order-row">

                                        <dt>

                                            {{ __('contratacion.fields.name') }}

                                        </dt>

                                        <dd>

                                            {{ $orden->nombre_comprador }}

                                        </dd>

                                    </div>

                                    <div class="fc-checkout-order-row">

                                        <dt>

                                            {{ __('contratacion.fields.email') }}

                                        </dt>

                                        <dd>

                                            {{ $orden->email_comprador }}

                                        </dd>

                                    </div>

                                    @if ($orden->telefono_comprador)
                                        <div class="fc-checkout-order-row">

                                            <dt>

                                                {{ __('contratacion.fields.phone') }}

                                            </dt>

                                            <dd>

                                                {{ $orden->telefono_comprador }}

                                            </dd>

                                        </div>
                                    @endif

                                    @if ($orden->pais_comprador)
                                        <div class="fc-checkout-order-row">

                                            <dt>

                                                {{ __('contratacion.fields.country') }}

                                            </dt>

                                            <dd>

                                                {{ $orden->pais_comprador }}

                                            </dd>

                                        </div>
                                    @endif

                                    <div class="fc-checkout-order-row">

                                        <dt>

                                            {{ __('contratacion.fields.timezone') }}

                                        </dt>

                                        <dd>

                                            {{ str_replace('_', ' ', $orden->zona_horaria) }}

                                        </dd>

                                    </div>

                                    <div class="fc-checkout-order-row">

                                        <dt>

                                            {{ __('contratacion.fields.language') }}

                                        </dt>

                                        <dd>

                                            {{ $orden->idioma === 'en' ? 'English' : 'Español' }}

                                        </dd>

                                    </div>

                                </dl>

                            </div>

                            {{-- FECHAS DE LA ORDEN --}}

                            <div class="fc-checkout-form-section border-0 pb-0 mb-0">

                                <h3>

                                    <i class="bi bi-calendar-event"></i>

                                    {{ __('contratacion.summary.created_at') }}

                                </h3>

                                <dl class="fc-checkout-order-details">

                                    <div class="fc-checkout-order-row">

                                        <dt>

                                            {{ __('contratacion.summary.created_at') }}

                                        </dt>

                                        <dd>

                                            {{ $orden->created_at->copy()->timezone($orden->zona_horaria)->format('d/m/Y H:i') }}

                                        </dd>

                                    </div>

                                    @if ($orden->vence_at)
                                        <div class="fc-checkout-order-row">

                                            <dt>

                                                {{ __('contratacion.summary.expires_at') }}

                                            </dt>

                                            <dd>

                                                {{ $orden->vence_at->copy()->timezone($orden->zona_horaria)->format('d/m/Y H:i') }}

                                            </dd>

                                        </div>
                                    @endif

                                    @if ($orden->pagada_at)
                                        <div class="fc-checkout-order-row">

                                            <dt>

                                                {{ __('contratacion.summary.paid_at') }}

                                            </dt>

                                            <dd>

                                                {{ $orden->pagada_at->copy()->timezone($orden->zona_horaria)->format('d/m/Y H:i') }}

                                            </dd>

                                        </div>
                                    @endif

                                </dl>

                            </div>

                        </div>
                    </details>

                    <div class="fc-checkout-actions mt-4">
                        <a href="{{ route('home') }}#membresia" class="btn btn-outline-primary">
                            <i class="bi bi-arrow-left"></i>
                            {{ __('contratacion.actions.back_to_catalog') }}
                        </a>
                        @if ($puedeCancelarse)
                            <button type="button" class="fc-checkout-cancel" data-bs-toggle="modal"
                                data-bs-target="#cancelarOrdenModal">
                                {{ __('contratacion.actions.cancel') }}
                            </button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

{{-- MODAL DE CANCELACIÓN --}}

@if ($puedeCancelarse)
    @push('modals')
        <div class="modal fade" id="cancelarOrdenModal" tabindex="-1" aria-labelledby="cancelarOrdenModalLabel"
            aria-hidden="true">

            <div class="modal-dialog modal-dialog-centered">

                <div class="modal-content">

                    <div class="modal-header">

                        <h5 class="modal-title" id="cancelarOrdenModalLabel">

                            {{ __('contratacion.actions.cancel') }}

                        </h5>

                        <button type="button" class="btn-close" data-bs-dismiss="modal"
                            aria-label="{{ __('admin.actions.close') }}">

                        </button>

                    </div>

                    <div class="modal-body">

                        <p>

                            {{ app()->getLocale() === 'en'
                                ? 'Are you sure you want to cancel this order? You will need to start a new purchase if you wish to continue later.'
                                : '¿Estás seguro de que querés cancelar esta orden? Si deseás continuar más adelante, deberás iniciar una nueva contratación.' }}

                        </p>

                        <p class="small text-muted mb-0">

                            {{ __('contratacion.summary.order_number') }}:

                            {{ $orden->uuid }}

                        </p>

                    </div>

                    <div class="modal-footer">

                        <button type="button" class="btn btn-outline-primary" data-bs-dismiss="modal">

                            {{ __('contratacion.actions.back') }}

                        </button>

                        <form method="POST" action="{{ route('contratacion.cancelar', $orden) }}" id="cancelarOrdenForm">

                            @csrf

                            @method('PATCH')

                            <button type="submit" class="btn btn-danger" id="cancelarOrdenSubmit">

                                <i class="bi bi-x-circle me-1"></i>

                                {{ __('contratacion.actions.cancel') }}

                            </button>

                        </form>

                    </div>

                </div>

            </div>

        </div>
    @endpush
@endif

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            const paymentForms = document.querySelectorAll('[data-checkout-payment]');
            let paymentSubmitting = false;
            const paymentButtons = Array.from(paymentForms, form => form.querySelector('button[type="submit"]'))
                .filter(Boolean);
            const originalLabels = paymentButtons.map(button => button.innerHTML);
            paymentForms.forEach(form => form.addEventListener('submit', function(event) {
                if (paymentSubmitting) {
                    event.preventDefault();
                    return;
                }
                paymentSubmitting = true;
                paymentButtons.forEach(button => {
                    button.disabled = true;
                });
                const button = form.querySelector('button[type="submit"]');
                if (button) {
                    button.textContent = @json(__('contratacion.actions.processing'));
                    button.setAttribute('aria-busy', 'true');
                }
            }));
            window.addEventListener('pageshow', function() {
                paymentSubmitting = false;
                paymentButtons.forEach((button, index) => {
                    button.disabled = false;
                    button.innerHTML = originalLabels[index];
                    button.removeAttribute('aria-busy');
                });
            });

            const form = document.getElementById(
                'cancelarOrdenForm'
            );

            const button = document.getElementById(
                'cancelarOrdenSubmit'
            );

            if (form && button) {

                const textoOriginal = button.innerHTML;

                form.addEventListener('submit', function(event) {

                    if (button.disabled) {

                        event.preventDefault();

                        return;

                    }

                    button.disabled = true;

                    button.textContent = @json(__('contratacion.actions.processing'));

                    button.setAttribute('aria-busy', 'true');

                });

                window.addEventListener('pageshow', function() {

                    button.disabled = false;

                    button.innerHTML = textoOriginal;

                    button.removeAttribute('aria-busy');

                });

            }

        });
    </script>
@endpush
