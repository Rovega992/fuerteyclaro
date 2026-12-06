@php
    $servicios = [
        [
            'key' => 'group',
            'icon' => 'bi-people',
            'featured' => true,
        ],
        [
            'key' => 'individual',
            'icon' => 'bi-person',
            'featured' => false,
        ],
        [
            'key' => 'packages',
            'icon' => 'bi-journal-bookmark',
            'featured' => false,
        ],
    ];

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

            @foreach ($servicios as $servicio)

                @php
                    $clave = 'website.membership.' . $servicio['key'];

                    $caracteristicas = __(
                        $clave . '.features'
                    );
                @endphp

                <article
                    @class([
                        'website-membership-card',
                        'website-membership-card-' . $servicio['key'],
                        'website-membership-card-featured' => $servicio['featured'],
                    ])
                >

                    {{-- Encabezado de la tarjeta --}}
                    <div class="website-membership-card-header">

                        <div class="website-membership-icon">

                            <i
                                class="bi {{ $servicio['icon'] }}"
                                aria-hidden="true"
                            ></i>

                        </div>

                        <span class="website-membership-label">
                            {{ __($clave . '.label') }}
                        </span>

                        <h3 class="website-membership-title">
                            {{ __($clave . '.title') }}
                        </h3>

                    </div>


                    {{-- Precio --}}
                    <div class="website-membership-price">

                        <span class="website-membership-currency">
                            {{ __($clave . '.currency') }}
                        </span>

                        <span class="website-membership-amount">
                            {{ __($clave . '.price') }}
                        </span>

                        <span class="website-membership-period">
                            {{ __($clave . '.period') }}
                        </span>

                    </div>


                    {{-- Descripción --}}
                    <p class="website-membership-description">
                        {{ __($clave . '.description') }}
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

                        <button type="button"
                                @class([
                                    'website-btn',
                                    'website-btn-light' => $servicio['featured'],
                                    'website-cta' => !$servicio['featured'],
                                    'website-membership-action',
                                    'opacity-50',
                                ])
                                disabled
                                aria-describedby="checkout-pending">
                            {{ __($clave . '.action') }}
                            <i class="bi bi-arrow-right" aria-hidden="true"></i>
                        </button>

                        <p class="website-membership-card-note">
                            {{ __($clave . '.note') }}
                        </p>

                    </div>

                </article>

            @endforeach

        </div>


        <p id="checkout-pending" class="text-center mt-3 mb-4">
            {{ __('website.membership.checkout_pending') }}
        </p>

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
                            {{ __($clavePaso . '.description') }}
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
                {{ __('website.membership.booking_deadline') }}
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
