@php

    $proposalImage = 'images/home/propuesta.jpg';

    $proposalImageExists = file_exists(public_path($proposalImage));

    $pilares = [
        [
            'key' => 'conversation',
            'icon' => 'bi-chat-square-text',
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

<section id="propuesta"
         class="website-section website-proposal"
         aria-labelledby="websiteProposalTitle">

    <div class="website-container">

        <div class="website-proposal-grid">

            {{-- ==========================================================
                 IMAGEN DE LA PROPUESTA
                 ========================================================== --}}

            <div class="website-proposal-visual">

                @if ($proposalImageExists)

                    <img src="{{ asset($proposalImage) }}"
                         alt="{{ __('website.proposal.image_alt') }}"
                         class="website-proposal-image"
                         loading="lazy"
                         decoding="async">

                @else

                    <div class="website-proposal-image website-image-placeholder"
                         aria-hidden="true">

                        <i class="bi bi-image"></i>

                        <span>
                            {{ __('website.proposal.image_alt') }}
                        </span>

                    </div>

                @endif

            </div>


            {{-- ==========================================================
                 CONTENIDO PRINCIPAL
                 ========================================================== --}}

            <div class="website-proposal-content">

                <span class="website-eyebrow">

                    {{ __('website.proposal.eyebrow') }}

                </span>


                <h2 id="websiteProposalTitle"
                    class="website-section-title">

                    {{ __('website.proposal.title') }}

                </h2>


                <div class="website-divider"
                     aria-hidden="true">
                </div>


                <p class="website-proposal-intro">

                    {{ __('website.proposal.intro') }}

                </p>


                <p class="website-proposal-text">

                    {{ __('website.proposal.paragraph_1') }}

                </p>


                <p class="website-proposal-text">

                    {{ __('website.proposal.paragraph_2') }}

                </p>


                {{-- Enlace a la siguiente sección --}}

                <a href="#encuentros"
                   class="website-text-link">

                    {{ __('website.nav.meetings') }}

                    <i class="bi bi-arrow-right"
                       aria-hidden="true"></i>

                </a>

            </div>

        </div>


        {{-- ==============================================================
             PILARES DE LA PROPUESTA
             ============================================================== --}}

        <div class="website-pillars">

            @foreach ($pilares as $pilar)

                <article class="website-pillar">

                    <div class="website-pillar-icon"
                         aria-hidden="true">

                        <i class="bi {{ $pilar['icon'] }}"></i>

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