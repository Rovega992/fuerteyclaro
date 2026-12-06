@php

    $footerSections = [
        'inicio' => 'home',
        'propuesta' => 'proposal',
        'encuentros' => 'meetings',
        'quien-soy' => 'about',
        'membresia' => 'membership',
        'contacto' => 'contact',
    ];

    $footerEmail = config('website.contact.email');

    $footerInstagram = config('website.contact.instagram');

    $footerWhatsapp = config('website.contact.whatsapp');

    $footerSocial = [
        [
            'key' => 'email',
            'icon' => 'bi-envelope',
            'url' => $footerEmail
                ? 'mailto:' . $footerEmail
                : null,
            'external' => false,
        ],
        [
            'key' => 'instagram',
            'icon' => 'bi-instagram',
            'url' => $footerInstagram ?: null,
            'external' => true,
        ],
        [
            'key' => 'whatsapp',
            'icon' => 'bi-whatsapp',
            'url' => $footerWhatsapp
                ? 'https://wa.me/' . preg_replace('/\D/', '', $footerWhatsapp)
                : null,
            'external' => true,
        ],
    ];

@endphp

<footer class="website-footer">

    <div class="website-container">

        <div class="website-footer-grid">

            {{-- ==========================================================
                 IDENTIDAD DE MARCA
                 ========================================================== --}}

            <div>

                <a href="{{ route('home') }}#inicio"
                   class="website-footer-brand"
                   aria-label="{{ __('website.brand.name') }}">

                    fuerte y claro.

                </a>


                <p class="website-footer-description">

                    {{ __('website.footer.description') }}

                </p>

            </div>


            {{-- ==========================================================
                 NAVEGACIÓN DEL SITIO
                 ========================================================== --}}

            <div>

                <h2 class="website-footer-heading">

                    {{ __('website.footer.navigation') }}

                </h2>


                <ul class="website-footer-links">

                    @foreach ($footerSections as $id => $translation)

                        <li>

                            <a href="{{ route('home') }}#{{ $id }}"
                               class="website-footer-link">

                                {{ __('website.nav.' . $translation) }}

                            </a>

                        </li>

                    @endforeach

                </ul>

            </div>


            {{-- ==========================================================
                 ACCESO AL SISTEMA
                 ========================================================== --}}

            <div>

                <h2 class="website-footer-heading">

                    {{ __('website.footer.account') }}

                </h2>


                <ul class="website-footer-links">

                    @guest

                        <li>

                            <a href="{{ route('login') }}"
                               class="website-footer-link">

                                {{ __('website.nav.login') }}

                            </a>

                        </li>


                        <li>

                            <a href="{{ route('home') }}#membresia"
                               class="website-footer-link">

                                {{ __('website.footer.join') }}

                            </a>

                        </li>

                    @endguest


                    @auth

                        <li>

                            <a href="{{ route('dashboard') }}"
                               class="website-footer-link">

                                @if (auth()->user()->isAdmin())

                                    {{ __('website.nav.administration') }}

                                @else

                                    {{ __('website.nav.dashboard') }}

                                @endif

                            </a>

                        </li>

                    @endauth

                </ul>

            </div>


            {{-- ==========================================================
                 CANALES DE CONTACTO
                 ========================================================== --}}

            <div>

                <h2 class="website-footer-heading">

                    {{ __('website.footer.follow_us') }}

                </h2>


                <div class="website-footer-social">

                    @foreach ($footerSocial as $social)

                        @if ($social['url'])

                            <a href="{{ $social['url'] }}"
                               aria-label="{{ __('website.contact.' . $social['key']) }}"
                               title="{{ __('website.contact.' . $social['key']) }}"
                               @if ($social['external'])
                                   target="_blank"
                                   rel="noopener noreferrer"
                               @endif>

                                <i class="bi {{ $social['icon'] }}"
                                   aria-hidden="true"></i>

                            </a>

                        @endif

                    @endforeach

                </div>


                {{-- Acceso a la sección de contacto --}}

                <ul class="website-footer-links mt-3">

                    <li>

                        <a href="{{ route('home') }}#contacto"
                           class="website-footer-link">

                            {{ __('website.nav.contact') }}

                        </a>

                    </li>

                </ul>

            </div>

        </div>


        {{-- ==============================================================
             INFORMACIÓN LEGAL Y DERECHOS
             ============================================================== --}}

        <div class="website-footer-bottom">

            {{-- Derechos reservados --}}

            <p class="website-footer-copyright">

                &copy; {{ now()->year }}

                {{ __('website.brand.name') }}.

                {{ __('website.footer.copyright') }}

            </p>


            {{-- Enlaces legales --}}

            <div class="website-footer-legal">

                @if (Route::has('terms'))

                    <a href="{{ route('terms') }}">

                        {{ __('website.footer.terms') }}

                    </a>

                @elseif (app()->environment('local'))

                    <span>

                        {{ __('website.footer.terms') }}

                    </span>

                @endif


                @if (Route::has('privacy'))

                    <a href="{{ route('privacy') }}">

                        {{ __('website.footer.privacy') }}

                    </a>

                @elseif (app()->environment('local'))

                    <span>

                        {{ __('website.footer.privacy') }}

                    </span>

                @endif

            </div>

        </div>

    </div>

</footer>