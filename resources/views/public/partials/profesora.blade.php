@php

    $aboutImage = 'images/profesora/retrato.jpg';

    $aboutImageExists = file_exists(public_path($aboutImage));

@endphp

<section id="quien-soy"
         class="website-section website-about"
         aria-labelledby="websiteAboutTitle">

    <div class="website-container">

        <div class="website-about-grid">

            {{-- ==========================================================
                 FOTOGRAFÍA DE LA PROFESORA
                 ========================================================== --}}

            <div class="website-about-visual">

                @if ($aboutImageExists)

                    <img src="{{ asset($aboutImage) }}"
                         alt="{{ __('website.about.image_alt') }}"
                         class="website-about-image"
                         loading="lazy"
                         decoding="async">

                @else

                    {{-- Espacio provisional para el retrato --}}

                    <div class="website-about-image website-image-placeholder"
                         aria-hidden="true">

                        <i class="bi bi-person-bounding-box"></i>

                        <span>
                            {{ __('website.about.image_alt') }}
                        </span>

                    </div>

                @endif

            </div>


            {{-- ==========================================================
                 PRESENTACIÓN PERSONAL
                 ========================================================== --}}

            <div class="website-about-content">

                {{-- Identificación de la sección --}}

                <span class="website-eyebrow">

                    {{ __('website.about.eyebrow') }}

                </span>


                {{-- Título principal --}}

                <h2 id="websiteAboutTitle"
                    class="website-section-title">

                    {{ __('website.about.title') }}

                </h2>


                {{-- Separador decorativo --}}

                <div class="website-divider"
                     aria-hidden="true">
                </div>


                {{-- Introducción --}}

                <p class="website-about-intro">

                    {{ __('website.about.intro') }}

                </p>


                {{-- Presentación --}}

                <p class="website-about-text">

                    {{ __('website.about.paragraph_1') }}

                </p>


                <p class="website-about-text">

                    {{ __('website.about.paragraph_2') }}

                </p>


                {{-- ======================================================
                     FRASE DESTACADA
                     ====================================================== --}}

                <p class="website-about-quote">

                    {{ __('website.about.quote') }}

                </p>

            </div>

        </div>

    </div>

</section>