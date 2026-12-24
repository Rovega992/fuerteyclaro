@extends('layouts.public')

@section('title', __('contratacion.steps.payment') . ' | ' . config('app.name'))

@push('styles')
    <meta name="robots" content="noindex, nofollow">
    <link rel="stylesheet" href="{{ asset('css/contratacion.css') }}">
@endpush

@section('content')

    @php
        $estado = $orden->isVencida()
            ? 'vencida'
            : $orden->estado;

        $confirmado = $estado === 'pagada'
            && $orden->tienePagoConfirmado();

        $estadoAcceso = $orden->getEstadoAccesoCuenta();

        $activado = $estadoAcceso === 'activada';

        $pendiente = in_array(
            $estado,
            ['pendiente', 'procesando'],
            true
        );

        $habilitado = config('contratacion.pagos.habilitados', false)
            && config('paypal.habilitado', false);

        $pagoNoRealizado = !$confirmado
            && $pendiente
            && ($pagoNoRealizado ?? false);

        $esperarPago = $pendiente
            && $habilitado
            && !$pagoNoRealizado;

        $confirmarAutomaticamente = $esperarPago
            && $orden->isPagoUnico()
            && ($puedeCapturarse ?? false);

        $esperarAcceso = $confirmado
            && $estadoAcceso === 'preparando'
            && config('contratacion.activacion.automatica', false);

        $estados = [
            'pendiente' => ['pending', 'info', 'bi-clock'],
            'procesando' => ['processing', 'info', 'bi-hourglass-split'],
            'vencida' => ['expired', 'warning', 'bi-calendar-x'],
            'fallida' => ['failed', 'danger', 'bi-exclamation-circle'],
        ];

        [$mensaje, $clase, $icono] = $confirmado
            ? ['success', 'success', 'bi-check-circle']
            : $estados[$estado] ?? [null, 'secondary', 'bi-info-circle'];
    @endphp

    <section class="fc-checkout">

        <div class="container fc-checkout-container">

            <header class="fc-checkout-header">

                <span class="fc-eyebrow">Fuerte y Claro</span>

                <h1>{{ __('contratacion.steps.payment') }}</h1>

            </header>

            <div class="row justify-content-center">

                <div class="col-lg-7" style="max-width: 680px;">

                    <div class="fc-checkout-card">

                        {{-- ESTADO DEL PAGO --}}

                        <div class="text-center mb-4"
                            role="status"
                            aria-live="polite">

                            @if ($pagoNoRealizado)

                                <i class="bi bi-x-circle fs-1 text-secondary"
                                    aria-hidden="true"></i>

                                <h2 class="mt-3">
                                    {{ __('contratacion.payment.not_paid_title') }}
                                </h2>

                                <p class="text-muted mb-0">
                                    {{ __('contratacion.payment.not_paid_description') }}
                                </p>

                            @elseif ($esperarPago)

                                <div id="resultadoEsperaSpinner"
                                    class="spinner-border text-primary mb-3"
                                    aria-hidden="true">
                                </div>

                                <h2 id="resultadoEsperaTitulo">
                                    {{ __('contratacion.payment.auto_refresh_waiting') }}
                                </h2>

                                <p id="resultadoEsperaMensaje"
                                    class="text-muted mb-0">

                                    {{ __('contratacion.payment.auto_refresh') }}

                                </p>

                            @else

                                <i class="bi {{ $icono }} fs-1 text-{{ $clase }}"
                                    aria-hidden="true"></i>

                                <h2 class="mt-3">

                                    {{ $mensaje
                                        ? __('contratacion.payment.' . $mensaje . '_title')
                                        : __('contratacion.status.' . $estado) }}

                                </h2>

                                @if ($mensaje)

                                    <p class="text-muted mb-0">

                                        {{ __('contratacion.payment.' . $mensaje . '_description') }}

                                    </p>

                                @endif

                            @endif

                        </div>


                        {{-- RESUMEN DE LA CONTRATACIÓN --}}

                        <div class="text-center border-top border-bottom py-4 mb-4">

                            @foreach ($orden->items as $item)

                                <h3 class="mb-2">

                                    {{ app()->getLocale() === 'en'
                                        ? ($item->nombre_en ?: $item->nombre_es)
                                        : ($item->nombre_es ?: $item->nombre_en) }}

                                </h3>

                            @endforeach

                            <div class="fs-2 fw-semibold">

                                {{ number_format(
                                    (float) $orden->total,
                                    2,
                                    app()->getLocale() === 'en' ? '.' : ',',
                                    app()->getLocale() === 'en' ? ',' : '.'
                                ) }}

                                {{ $orden->moneda }}

                            </div>

                            <div class="small text-muted mt-2 text-break">

                                {{ __('contratacion.summary.order_number') }}:
                                {{ $orden->uuid }}

                            </div>

                        </div>


                        {{-- ESTADO DE ACCESO A LA CUENTA --}}

                        @if ($confirmado)

                            <div class="fc-checkout-information"
                                role="status"
                                aria-live="polite">

                                <div class="fc-checkout-information-icon">

                                    @switch($estadoAcceso)

                                        @case('activada')
                                            <i class="bi bi-person-check"
                                                aria-hidden="true"></i>
                                            @break

                                        @case('correo_enviado')
                                            <i class="bi bi-envelope-check"
                                                aria-hidden="true"></i>
                                            @break

                                        @case('requiere_reenvio')
                                            <i class="bi bi-envelope-exclamation"
                                                aria-hidden="true"></i>
                                            @break

                                        @case('requiere_verificacion_titularidad')
                                            <i class="bi bi-shield-exclamation"
                                                aria-hidden="true"></i>
                                            @break

                                        @case('revision_manual')
                                            <i class="bi bi-exclamation-circle"
                                                aria-hidden="true"></i>
                                            @break

                                        @default
                                            <i class="bi bi-person-check"
                                                aria-hidden="true"></i>

                                    @endswitch

                                </div>

                                <div>

                                    <h3>
                                        {{ __('contratacion.steps.activation') }}
                                    </h3>

                                    <p>

                                        {{ __(match ($estadoAcceso) {
                                            'activada' => 'contratacion.activation.completed',
                                            'correo_enviado' => 'contratacion.activation.email_sent',
                                            'requiere_reenvio' => 'contratacion.activation.resend_required',
                                            'requiere_verificacion_titularidad' => 'contratacion.activation.ownership_verification_required',
                                            'revision_manual' => 'contratacion.activation.manual_review_required',
                                            default => 'contratacion.activation.pending',
                                        }) }}

                                    </p>


                                    {{-- CUENTA ACTIVADA --}}

                                    @if ($activado)

                                        @auth

                                            @if (
                                                (int) auth()->id() === (int) $orden->user_id
                                                && auth()->user()->puedeAcceder()
                                            )

                                                <a class="btn btn-primary"
                                                    href="{{ route('estudiante.dashboard') }}">

                                                    {{ __('contratacion.actions.dashboard') }}

                                                </a>

                                            @endif

                                        @else

                                            <a class="btn btn-primary"
                                                href="{{ route('login') }}">

                                                {{ __('contratacion.actions.login') }}

                                            </a>

                                        @endauth


                                    {{-- REENVÍO DE ACTIVACIÓN --}}

                                    @elseif ($estadoAcceso === 'requiere_reenvio')

                                        @if (config('contratacion.activacion.reenvio.habilitado', false))

                                            <a class="btn btn-primary"
                                                href="{{ route('activacion.reenvio') }}">

                                                {{ __('contratacion.actions.resend_activation') }}

                                            </a>

                                        @endif


                                    {{-- VERIFICACIÓN DE TITULARIDAD O REVISIÓN MANUAL --}}

                                    @elseif (in_array($estadoAcceso, [
                                        'requiere_verificacion_titularidad',
                                        'revision_manual',
                                    ], true))

                                        <a class="btn btn-primary"
                                            href="{{ route('home') }}#contacto">

                                            {{ app()->getLocale() === 'en'
                                                ? 'Contact us'
                                                : 'Contactanos' }}

                                        </a>


                                    {{-- PREPARACIÓN DEL ACCESO --}}

                                    @elseif ($esperarAcceso)

                                        <div id="resultadoAccesoSpinner"
                                            class="spinner-border spinner-border-sm text-primary"
                                            aria-hidden="true">
                                        </div>

                                    @endif

                                </div>

                            </div>

                        @endif


                        {{-- CONFIRMACIÓN MANUAL DEL PAGO --}}

                        @if ($esperarPago)

                            <form method="POST"
                                action="{{ route('contratacion.paypal.confirmar', $orden) }}"
                                id="resultadoConfirmarForm"
                                class="mt-3">

                                @csrf

                                <button type="submit"
                                    class="btn btn-primary w-100">

                                    {{ __('contratacion.actions.confirm_payment') }}

                                </button>

                            </form>

                        @endif


                        {{-- ACCIONES DE NAVEGACIÓN --}}

                        <div class="fc-checkout-actions mt-3">

                            @if ($pendiente)

                                <a class="btn {{ $pagoNoRealizado ? 'btn-primary' : 'btn-outline-primary' }}"
                                    href="{{ route('contratacion.show', $orden) }}">

                                    {{ __($pagoNoRealizado
                                        ? 'contratacion.actions.back_to_checkout'
                                        : 'contratacion.actions.back') }}

                                </a>

                            @endif

                            <a class="fc-checkout-back"
                                href="{{ route('home') }}#membresia">

                                {{ __('contratacion.actions.back_to_catalog') }}

                            </a>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </section>

@endsection


@push('scripts')

    <script>
        document.addEventListener('DOMContentLoaded', function() {

            const form = document.getElementById(
                'resultadoConfirmarForm'
            );

            let temporizador = null;
            let detenido = false;


            /*
            |--------------------------------------------------------------------------
            | DETENER CONSULTAS
            |--------------------------------------------------------------------------
            */

            function detenerConsulta() {

                detenido = true;

                clearTimeout(temporizador);

            }


            /*
            |--------------------------------------------------------------------------
            | FINALIZAR TIEMPO DE ESPERA
            |--------------------------------------------------------------------------
            */

            function mostrarFinEspera() {

                detenerConsulta();

                const spinner = document.getElementById(
                    'resultadoEsperaSpinner'
                );

                const titulo = document.getElementById(
                    'resultadoEsperaTitulo'
                );

                const mensaje = document.getElementById(
                    'resultadoEsperaMensaje'
                );

                const spinnerAcceso = document.getElementById(
                    'resultadoAccesoSpinner'
                );

                if (spinner) {

                    spinner.classList.add('d-none');

                }

                if (titulo) {

                    titulo.textContent =
                        @json(__('contratacion.payment.pending_title'));

                }

                if (form) {

                    form.classList.remove('d-none');

                }

                if (mensaje) {

                    mensaje.textContent =
                        @json(__('contratacion.payment.auto_refresh_timeout'));

                }

                if (spinnerAcceso) {

                    spinnerAcceso.classList.add('d-none');

                }

            }


            /*
            |--------------------------------------------------------------------------
            | CONFIRMACIÓN MANUAL
            |--------------------------------------------------------------------------
            */

            if (form) {

                form.classList.add('d-none');

                const button = form.querySelector(
                    'button[type="submit"]'
                );

                const original = button.textContent;

                form.addEventListener('submit', function(event) {

                    if (button.disabled) {

                        event.preventDefault();

                        return;

                    }

                    detenerConsulta();

                    button.disabled = true;

                    button.setAttribute('aria-busy', 'true');

                    button.textContent =
                        @json(__('contratacion.actions.processing'));

                });

                window.addEventListener('pageshow', function(event) {

                    button.disabled = false;

                    button.removeAttribute('aria-busy');

                    button.textContent = original;

                    if (event.persisted) {

                        window.location.reload();

                    }

                });

            }


            /*
            |--------------------------------------------------------------------------
            | CONSULTA AUTOMÁTICA DEL ESTADO LOCAL
            |--------------------------------------------------------------------------
            |
            | Consulta el estado del pago y del acceso a la cuenta.
            | No realiza operaciones financieras ni solicitudes a PayPal.
            |
            */

            // Confirmar una sola vez por orden y pestaña, mediante POST.
            const confirmarAutomaticamente = @json($confirmarAutomaticamente);
            const claveConfirmacion = 'paypal_confirmacion_' + @json($orden->uuid);

            if (form && confirmarAutomaticamente) {
                let intentoRealizado = true;

                try {
                    intentoRealizado = sessionStorage.getItem(claveConfirmacion) === '1';

                    if (!intentoRealizado) {
                        sessionStorage.setItem(claveConfirmacion, '1');
                    }
                } catch (error) {
                    // Conservar la confirmación manual si no hay almacenamiento.
                }

                if (!intentoRealizado && typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                    return;
                }

                form.classList.remove('d-none');
            }

            @if ($esperarPago || $esperarAcceso)

                const urlEstado =
                    @json(route('contratacion.paypal.estado', $orden));

                const estadoInicial = @json($estado);

                const accesoInicial = @json($estadoAcceso);

                const pagoConfirmadoInicial = @json($confirmado);

                const intervalo = 3000;

                const tiempoMaximo = 120000;

                const inicio = Date.now();


                async function consultarEstado() {

                    if (detenido) {

                        return;

                    }

                    if (Date.now() - inicio >= tiempoMaximo) {

                        mostrarFinEspera();

                        return;

                    }

                    const controlador = new AbortController();

                    const limiteSolicitud = setTimeout(function() {

                        controlador.abort();

                    }, 10000);


                    try {

                        const respuesta = await fetch(urlEstado, {

                            method: 'GET',

                            credentials: 'same-origin',

                            cache: 'no-store',

                            headers: {

                                'Accept': 'application/json',

                                'X-Requested-With': 'XMLHttpRequest'

                            },

                            signal: controlador.signal

                        });


                        if (detenido) {

                            return;

                        }


                        /*
                        |--------------------------------------------------------------------------
                        | ERRORES DE ACCESO O LÍMITE DE SOLICITUDES
                        |--------------------------------------------------------------------------
                        */

                        if (
                            [401, 403, 404, 419, 429]
                                .includes(respuesta.status)
                        ) {

                            mostrarFinEspera();

                            return;

                        }


                        /*
                        |--------------------------------------------------------------------------
                        | ACTUALIZACIÓN DEL ESTADO
                        |--------------------------------------------------------------------------
                        */

                        if (respuesta.ok) {

                            const datos = await respuesta.json();

                            if (detenido) {

                                return;

                            }

                            if (
                                datos.pago_confirmado !== pagoConfirmadoInicial
                                || datos.estado !== estadoInicial
                                || datos.estado_acceso !== accesoInicial
                            ) {

                                detenerConsulta();

                                window.location.reload();

                                return;

                            }

                        }

                    } catch (error) {

                        // Un error temporal no interrumpe la contratación.

                    } finally {

                        clearTimeout(limiteSolicitud);

                    }


                    if (!detenido) {

                        temporizador = setTimeout(
                            consultarEstado,
                            intervalo
                        );

                    }

                }


                /*
                |--------------------------------------------------------------------------
                | INICIAR CONSULTAS
                |--------------------------------------------------------------------------
                */

                temporizador = setTimeout(
                    consultarEstado,
                    intervalo
                );

                window.addEventListener(
                    'pagehide',
                    detenerConsulta
                );

            @endif

        });
    </script>

@endpush