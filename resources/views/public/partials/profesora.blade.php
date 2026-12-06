@php
    $imagenProfesora = 'images/retrato.jpeg';

    $tieneImagenProfesora = file_exists(
        public_path($imagenProfesora)
    );
@endphp

<section    
    id="quien-soy"
    class="website-section website-about"
    aria-labelledby="quien-soy-title"
>
    <div class="website-container">

        <div class="website-about-grid">

            {{-- FOTOGRAFÍA DE PAULA --}}

            <div class="website-about-media">

                @if ($tieneImagenProfesora)

                    <img
                        src="{{ asset($imagenProfesora) }}"
                        alt="{{ __('website.about.image_alt') }}"
                        class="website-about-image"
                        loading="lazy"
                        decoding="async"
                    >

                @else

                    <div
                        class="website-image-placeholder website-about-image"
                        role="img"
                        aria-label="{{ __('website.about.image_alt') }}"
                    >

                        <i class="bi bi-person"
                           aria-hidden="true"></i>

                    </div>

                @endif

            </div>

            {{-- PRESENTACIÓN PERSONAL --}}

            <div class="website-about-content">

                <span class="website-eyebrow">
                    {{ __('website.about.eyebrow') }}
                </span>

                <h2
                    id="quien-soy-title"
                    class="website-section-title"
                >
                    {{ __('website.about.title') }}
                </h2>

                <div class="website-divider"></div>

                {{-- INTRODUCCIÓN --}}

                <p class="website-about-intro">
                    {{ __('website.about.intro') }}
                </p>

                {{-- FORMACIÓN Y TRAYECTORIA --}}

                <p class="website-about-text">
                    {{ __('website.about.paragraph_1') }}
                </p>

                {{-- MOTIVACIÓN PERSONAL --}}

                <p class="website-about-text">
                    {{ __('website.about.paragraph_2') }}
                </p>

                {{-- CITA OPCIONAL --}}

                @if (filled(__('website.about.quote')))

                    <blockquote class="website-about-quote">

                        {{ __('website.about.quote') }}

                    </blockquote>

                @endif

                {{-- BOTÓN COMERCIAL --}}

                <div class="website-section-cta">

                    <a href="#membresia"
                       class="website-btn website-cta">

                        {{ __('website.hero.primary_action') }}

                        <i class="bi bi-arrow-right"
                           aria-hidden="true"></i>

                    </a>

                </div>

            </div>

        </div>

    </div>

</section>