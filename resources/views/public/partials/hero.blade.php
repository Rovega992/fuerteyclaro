@php

    $heroImage = 'images/home/hero.jpg';

    $heroImageExists = file_exists(public_path($heroImage));

@endphp

<section id="inicio"
         class="website-hero"
         aria-labelledby="websiteHeroTitle">

    <div class="website-container">

        <div class="website-hero-grid">

            {{-- ==========================================================
                 CONTENIDO PRINCIPAL
                 ========================================================== --}}

            <div class="website-hero-content">

                {{-- Identificación de la propuesta --}}

                <span class="website-eyebrow">

                    {{ __('website.hero.eyebrow') }}

                </span>


                {{-- Título principal --}}

                <h1 id="websiteHeroTitle"
                    class="website-hero-title">

                    <span>
                        {{ __('website.hero.title_line_1') }}
                    </span>

                    <span>
                        {{ __('website.hero.title_line_2') }}
                    </span>

                    <span>
                        <em>
                            {{ __('website.hero.title_line_3') }}
                        </em>
                    </span>

                </h1>


                {{-- Descripción --}}

                <p class="website-hero-description">

                    {{ __('website.hero.description') }}

                </p>


                {{-- ======================================================
                     LLAMADOS A LA ACCIÓN
                     ====================================================== --}}

                <div class="website-hero-actions">

                    @guest

                        <a href="{{ route('register') }}"
                           class="website-btn website-btn-primary">

                            {{ __('website.hero.primary_action') }}

                            <i class="bi bi-arrow-up-right"
                               aria-hidden="true"></i>

                        </a>

                    @endguest

                    @auth

                        <a href="{{ route('dashboard') }}"
                           class="website-btn website-btn-primary">

                            {{ __('website.nav.dashboard') }}

                            <i class="bi bi-arrow-up-right"
                               aria-hidden="true"></i>

                        </a>

                    @endauth


                    <a href="#propuesta"
                       class="website-btn website-btn-outline">

                        {{ __('website.hero.secondary_action') }}

                    </a>

                </div>


                {{-- Indicador de desplazamiento --}}

                <a href="#propuesta"
                   class="website-hero-scroll">

                    <i class="bi bi-arrow-down"
                       aria-hidden="true"></i>

                    {{ __('website.hero.scroll') }}

                </a>

            </div>


            {{-- ==========================================================
                 IMAGEN PRINCIPAL
                 ========================================================== --}}

            <div class="website-hero-visual">

                @if ($heroImageExists)

                    <img src="{{ asset($heroImage) }}"
                         alt="{{ __('website.hero.image_alt') }}"
                         class="website-hero-image"
                         loading="eager"
                         fetchpriority="high"
                         decoding="async">

                @else

                    {{-- Espacio provisional hasta incorporar la fotografía --}}

                    <div class="website-hero-image website-image-placeholder"
                         aria-hidden="true">

                        <i class="bi bi-image"></i>

                        <span>
                            {{ __('website.hero.image_alt') }}
                        </span>

                    </div>

                @endif

            </div>

        </div>

    </div>

</section>