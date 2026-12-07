@php
    $esIngles = app()->getLocale() === 'en';
    $pasos = [
        ['key' => 'choose', 'icon' => 'bi-list-check'],
        ['key' => 'payment', 'icon' => 'bi-credit-card'],
        ['key' => 'activate', 'icon' => 'bi-person-check'],
        ['key' => 'booking', 'icon' => 'bi-calendar-check'],
    ];
@endphp

<section
    id="membresia"
    class="website-section website-membership"
    aria-labelledby="membresia-title"
>
    <div class="website-container">

        {{-- Encabezado --}}
        <div class="website-section-header website-section-header-centered">
            <span class="website-eyebrow">
                {{ __('website.membership.eyebrow') }}
            </span>
            <h2 id="membresia-title" class="website-section-title">
                {{ __('website.membership.title') }}
            </h2>
            <p class="website-section-description">
                {{ __('website.membership.description') }}
            </p>
        </div>

        {{-- Opciones comerciales --}}
        <div class="website-membership-grid">

            @forelse ($productos as $producto)

                @php
                    $tipo = $producto->isGrupal() ? 'group'
                        : ($producto->cantidad_encuentros === 1 ? 'individual' : 'packages');
                    $clave = 'website.membership.' . $tipo;
                    $icono = match ($tipo) {
                        'group' => 'bi-people',
                        'individual' => 'bi-person',
                        default => 'bi-journal-bookmark',
                    };
                    $cantidad = $producto->cantidad_encuentros;
                    $plazo = $producto->plazo_reserva_dias;
                    $precio = rtrim(rtrim(number_format((float) $producto->precio, 2, '.', ''), '0'), '.');
                    $precio = $esIngles ? $precio : str_replace('.', ',', $precio);
                    $caracteristicas = $producto->isGrupal()
                        ? [
                            $esIngles ? "$cantidad group sessions per month." : "$cantidad encuentros grupales por mes.",
                            $esIngles ? 'Choose your group based on availability.' : 'Elección del grupo según disponibilidad.',
                            $esIngles ? 'Automatic monthly renewal.' : 'Renovación automática mensual.',
                        ]
                        : [
                             $esIngles ? ($cantidad === 1 ? '1 individual lesson.' : "$cantidad individual lessons.") : ($cantidad === 1 ? '1 clase individual.' : "$cantidad clases individuales."),
                            $esIngles ? 'Personalized guidance.' : 'Acompañamiento personalizado.',
                            $esIngles ? 'Choose from available time slots.' : 'Elección de horarios según disponibilidad.',
                            $esIngles ? 'One-time payment, no automatic renewal.' : 'Pago único, sin renovación automática.',
                        ];
                    $nota = $producto->isGrupal()
                        ? ($esIngles ? "Join a group within $plazo days of payment confirmation." : "Incorporate a un grupo dentro de los $plazo días desde la confirmación del pago.")
                        : ($esIngles ? "Book your lessons within $plazo days of payment confirmation." : "Reservá tus clases dentro de los $plazo días desde la confirmación del pago.");
                @endphp

                <article
                    @class([
                        'website-membership-card',
                        'website-membership-card-' . $tipo,
                        'website-membership-card-featured' => $producto->destacado,
                    ])
                >

                    {{-- Encabezado de la tarjeta --}}
                    <div class="website-membership-card-header">

                        <div class="website-membership-icon">

                            <i
                                class="bi {{ $icono }}"
                                aria-hidden="true"
                            ></i>

                        </div>

                        <span class="website-membership-label">
                            {{ __($clave . '.label') }}
                        </span>

                        <h3 class="website-membership-title">
                            {{ $producto->getNombre() }}
                        </h3>

                    </div>


                    {{-- Precio --}}
                    <div class="website-membership-price">

                        <span class="website-membership-currency">
                            {{ $producto->moneda }}
                        </span>

                        <span class="website-membership-amount">
                            {{ $precio }}
                        </span>

                        <span class="website-membership-period">
                            {{ __($clave . '.period') }}
                        </span>

                    </div>


                    {{-- Descripción --}}
                    <p class="website-membership-description">
                        {{ $producto->getDescripcion() }}
                    </p>


                    <div class="website-membership-divider"></div>


                    {{-- Características del servicio --}}
                    @if (is_array($caracteristicas))

                        <ul class="website-membership-features">

                            @foreach ($caracteristicas as $caracteristica)

                                <li>

                                    <i
                                        class="bi bi-check2"
                                        aria-hidden="true"
                                    ></i>

                                    <span>
                                        {{ $caracteristica }}
                                    </span>

                                </li>

                            @endforeach

                        </ul>

                    @endif


                    {{-- Contratación --}}
                    <div class="website-membership-card-footer">

                        @if ($producto->puedeContratarse() && Route::has('contratacion.create'))
                            <a href="{{ route('contratacion.create', $producto) }}"
                               @class([
                                   'website-btn',
                                   'website-btn-light' => $producto->destacado,
                                   'website-cta' => !$producto->destacado,
                                   'website-membership-action',
                               ])>
                                {{ __($clave . '.action') }}
                                <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </a>
                        @else
                            <button type="button"
                                    @class([
                                        'website-btn',
                                        'website-btn-light' => $producto->destacado,
                                        'website-cta' => !$producto->destacado,
                                        'website-membership-action',
                                        'opacity-50',
                                    ])
                                    disabled>
                                {{ $esIngles ? 'Currently unavailable' : 'No disponible por el momento' }}
                                <i class="bi bi-arrow-right" aria-hidden="true"></i>
                            </button>
                        @endif

                        <p class="website-membership-card-note">
                            {{ $nota }}
                        </p>

                    </div>

                </article>

            @empty
                <p class="text-center" style="grid-column: 1 / -1;">
                    {{ $esIngles ? 'No services are currently listed.' : 'Por el momento no hay servicios publicados.' }}
                </p>
            @endforelse

        </div>


        @if (!config('contratacion.habilitado', false)
            || !config('contratacion.legal.publicados', false)
            || !filled(config('contratacion.legal.terminos_version'))
            || !filled(config('contratacion.legal.privacidad_version'))
            || !config('contratacion.pagos.habilitados', false))
            <p id="checkout-pending" class="text-center mt-3 mb-4">
                {{ __('website.membership.checkout_pending') }}
            </p>
        @endif

        {{-- Cómo funciona --}}
        <div class="website-membership-process">

            <h3 class="website-membership-process-title">
                {{ __('website.membership.how_it_works.title') }}
            </h3>

            <div class="website-membership-process-grid">

                @foreach ($pasos as $paso)

                    @php
                        $clavePaso = 'website.membership.how_it_works.steps.'
                            . $paso['key'];
                    @endphp

                    <article class="website-membership-step">

                        <div class="website-membership-step-icon">

                            <i
                                class="bi {{ $paso['icon'] }}"
                                aria-hidden="true"
                            ></i>

                            <span class="website-membership-step-number">
                                {{ $loop->iteration }}
                            </span>

                        </div>

                        <h4 class="website-membership-step-title">
                            {{ __($clavePaso . '.title') }}
                        </h4>

                        <p class="website-membership-step-description">
                            {{ $paso['key'] === 'choose' ? ($esIngles ? 'Select your preferred service from the available options.' : 'Seleccioná el servicio que prefieras entre las opciones disponibles.') : __($clavePaso . '.description') }}
                        </p>

                    </article>

                @endforeach

            </div>

        </div>


        {{-- Plazo para realizar las reservas --}}
        <div class="website-membership-deadline">

            <div class="website-membership-deadline-icon">

                <i
                    class="bi bi-calendar2-week"
                    aria-hidden="true"
                ></i>

            </div>

            <p>
                {{ $esIngles ? 'The booking deadline is indicated on each product. Sessions may take place later, on their scheduled dates.' : 'El plazo para reservar se indica en cada producto. Los encuentros podrán realizarse posteriormente, en las fechas programadas.' }}
            </p>

        </div>


        {{-- Información complementaria --}}
        <div class="website-membership-information">

            <div class="website-membership-information-item">

                <i
                    class="bi bi-person-check"
                    aria-hidden="true"
                ></i>

                <span>
                    {{ __('website.membership.account_included') }}
                </span>

            </div>

            <div class="website-membership-information-item">

                <i
                    class="bi bi-paypal"
                    aria-hidden="true"
                ></i>

                <span>
                    {{ __('website.membership.secure_payment') }}
                </span>

            </div>

            <div class="website-membership-information-item">

                <i
                    class="bi bi-calendar-event"
                    aria-hidden="true"
                ></i>

                <span>
                    {{ __('website.membership.note') }}
                </span>

            </div>

        </div>

    </div>
</section>
