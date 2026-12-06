@php
    $imagenPropuesta = 'images/propuesta.png';

    $tieneImagenPropuesta = file_exists(
        public_path($imagenPropuesta)
    );

    $pilares = [
        [
            'key' => 'conversation',
            'icon' => 'bi-chat-dots',
        ],
        [
            'key' => 'culture',
            'icon' => 'bi-globe-americas',
        ],
        [
            'key' => 'confidence',
            'icon' => 'bi-heart',
        ],
    ];
@endphp

<section
    id="propuesta"
    class="website-section website-proposal"
    aria-labelledby="propuesta-title"
>
    <div class="website-container">

        {{-- Contenido principal --}}
        <div class="website-proposal-grid">

            {{-- Fotografía --}}
            <div class="website-proposal-media">

                @if ($tieneImagenPropuesta)

                    <img
                        src="{{ asset($imagenPropuesta) }}"
                        alt="{{ __('website.proposal.image_alt') }}"
                        class="website-proposal-image"
                        loading="lazy"
                        decoding="async"
                    >

                @else

                    <div
                        class="website-image-placeholder website-proposal-image"
                        role="img"
                        aria-label="{{ __('website.proposal.image_alt') }}"
                    >
                        <i
                            class="bi bi-image"
                            aria-hidden="true"
                        ></i>
                    </div>

                @endif

            </div>

            {{-- Texto de la propuesta --}}
            <div class="website-proposal-content">

                <span class="website-eyebrow">
                    {{ __('website.proposal.eyebrow') }}
                </span>

                <h2
                    id="propuesta-title"
                    class="website-section-title"
                >
                    {{ __('website.proposal.title') }}
                </h2>

                <div class="website-divider"></div>

                <p class="website-proposal-intro">
                    {{ __('website.proposal.intro') }}
                </p>

                <p class="website-proposal-text">
                    {{ __('website.proposal.paragraph_1') }}
                </p>

                <p class="website-proposal-text">
                    {{ __('website.proposal.paragraph_2') }}
                </p>

                <a
                    href="#membresia"
                    class="website-btn website-cta website-section-cta"
                >
                    {{ __('website.proposal.action') }}

                    <i
                        class="bi bi-arrow-right"
                        aria-hidden="true"
                    ></i>
                </a>

            </div>

        </div>

        {{-- Pilares de la propuesta --}}
        <div class="website-proposal-pillars">

            @foreach ($pilares as $pilar)

                <article class="website-pillar">

                    <div class="website-pillar-icon">

                        <i
                            class="bi {{ $pilar['icon'] }}"
                            aria-hidden="true"
                        ></i>

                    </div>

                    <h3 class="website-pillar-title">
                        {{ __('website.proposal.pillars.' . $pilar['key'] . '.title') }}
                    </h3>

                    <p class="website-pillar-description">
                        {{ __('website.proposal.pillars.' . $pilar['key'] . '.description') }}
                    </p>

                </article>

            @endforeach

        </div>

    </div>
</section>
