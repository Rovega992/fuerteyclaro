@php
    $heroImage = 'images/hero.png';
    $heroImageExists = file_exists(public_path($heroImage));
@endphp

<section id="inicio"
         class="website-hero"
         aria-labelledby="websiteHeroTitle">

    <div class="website-container">

        <div class="website-hero-grid">

            {{-- CONTENIDO PRINCIPAL --}}

            <div class="website-hero-content">

                <span class="website-eyebrow">
                    {{ __('website.hero.eyebrow') }}
                </span>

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

                <p class="website-hero-description">
                    {{ __('website.hero.description') }}
                </p>

                {{-- BOTÓN COMERCIAL --}}

                <div class="website-hero-actions">

                    <a href="#membresia"
                       class="website-btn website-cta">

                        {{ __('website.hero.primary_action') }}

                        <i class="bi bi-arrow-right"
                           aria-hidden="true"></i>

                    </a>

                </div>

            </div>

            {{-- IMAGEN PRINCIPAL --}}

            <div class="website-hero-visual">

                @if ($heroImageExists)

                    <img
                        src="{{ asset($heroImage) }}"
                        alt="{{ __('website.hero.image_alt') }}"
                        class="website-hero-image"
                        loading="eager"
                        fetchpriority="high"
                        decoding="async"
                    >

                @else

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