@php

    $secciones = [
        'inicio' => 'home',
        'propuesta' => 'proposal',
        'encuentros' => 'meetings',
        'quien-soy' => 'about',
        'membresia' => 'membership',
        'contacto' => 'contact',
    ];

    $idiomaActual = app()->getLocale();

    $usuario = auth()->user();

@endphp

<header id="websiteNavbar"
        class="website-navbar">

    <nav class="website-container"
         aria-label="{{ __('website.footer.navigation') }}">

        <div class="website-navbar-inner">

            {{-- ==========================================================
                 IDENTIDAD DE MARCA
                 ========================================================== --}}

            <a href="{{ route('home') }}#inicio"
               class="website-brand">

                @if (file_exists(public_path('images/brand/logo.png')))

                    <img src="{{ asset('images/brand/logo.png') }}"
                         alt="{{ __('website.brand.name') }}"
                         class="website-brand-logo">

                @else

                    <span class="website-brand-name">
                        fuerte y claro.
                    </span>

                    <span class="website-brand-tagline">
                        {{ __('website.brand.tagline') }}
                    </span>

                @endif

            </a>


            {{-- ==========================================================
                 BOTÓN DEL MENÚ MÓVIL
                 ========================================================== --}}

            <button type="button"
                    id="websiteNavbarToggle"
                    class="website-navbar-toggle collapsed"
                    data-bs-toggle="collapse"
                    data-bs-target="#websiteNavbarCollapse"
                    aria-controls="websiteNavbarCollapse"
                    aria-expanded="false"
                    aria-label="{{ __('website.nav.open_menu') }}"
                    data-open-label="{{ __('website.nav.open_menu') }}"
                    data-close-label="{{ __('website.nav.close_menu') }}">

                <i class="bi bi-list"
                   id="websiteNavbarToggleIcon"
                   aria-hidden="true"></i>

            </button>


            {{-- ==========================================================
                 CONTENIDO DE LA NAVEGACIÓN
                 ========================================================== --}}

            <div id="websiteNavbarCollapse"
                 class="website-navbar-collapse collapse d-xl-flex">

                {{-- Secciones de la landing page --}}

                <ul class="website-nav">

                    @foreach ($secciones as $id => $traduccion)

                        <li>

                            <a href="{{ route('home') }}#{{ $id }}"
                               class="website-nav-link {{ $id === 'inicio' ? 'active' : '' }}"
                               data-website-section="{{ $id }}"
                               @if ($id === 'inicio')
                                   aria-current="location"
                               @endif>

                                {{ __('website.nav.' . $traduccion) }}

                            </a>

                        </li>

                    @endforeach

                </ul>


                {{-- ======================================================
                     ACCIONES Y SELECTOR DE IDIOMA
                     ====================================================== --}}

                <div class="website-navbar-actions">

                    {{-- Selector de idioma --}}

                    <div class="website-language"
                         role="group"
                         aria-label="{{ __('website.nav.language') }}">

                        <a href="{{ route('language.switch', ['locale' => 'es']) }}"
                           class="website-language-link {{ $idiomaActual === 'es' ? 'active' : '' }}"
                           lang="es"
                           hreflang="es"
                           aria-label="Español"
                           @if ($idiomaActual === 'es')
                               aria-current="true"
                           @endif>

                            ES

                        </a>

                        <span class="website-language-separator"
                              aria-hidden="true">

                            /

                        </span>

                        <a href="{{ route('language.switch', ['locale' => 'en']) }}"
                           class="website-language-link {{ $idiomaActual === 'en' ? 'active' : '' }}"
                           lang="en"
                           hreflang="en"
                           aria-label="English"
                           @if ($idiomaActual === 'en')
                               aria-current="true"
                           @endif>

                            EN

                        </a>

                    </div>


                    {{-- ==============================================
                         VISITANTES SIN SESIÓN
                         ============================================== --}}

                    @guest

                        <a href="{{ route('login') }}"
                           class="website-login-link">

                            {{ __('website.nav.login') }}

                        </a>

                        <a href="{{ route('register') }}"
                           class="website-btn website-btn-primary">

                            {{ __('website.nav.register') }}

                            <i class="bi bi-arrow-up-right"
                               aria-hidden="true"></i>

                        </a>

                    @endguest


                    {{-- ==============================================
                         USUARIOS AUTENTICADOS
                         ============================================== --}}

                    @auth

                        @if ($usuario->isAdmin())

                            <a href="{{ route('admin.dashboard') }}"
                               class="website-btn website-btn-primary">

                                <i class="bi bi-grid"
                                   aria-hidden="true"></i>

                                {{ __('website.nav.administration') }}

                            </a>

                        @else

                            <a href="{{ route('dashboard') }}"
                               class="website-btn website-btn-primary">

                                <i class="bi bi-person"
                                   aria-hidden="true"></i>

                                {{ __('website.nav.dashboard') }}

                            </a>

                        @endif

                    @endauth

                </div>

            </div>

        </div>

    </nav>

</header>