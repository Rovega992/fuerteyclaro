@extends('layouts.public')

@section('title', __('contratacion.summary.title') . ' | ' . config('app.name'))

@section('meta_description', __('contratacion.summary.description'))

@push('styles')

    <meta name="robots" content="noindex, nofollow">

    <link rel="stylesheet"
          href="{{ asset('css/contratacion.css') }}">

@endpush

@section('content')

@php

    $idioma = app()->getLocale();

    $esSuscripcion = $orden->tipo_pago === 'suscripcion';

    $esPagada = $estadoVisible === 'pagada';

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

    $iconoEstado = $estadosIconos[$estadoVisible]
        ?? 'bi-info-circle';

    /*
    |--------------------------------------------------------------------------
    | FORMATO DE IMPORTES
    |--------------------------------------------------------------------------
    */

    $formatearImporte = function ($importe) use ($idioma, $orden) {

        return number_format(
            (float) $importe,
            2,
            $idioma === 'en' ? '.' : ',',
            $idioma === 'en' ? ',' : '.'
        ) . ' ' . $orden->moneda;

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

    $mensajeEstado = $mensajesEstado[$estadoVisible]
        ?? $mensajesEstado['pendiente'];

@endphp

<section class="fc-checkout">

    <div class="container fc-checkout-container">

        {{-- VOLVER AL CATÁLOGO --}}

        <a href="{{ route('home') }}#membresia"
           class="fc-checkout-back">

            <i class="bi bi-arrow-left"></i>

            {{ __('contratacion.actions.back_to_catalog') }}

        </a>

        {{-- ENCABEZADO --}}

        <header class="fc-checkout-header">

            <span class="fc-eyebrow">

                Fuerte y Claro

            </span>

            <h1>

                {{ __('contratacion.summary.title') }}

            </h1>

            <p>

                {{ __('contratacion.summary.description') }}

            </p>

        </header>

        {{-- INDICADOR DE PASOS --}}

        <nav class="fc-checkout-steps"
             aria-label="{{ __('contratacion.title') }}">

            <div class="fc-checkout-step is-completed">

                <span class="fc-checkout-step-number">

                    <i class="bi bi-check-lg"></i>

                </span>

                <span class="fc-checkout-step-label">

                    {{ __('contratacion.steps.product') }}

                </span>

            </div>

            <div class="fc-checkout-step-line"></div>

            <div class="fc-checkout-step is-completed">

                <span class="fc-checkout-step-number">

                    <i class="bi bi-check-lg"></i>

                </span>

                <span class="fc-checkout-step-label">

                    {{ __('contratacion.steps.details') }}

                </span>

            </div>

            <div class="fc-checkout-step-line"></div>

            <div class="fc-checkout-step {{ $esPagada ? 'is-completed' : (in_array($estadoVisible, ['pendiente', 'procesando'], true) ? 'is-active' : '') }}"
                 @if (in_array($estadoVisible, ['pendiente', 'procesando'], true))
                     aria-current="step"
                 @endif>

                <span class="fc-checkout-step-number">

                    @if ($esPagada)

                        <i class="bi bi-check-lg"></i>

                    @else

                        3

                    @endif

                </span>

                <span class="fc-checkout-step-label">

                    {{ __('contratacion.steps.payment') }}

                </span>

            </div>

            <div class="fc-checkout-step-line"></div>

            <div class="fc-checkout-step {{ $esPagada ? 'is-active' : '' }}"
                 @if ($esPagada)
                     aria-current="step"
                 @endif>

                <span class="fc-checkout-step-number">

                    4

                </span>

                <span class="fc-checkout-step-label">

                    {{ __('contratacion.steps.activation') }}

                </span>

            </div>

        </nav>

        {{-- ESTADO DE LA ORDEN --}}

        <div class="alert alert-{{ $mensajeEstado['clase'] }} fc-checkout-alert"
             role="status">

            <i class="bi {{ $iconoEstado }}"></i>

            <div>

                <strong class="d-block mb-1">

                    {{ __($mensajeEstado['titulo']) }}

                </strong>

                @if ($mensajeEstado['descripcion'])

                    {{ __($mensajeEstado['descripcion']) }}

                @endif

            </div>

        </div>

        {{-- ERRORES --}}

        @if ($errors->any())

            <div class="alert alert-danger"
                 role="alert">

                <ul class="mb-0 ps-3">

                    @foreach ($errors->all() as $error)

                        <li>{{ $error }}</li>

                    @endforeach

                </ul>

            </div>

        @endif

        <div class="row g-4 g-lg-5 align-items-start">

            {{-- INFORMACIÓN DE LA ORDEN --}}

            <div class="col-lg-7">

                <div class="fc-checkout-card">

                    <div class="fc-checkout-card-header">

                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">

                            <h2 class="mb-0">

                                {{ __('contratacion.summary.title') }}

                            </h2>

                            <span class="fc-checkout-status fc-checkout-status-{{ $estadoVisible }}">

                                <i class="bi {{ $iconoEstado }}"></i>

                                {{ __('contratacion.status.' . $estadoVisible) }}

                            </span>

                        </div>

                        <span class="fc-checkout-order-number mb-0">

                            {{ __('contratacion.summary.order_number') }}:

                            {{ $orden->uuid }}

                        </span>

                    </div>

                    {{-- PRODUCTOS CONTRATADOS --}}

                    <div class="fc-checkout-form-section">

                        <h3>

                            <i class="bi bi-box-seam"></i>

                            {{ __('contratacion.summary.product') }}

                        </h3>

                        @foreach ($orden->items as $item)

                            @php

                                $nombreItem = $idioma === 'en'
                                    ? ($item->nombre_en ?: $item->nombre_es)
                                    : ($item->nombre_es ?: $item->nombre_en);

                                $descripcionItem = $idioma === 'en'
                                    ? ($item->descripcion_en ?: $item->descripcion_es)
                                    : ($item->descripcion_es ?: $item->descripcion_en);

                                $itemGrupal = $item->modalidad === 'grupal';

                            @endphp

                            <div class="fc-checkout-order-item">

                                <h3>

                                    {{ $nombreItem }}

                                </h3>

                                @if ($descripcionItem)

                                    <p>

                                        {{ $descripcionItem }}

                                    </p>

                                @endif

                                <dl class="fc-checkout-order-details">

                                    <div class="fc-checkout-order-row">

                                        <dt>

                                            {{ __('contratacion.summary.quantity') }}

                                        </dt>

                                        <dd>

                                            {{ $item->cantidad }}

                                        </dd>

                                    </div>

                                    <div class="fc-checkout-order-row">

                                        <dt>

                                            {{ __('contratacion.product.sessions_included') }}

                                        </dt>

                                        <dd>

                                            {{ trans_choice(
                                                $itemGrupal
                                                    ? 'contratacion.product.group_sessions'
                                                    : 'contratacion.product.individual_sessions',
                                                $item->total_encuentros
                                            ) }}

                                        </dd>

                                    </div>

                                    <div class="fc-checkout-order-row">

                                        <dt>

                                            {{ __('contratacion.summary.payment_type') }}

                                        </dt>

                                        <dd>

                                            {{ __(
                                                $item->tipo_pago === 'suscripcion'
                                                    ? 'contratacion.product.subscription'
                                                    : 'contratacion.product.one_time'
                                            ) }}

                                        </dd>

                                    </div>

                                    @if ($item->tipo_pago === 'suscripcion')

                                        <div class="fc-checkout-order-row">

                                            <dt>

                                                {{ __('contratacion.summary.billing_interval') }}

                                            </dt>

                                            <dd>

                                                {{ __(
                                                    $item->intervalo_facturacion === 'anual'
                                                        ? 'contratacion.product.annual'
                                                        : 'contratacion.product.monthly'
                                                ) }}

                                            </dd>

                                        </div>

                                    @endif

                                    <div class="fc-checkout-order-row">

                                        <dt>

                                            {{ __('contratacion.summary.booking_deadline') }}

                                        </dt>

                                        <dd>

                                            {{ trans_choice(
                                                'contratacion.product.booking_deadline',
                                                $item->plazo_reserva_dias
                                            ) }}

                                        </dd>

                                    </div>

                                    <div class="fc-checkout-order-row">

                                        <dt>

                                            {{ __('contratacion.summary.unit_price') }}

                                        </dt>

                                        <dd>

                                            {{ $formatearImporte($item->precio_unitario) }}

                                        </dd>

                                    </div>

                                    <div class="fc-checkout-order-row">

                                        <dt>

                                            {{ __('contratacion.summary.total') }}

                                        </dt>

                                        <dd>

                                            {{ $formatearImporte($item->total) }}

                                        </dd>

                                    </div>

                                </dl>

                            </div>

                        @endforeach

                    </div>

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

                                    {{ $orden->created_at
                                        ->copy()
                                        ->timezone($orden->zona_horaria)
                                        ->format('d/m/Y H:i') }}

                                </dd>

                            </div>

                            @if ($orden->vence_at)

                                <div class="fc-checkout-order-row">

                                    <dt>

                                        {{ __('contratacion.summary.expires_at') }}

                                    </dt>

                                    <dd>

                                        {{ $orden->vence_at
                                            ->copy()
                                            ->timezone($orden->zona_horaria)
                                            ->format('d/m/Y H:i') }}

                                    </dd>

                                </div>

                            @endif

                            @if ($orden->pagada_at)

                                <div class="fc-checkout-order-row">

                                    <dt>

                                        {{ __('contratacion.summary.paid_at') }}

                                    </dt>

                                    <dd>

                                        {{ $orden->pagada_at
                                            ->copy()
                                            ->timezone($orden->zona_horaria)
                                            ->format('d/m/Y H:i') }}

                                    </dd>

                                </div>

                            @endif

                        </dl>

                    </div>

                    {{-- ACCIONES --}}

                    <div class="fc-checkout-actions">

                        <a href="{{ route('home') }}#membresia"
                           class="btn btn-outline-primary">

                            <i class="bi bi-arrow-left"></i>

                            {{ __('contratacion.actions.back_to_catalog') }}

                        </a>

                        @if ($puedeCancelarse)

                            <button type="button"
                                    class="fc-checkout-cancel"
                                    data-bs-toggle="modal"
                                    data-bs-target="#cancelarOrdenModal">

                                <i class="bi bi-x-circle"></i>

                                {{ __('contratacion.actions.cancel') }}

                            </button>

                        @endif

                    </div>

                </div>

            </div>

            {{-- RESUMEN ECONÓMICO --}}

            <div class="col-lg-5">

                <aside class="fc-checkout-summary">

                    <div class="fc-checkout-summary-card">

                        <span class="fc-checkout-summary-eyebrow">

                            {{ __('contratacion.summary.title') }}

                        </span>

                        <div class="fc-checkout-product-icon">

                            <i class="bi bi-receipt"></i>

                        </div>

                        <h2 class="fc-checkout-product-title">

                            {{ __('contratacion.summary.total') }}

                        </h2>

                        <div class="fc-checkout-product-price">

                            <span>

                                {{ $formatearImporte($orden->total) }}

                            </span>

                            @if ($esSuscripcion)

                                <small>

                                    / {{ __('contratacion.product.monthly') }}

                                </small>

                            @endif

                        </div>

                        <div class="fc-checkout-summary-divider"></div>

                        {{-- SUBTOTAL --}}

                        <div class="fc-checkout-total mb-3">

                            <span>

                                {{ __('contratacion.summary.subtotal') }}

                            </span>

                            <span class="fw-semibold">

                                {{ $formatearImporte($orden->subtotal) }}

                            </span>

                        </div>

                        {{-- DESCUENTO --}}

                        @if ((float) $orden->descuento > 0)

                            <div class="fc-checkout-total mb-3">

                                <span>

                                    {{ __('contratacion.summary.discount') }}

                                </span>

                                <span class="fw-semibold">

                                    - {{ $formatearImporte($orden->descuento) }}

                                </span>

                            </div>

                        @endif

                        <div class="fc-checkout-summary-divider"></div>

                        {{-- TOTAL --}}

                        <div class="fc-checkout-total">

                            <span>

                                {{ __(
                                    $esSuscripcion
                                        ? 'contratacion.summary.monthly_total'
                                        : 'contratacion.summary.one_time_total'
                                ) }}

                            </span>

                            <strong>

                                {{ $formatearImporte($orden->total) }}

                            </strong>

                        </div>

                        <p class="fc-checkout-currency-note">

                            {{ __('contratacion.summary.currency_information') }}

                        </p>

                        {{-- TIPO DE CONTRATACIÓN --}}

                        <div class="fc-checkout-summary-divider"></div>

                        <ul class="fc-checkout-product-features">

                            <li>

                                <i class="bi {{ $esSuscripcion ? 'bi-arrow-repeat' : 'bi-check-circle' }}"></i>

                                <span>

                                    {{ __(
                                        $esSuscripcion
                                            ? 'contratacion.product.monthly_renewal'
                                            : 'contratacion.product.one_time_description'
                                    ) }}

                                </span>

                            </li>

                        </ul>

                    </div>

                    {{-- PAGO MEDIANTE PAYPAL --}}

                    @if ($estadoVisible === 'pendiente')

                        <div class="fc-checkout-card">

                            <div class="fc-checkout-card-header">

                                <h2>

                                    {{ __('contratacion.payment.title') }}

                                </h2>

                                <p>

                                    {{ __('contratacion.payment.description') }}

                                </p>

                            </div>

                            {{-- Integración PayPal pendiente --}}

                            <button type="button"
                                    class="btn btn-primary w-100 fc-checkout-submit"
                                    disabled>

                                <i class="bi bi-paypal"></i>

                                {{ __(
                                    $esSuscripcion
                                        ? 'contratacion.actions.subscribe_with_paypal'
                                        : 'contratacion.actions.pay_with_paypal'
                                ) }}

                            </button>

                            <div class="alert alert-info mt-3 mb-0 small">

                                <i class="bi bi-info-circle me-1"></i>

                                {{ __('contratacion.payment.unavailable') }}

                            </div>

                        </div>

                    @endif

                    {{-- PLAZO PARA RESERVAR --}}

                    @foreach ($orden->items as $item)

                        <div class="fc-checkout-information">

                            <div class="fc-checkout-information-icon">

                                <i class="bi bi-calendar-check"></i>

                            </div>

                            <div>

                                <h3>

                                    {{ __('contratacion.summary.booking_deadline') }}

                                </h3>

                                <p>

                                    {{ __(
                                        $item->modalidad === 'grupal'
                                            ? 'contratacion.product.group_deadline'
                                            : 'contratacion.product.individual_deadline',
                                        [
                                            'days' => $item->plazo_reserva_dias
                                        ]
                                    ) }}

                                </p>

                                <p class="mb-0">

                                    {{ __('contratacion.product.booking_information') }}

                                </p>

                            </div>

                        </div>

                    @endforeach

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

                                        @if (
                                            (int) auth()->id() === (int) $orden->user_id
                                            && auth()->user()->isEstudianteActivo()
                                        )

                                            <a href="{{ route('estudiante.dashboard') }}"
                                               class="btn btn-primary btn-sm">

                                                {{ __('contratacion.actions.dashboard') }}

                                            </a>

                                        @endif

                                    @else

                                        <a href="{{ route('login') }}"
                                           class="btn btn-primary btn-sm">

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

                    @elseif ($estadoVisible === 'pendiente')

                        <div class="fc-checkout-information">

                            <div class="fc-checkout-information-icon">

                                <i class="bi bi-person-plus"></i>

                            </div>

                            <div>

                                <h3>

                                    {{ __('contratacion.steps.activation') }}

                                </h3>

                                <p class="mb-0">

                                    {{ __('contratacion.form.account_information') }}

                                </p>

                            </div>

                        </div>

                    @endif

                    {{-- INFORMACIÓN DE SEGURIDAD --}}

                    <div class="fc-checkout-secure">

                        <i class="bi bi-shield-check"></i>

                        <div>

                            <strong>

                                {{ __('contratacion.payment.secure') }}

                            </strong>

                            <p class="mb-0">

                                {{ __('contratacion.payment.secure_description') }}

                            </p>

                        </div>

                    </div>

                </aside>

            </div>

        </div>

    </div>

</section>

@endsection

{{-- MODAL DE CANCELACIÓN --}}

@if ($puedeCancelarse)

    @push('modals')

        <div class="modal fade"
             id="cancelarOrdenModal"
             tabindex="-1"
             aria-labelledby="cancelarOrdenModalLabel"
             aria-hidden="true">

            <div class="modal-dialog modal-dialog-centered">

                <div class="modal-content">

                    <div class="modal-header">

                        <h5 class="modal-title"
                            id="cancelarOrdenModalLabel">

                            {{ __('contratacion.actions.cancel') }}

                        </h5>

                        <button type="button"
                                class="btn-close"
                                data-bs-dismiss="modal"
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

                        <button type="button"
                                class="btn btn-outline-primary"
                                data-bs-dismiss="modal">

                            {{ __('contratacion.actions.back') }}

                        </button>

                        <form method="POST"
                              action="{{ route('contratacion.cancelar', $orden) }}"
                              id="cancelarOrdenForm">

                            @csrf

                            @method('PATCH')

                            <button type="submit"
                                    class="btn btn-danger"
                                    id="cancelarOrdenSubmit">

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

    document.addEventListener('DOMContentLoaded', function () {

        const form = document.getElementById(
            'cancelarOrdenForm'
        );

        const button = document.getElementById(
            'cancelarOrdenSubmit'
        );

        if (form && button) {

            const textoOriginal = button.innerHTML;

            form.addEventListener('submit', function (event) {

                if (button.disabled) {

                    event.preventDefault();

                    return;

                }

                button.disabled = true;

                button.textContent = @json(
                    __('contratacion.actions.processing')
                );

                button.setAttribute('aria-busy', 'true');

            });

            window.addEventListener('pageshow', function () {

                button.disabled = false;

                button.innerHTML = textoOriginal;

                button.removeAttribute('aria-busy');

            });

        }

    });

</script>

@endpush