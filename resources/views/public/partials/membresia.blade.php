@php

    $servicios = [
        [
            'key' => 'individual',
            'icon' => 'bi-person',
        ],
        [
            'key' => 'group',
            'icon' => 'bi-people',
        ],
        [
            'key' => 'packages',
            'icon' => 'bi-calendar2-week',
        ],
    ];

@endphp

<section id="membresia"
         class="website-section website-membership"
         aria-labelledby="websiteMembershipTitle">

    <div class="website-container">

        {{-- ==============================================================
             ENCABEZADO DE LA SECCIÓN
             ============================================================== --}}

        <div class="website-section-header website-section-header-centered">

            <span class="website-eyebrow">

                {{ __('website.membership.eyebrow') }}

            </span>


            <h2 id="websiteMembershipTitle"
                class="website-section-title">

                {{ __('website.membership.title') }}

            </h2>


            <p class="website-section-description">

                {{ __('website.membership.description') }}

            </p>

        </div>


        {{-- ==============================================================
             MODALIDADES DE CONTRATACIÓN
             ============================================================== --}}

        <div class="website-membership-grid">

            @foreach ($servicios as $servicio)

                @php

                    $translationKey = 'website.membership.' . $servicio['key'];

                @endphp

                <article class="website-membership-card"
                         aria-labelledby="membership-{{ $servicio['key'] }}-title">

                    {{-- Icono --}}

                    <div class="website-membership-icon"
                         aria-hidden="true">

                        <i class="bi {{ $servicio['icon'] }}"></i>

                    </div>


                    {{-- Nombre del servicio --}}

                    <h3 id="membership-{{ $servicio['key'] }}-title"
                        class="website-membership-title">

                        {{ __($translationKey . '.title') }}

                    </h3>


                    {{-- Descripción del servicio --}}

                    <p class="website-membership-description">

                        {{ __($translationKey . '.description') }}

                    </p>

                </article>

            @endforeach

        </div>


        {{-- ==============================================================
             LLAMADO A LA ACCIÓN
             ============================================================== --}}

        <div class="website-membership-action">

            {{-- Visitantes sin sesión iniciada --}}

            @guest

                <a href="{{ route('register') }}"
                   class="website-btn website-btn-light">

                    {{ __('website.membership.action') }}

                    <i class="bi bi-arrow-up-right"
                       aria-hidden="true"></i>

                </a>


                <p class="website-membership-note">

                    {{ __('website.membership.note') }}

                </p>

            @endguest


            {{-- Usuarios autenticados --}}

            @auth

                <a href="{{ route('dashboard') }}"
                   class="website-btn website-btn-light">

                    {{ __('website.nav.dashboard') }}

                    <i class="bi bi-arrow-up-right"
                       aria-hidden="true"></i>

                </a>

            @endauth

        </div>

    </div>

</section>