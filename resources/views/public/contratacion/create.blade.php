@extends('layouts.public')

@section('title', __('contratacion.title') . ' | ' . config('app.name'))

@section('meta_description', __('contratacion.description'))

@push('styles')
    <meta name="robots" content="noindex, nofollow">

    <link rel="stylesheet"
          href="{{ asset('css/contratacion.css') }}">
@endpush

@section('content')

@php

    $esGrupal = $producto->isGrupal();

    $esSuscripcion = $producto->isSuscripcion();

    $iconoProducto = $esGrupal
        ? 'bi-people'
        : ($producto->cantidad_encuentros > 1
            ? 'bi-journal-bookmark'
            : 'bi-person');

    $cantidadEncuentros = trans_choice(
        $esGrupal
            ? 'contratacion.product.group_sessions'
            : 'contratacion.product.individual_sessions',
        $producto->cantidad_encuentros
    );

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
                {{ __('contratacion.title') }}
            </h1>

            <p>
                {{ __('contratacion.subtitle') }}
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

            <div class="fc-checkout-step is-active"
                 aria-current="step">

                <span class="fc-checkout-step-number">
                    2
                </span>

                <span class="fc-checkout-step-label">
                    {{ __('contratacion.steps.details') }}
                </span>

            </div>

            <div class="fc-checkout-step-line"></div>

            <div class="fc-checkout-step">

                <span class="fc-checkout-step-number">
                    3
                </span>

                <span class="fc-checkout-step-label">
                    {{ __('contratacion.steps.payment') }}
                </span>

            </div>

            <div class="fc-checkout-step-line"></div>

            <div class="fc-checkout-step">

                <span class="fc-checkout-step-number">
                    4
                </span>

                <span class="fc-checkout-step-label">
                    {{ __('contratacion.steps.activation') }}
                </span>

            </div>

        </nav>

        {{-- DISPONIBILIDAD DEL SISTEMA --}}

        @if (!$contratacionHabilitada)

            <div class="alert alert-info fc-checkout-alert"
                 role="status">

                <i class="bi bi-info-circle"></i>

                <div>
                    {{ __('contratacion.messages.checkout_pending') }}
                </div>

            </div>

        @elseif (!$documentacionLegalDisponible)

            <div class="alert alert-warning fc-checkout-alert"
                 role="status">

                <i class="bi bi-exclamation-circle"></i>

                <div>
                    {{ __('contratacion.messages.legal_unavailable') }}
                </div>

            </div>

        @endif

        @if ($contratacionHabilitada && !$pagosHabilitados)

            <div class="alert alert-info fc-checkout-alert"
                 role="status">

                <i class="bi bi-info-circle"></i>

                <div>
                    {{ __('contratacion.payment.unavailable') }}
                </div>

            </div>

        @endif

        {{-- ERRORES GENERALES --}}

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

            {{-- FORMULARIO DE CONTRATACIÓN --}}

            <div class="col-lg-7">

                <div class="fc-checkout-card">

                    <div class="fc-checkout-card-header">

                        <h2>
                            {{ __('contratacion.form.title') }}
                        </h2>

                        <p>
                            {{ __('contratacion.form.description') }}
                        </p>

                    </div>

                    {{-- USUARIO AUTENTICADO --}}

                    @if ($usuario)

                        <div class="fc-checkout-account">

                            <div class="fc-checkout-account-icon">

                                <i class="bi bi-person-check"></i>

                            </div>

                            <div>

                                <strong>
                                    {{ $usuario->name }}
                                </strong>

                                <p class="mb-1">
                                    {{ $usuario->email }}
                                </p>

                                <small>
                                    {{ __('contratacion.form.authenticated') }}
                                </small>

                            </div>

                        </div>

                    @else

                        <div class="fc-checkout-login">

                            {{ __('contratacion.form.existing_account') }}

                            <a href="{{ route('login') }}">

                                {{ __('contratacion.form.login') }}

                            </a>

                        </div>

                    @endif

                    <form method="POST"
                          action="{{ route('contratacion.store', $producto) }}"
                          id="fcCheckoutForm">

                        @csrf

                        <fieldset @disabled(!$puedeContratar)>

                            {{-- INFORMACIÓN PERSONAL --}}

                            <div class="fc-checkout-form-section">

                                <h3>
                                    <i class="bi bi-person"></i>

                                    {{ __('contratacion.form.personal_information') }}
                                </h3>

                                <div class="row g-3">

                                    {{-- NOMBRE --}}

                                    <div class="col-12">

                                        <label for="nombre_comprador"
                                               class="form-label">

                                            {{ __('contratacion.fields.name') }}

                                            <span class="fc-required">*</span>

                                        </label>

                                        <input
                                            type="text"
                                            name="nombre_comprador"
                                            id="nombre_comprador"
                                            class="form-control @error('nombre_comprador') is-invalid @enderror"
                                            value="{{ $usuario ? $comprador['nombre_comprador'] : old('nombre_comprador', $comprador['nombre_comprador']) }}"
                                            placeholder="{{ __('contratacion.placeholders.name') }}"
                                            autocomplete="name"
                                            maxlength="255"
                                            required
                                            @readonly($usuario !== null)
                                        >

                                        @error('nombre_comprador')

                                            <div class="invalid-feedback">
                                                {{ $message }}
                                            </div>

                                        @enderror

                                    </div>

                                    {{-- CORREO ELECTRÓNICO --}}

                                    <div class="col-12">

                                        <label for="email_comprador"
                                               class="form-label">

                                            {{ __('contratacion.fields.email') }}

                                            <span class="fc-required">*</span>

                                        </label>

                                        <input
                                            type="email"
                                            name="email_comprador"
                                            id="email_comprador"
                                            class="form-control @error('email_comprador') is-invalid @enderror"
                                            value="{{ $usuario ? $comprador['email_comprador'] : old('email_comprador', $comprador['email_comprador']) }}"
                                            placeholder="{{ __('contratacion.placeholders.email') }}"
                                            autocomplete="email"
                                            maxlength="255"
                                            aria-describedby="emailHelp"
                                            required
                                            @readonly($usuario !== null)
                                        >

                                        @error('email_comprador')

                                            <div class="invalid-feedback">
                                                {{ $message }}
                                            </div>

                                        @enderror

                                        @if (!$usuario && in_array(__('contratacion.validation.existing_email'), $errors->get('email_comprador'), true))
                                            <div class="d-flex flex-wrap gap-2 mt-2">
                                                <a href="{{ route('login') }}" class="btn btn-outline-primary btn-sm">
                                                    {{ __('contratacion.actions.login') }}
                                                </a>
                                                <a href="{{ url('/reenviar-activacion') }}" class="btn btn-outline-secondary btn-sm">
                                                    {{ __('contratacion.actions.resend_activation') }}
                                                </a>
                                            </div>
                                        @endif

                                        <div class="form-text"
                                             id="emailHelp">

                                            {{ __('contratacion.help.email') }}

                                        </div>

                                    </div>

                                    {{-- TELÉFONO --}}

                                    <div class="col-md-6">

                                        <label for="telefono_comprador"
                                               class="form-label">

                                            {{ __('contratacion.fields.phone') }}

                                            <span class="fc-checkout-optional">

                                                ({{ __('contratacion.form.optional') }})

                                            </span>

                                        </label>

                                        <input
                                            type="tel"
                                            name="telefono_comprador"
                                            id="telefono_comprador"
                                            class="form-control @error('telefono_comprador') is-invalid @enderror"
                                            value="{{ old('telefono_comprador', $comprador['telefono_comprador']) }}"
                                            placeholder="+54..."
                                            autocomplete="tel"
                                            maxlength="30"
                                        >

                                        @error('telefono_comprador')

                                            <div class="invalid-feedback">
                                                {{ $message }}
                                            </div>

                                        @enderror

                                    </div>

                                    {{-- PAÍS --}}

                                    <div class="col-md-6">

                                        <label for="pais_comprador"
                                               class="form-label">

                                            {{ __('contratacion.fields.country') }}

                                            <span class="fc-checkout-optional">

                                                ({{ __('contratacion.form.optional') }})

                                            </span>

                                        </label>

                                        <input
                                            type="text"
                                            name="pais_comprador"
                                            id="pais_comprador"
                                            class="form-control text-uppercase @error('pais_comprador') is-invalid @enderror"
                                            value="{{ old('pais_comprador', $comprador['pais_comprador']) }}"
                                            placeholder="AR, US, GB..."
                                            autocomplete="country"
                                            maxlength="2"
                                            pattern="[A-Za-z]{2}"
                                        >

                                        @error('pais_comprador')

                                            <div class="invalid-feedback">
                                                {{ $message }}
                                            </div>

                                        @enderror

                                    </div>

                                </div>

                            </div>

                            {{-- PREFERENCIAS --}}

                            <div class="fc-checkout-form-section">

                                <h3>

                                    <i class="bi bi-globe2"></i>

                                    {{ __('contratacion.form.preferences') }}

                                </h3>

                                <div class="row g-3">

                                    {{-- ZONA HORARIA --}}

                                    <div class="col-12">

                                        <label for="zona_horaria"
                                               class="form-label">

                                            {{ __('contratacion.fields.timezone') }}

                                            <span class="fc-required">*</span>

                                        </label>

                                        <select
                                            name="zona_horaria"
                                            id="zona_horaria"
                                            class="form-select @error('zona_horaria') is-invalid @enderror"
                                            aria-describedby="timezoneHelp"
                                            required
                                        >

                                            @foreach ($zonasHorarias as $zona)

                                                <option
                                                    value="{{ $zona }}"
                                                    @selected(old('zona_horaria', $comprador['zona_horaria']) === $zona)
                                                >

                                                    {{ str_replace('_', ' ', $zona) }}

                                                </option>

                                            @endforeach

                                        </select>

                                        @error('zona_horaria')

                                            <div class="invalid-feedback">
                                                {{ $message }}
                                            </div>

                                        @enderror

                                        <div class="form-text"
                                             id="timezoneHelp">

                                            {{ __('contratacion.help.timezone') }}

                                        </div>

                                    </div>

                                    {{-- IDIOMA --}}

                                    <div class="col-12">

                                        <label class="form-label"
                                               for="idioma_visible">

                                            {{ __('contratacion.fields.language') }}

                                        </label>

                                        <input
                                            type="text"
                                            id="idioma_visible"
                                            class="form-control"
                                            value="{{ app()->getLocale() === 'en' ? 'English' : 'Español' }}"
                                            readonly
                                        >

                                        <div class="form-text">

                                            {{ __('contratacion.help.language') }}

                                        </div>

                                    </div>

                                </div>

                            </div>

                            {{-- CONDICIONES LEGALES --}}

                            <div class="fc-checkout-form-section">

                                <h3>

                                    <i class="bi bi-file-earmark-text"></i>

                                    {{ __('contratacion.form.legal_information') }}

                                </h3>

                                <div class="fc-checkout-legal">

                                    {{-- TÉRMINOS --}}

                                    <div class="form-check mb-3">

                                        <input
                                            type="checkbox"
                                            name="terminos"
                                            id="terminos"
                                            value="1"
                                            class="form-check-input @error('terminos') is-invalid @enderror"
                                            required
                                        >

                                        <label class="form-check-label"
                                               for="terminos">

                                            {{ __('contratacion.legal.accept_terms') }}

                                        </label>

                                        @if (Route::has('terms'))

                                            <div>

                                                <a href="{{ route('terms') }}"
                                                   target="_blank"
                                                   rel="noopener noreferrer"
                                                   class="fc-checkout-legal-link">

                                                    {{ __('contratacion.legal.terms_link') }}

                                                    <i class="bi bi-box-arrow-up-right"></i>

                                                </a>

                                            </div>

                                        @endif

                                        @error('terminos')

                                            <div class="invalid-feedback">
                                                {{ $message }}
                                            </div>

                                        @enderror

                                    </div>

                                    {{-- PRIVACIDAD --}}

                                    <div class="form-check">

                                        <input
                                            type="checkbox"
                                            name="privacidad"
                                            id="privacidad"
                                            value="1"
                                            class="form-check-input @error('privacidad') is-invalid @enderror"
                                            required
                                        >

                                        <label class="form-check-label"
                                               for="privacidad">

                                            {{ __('contratacion.legal.accept_privacy') }}

                                        </label>

                                        @if (Route::has('privacy'))

                                            <div>

                                                <a href="{{ route('privacy') }}"
                                                   target="_blank"
                                                   rel="noopener noreferrer"
                                                   class="fc-checkout-legal-link">

                                                    {{ __('contratacion.legal.privacy_link') }}

                                                    <i class="bi bi-box-arrow-up-right"></i>

                                                </a>

                                            </div>

                                        @endif

                                        @error('privacidad')

                                            <div class="invalid-feedback">
                                                {{ $message }}
                                            </div>

                                        @enderror

                                    </div>

                                </div>

                                {{-- AVISO SOBRE EL TIPO DE PAGO --}}

                                <div class="fc-checkout-payment-notice">

                                    <i class="bi {{ $esSuscripcion ? 'bi-arrow-repeat' : 'bi-info-circle' }}"></i>

                                    <p class="mb-0">

                                        {{ __(
                                            $esSuscripcion
                                                ? 'contratacion.legal.subscription_notice'
                                                : 'contratacion.legal.one_time_notice'
                                        ) }}

                                    </p>

                                </div>

                            </div>

                            {{-- BOTÓN DE CONTRATACIÓN --}}

                            <button
                                type="submit"
                                class="btn btn-primary btn-lg w-100 fc-checkout-submit"
                                id="fcCheckoutSubmit"
                                @disabled(!$puedeContratar)
                            >

                                <span id="fcCheckoutSubmitText">

                                    {{ __('contratacion.actions.continue_to_payment') }}

                                </span>

                                <i class="bi bi-arrow-right"></i>

                            </button>

                            <p class="fc-checkout-required-note">

                                {{ __('contratacion.form.required_fields') }}

                            </p>

                        </fieldset>

                    </form>

                </div>

            </div>

            {{-- RESUMEN DEL PRODUCTO --}}

            <div class="col-lg-5">

                <aside class="fc-checkout-summary">

                    <div class="fc-checkout-summary-card">

                        <span class="fc-checkout-summary-eyebrow">

                            {{ __('contratacion.product.selected') }}

                        </span>

                        <div class="fc-checkout-product-icon">

                            <i class="bi {{ $iconoProducto }}"></i>

                        </div>

                        <h2 class="fc-checkout-product-title">

                            {{ $producto->getNombre() }}

                        </h2>

                        <div class="fc-checkout-product-price">

                            <span>

                                {{ $producto->getPrecioFormateado() }}

                            </span>

                            @if ($esSuscripcion)

                                <small>

                                    / {{ __('contratacion.product.monthly') }}

                                </small>

                            @endif

                        </div>

                        @if ($producto->getDescripcion())

                            <p class="fc-checkout-product-description">

                                {{ $producto->getDescripcion() }}

                            </p>

                        @endif

                        <div class="fc-checkout-summary-divider"></div>

                        {{-- CARACTERÍSTICAS --}}

                        <ul class="fc-checkout-product-features">

                            <li>

                                <i class="bi bi-check-circle"></i>

                                <span>

                                    {{ $cantidadEncuentros }}

                                </span>

                            </li>

                            <li>

                                <i class="bi bi-check-circle"></i>

                                <span>

                                    {{ __(
                                        $esGrupal
                                            ? 'contratacion.product.group_modality'
                                            : 'contratacion.product.individual_modality'
                                    ) }}

                                </span>

                            </li>

                            <li>

                                <i class="bi bi-check-circle"></i>

                                <span>

                                    {{ __(
                                        $esSuscripcion
                                            ? 'contratacion.product.automatic_renewal'
                                            : 'contratacion.product.one_time'
                                    ) }}

                                </span>

                            </li>

                            <li>

                                <i class="bi bi-check-circle"></i>

                                <span>

                                    {{ trans_choice(
                                        'contratacion.product.booking_deadline',
                                        $producto->plazo_reserva_dias
                                    ) }}

                                </span>

                            </li>

                        </ul>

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

                                {{ $producto->getPrecioFormateado() }}

                            </strong>

                        </div>

                        <p class="fc-checkout-currency-note">

                            {{ __('contratacion.summary.currency_information') }}

                        </p>

                    </div>

                    {{-- PLAZO DE RESERVA --}}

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
                                    $esGrupal
                                        ? 'contratacion.product.group_deadline'
                                        : 'contratacion.product.individual_deadline',
                                    [
                                        'days' => $producto->plazo_reserva_dias
                                    ]
                                ) }}

                            </p>

                            <p class="mb-0">

                                {{ __('contratacion.product.booking_information') }}

                            </p>

                        </div>

                    </div>

                    {{-- CREACIÓN DE CUENTA --}}

                    @guest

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

                    @endguest

                    {{-- INFORMACIÓN SOBRE PAYPAL --}}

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

@push('scripts')

<script>

    document.addEventListener('DOMContentLoaded', function () {

        /*
        |--------------------------------------------------------------------------
        | DETECTAR ZONA HORARIA DEL VISITANTE
        |--------------------------------------------------------------------------
        */

        const timezoneSelect = document.getElementById('zona_horaria');

        const detectarZonaHoraria = @json(
            $usuario === null && !session()->hasOldInput('zona_horaria')
        );

        if (timezoneSelect && detectarZonaHoraria) {

            try {

                const timezone = Intl.DateTimeFormat()
                    .resolvedOptions()
                    .timeZone;

                const existe = Array.from(timezoneSelect.options)
                    .some(option => option.value === timezone);

                if (existe) {

                    timezoneSelect.value = timezone;

                }

            } catch (error) {

                // Se conserva la zona horaria predeterminada.

            }

        }

        /*
        |--------------------------------------------------------------------------
        | EVITAR ENVÍOS REPETIDOS DESDE EL FORMULARIO
        |--------------------------------------------------------------------------
        */

        const form = document.getElementById('fcCheckoutForm');

        const submit = document.getElementById('fcCheckoutSubmit');

        const submitText = document.getElementById('fcCheckoutSubmitText');

        const textoOriginal = submitText?.textContent;

        const textoProcesando = @json(
            __('contratacion.actions.processing')
        );

        const puedeContratar = @json($puedeContratar);

        if (form && submit && submitText) {

            form.addEventListener('submit', function (event) {

                if (submit.disabled) {

                    event.preventDefault();

                    return;

                }

                submit.disabled = true;

                submitText.textContent = textoProcesando;

                submit.setAttribute('aria-busy', 'true');

            });

            /*
            |--------------------------------------------------------------------------
            | RESTAURAR BOTÓN AL VOLVER CON EL NAVEGADOR
            |--------------------------------------------------------------------------
            */

            window.addEventListener('pageshow', function () {

                submit.disabled = !puedeContratar;

                submitText.textContent = textoOriginal;

                submit.removeAttribute('aria-busy');

            });

        }

    });

</script>

@endpush