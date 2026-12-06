@php
    $imagenEncuentros = 'images/encuentros.png';

    $tieneImagenEncuentros = file_exists(
        public_path($imagenEncuentros)
    );

    $modalidades = [
        [
            'key' => 'group',
            'icon' => 'bi-people',
        ],
        [
            'key' => 'individual',
            'icon' => 'bi-person',
        ],
    ];

    $temas = __('website.meetings.topics.items');
@endphp

<section
    id="encuentros"
    class="website-section website-meetings"
    aria-labelledby="encuentros-title"
>
    <div class="website-container">

        {{-- ENCABEZADO Y FOTOGRAFÍA --}}

        <div class="website-proposal-grid mb-5">

            <div class="website-proposal-content">

                <span class="website-eyebrow">
                    {{ __('website.meetings.eyebrow') }}
                </span>

                <h2
                    id="encuentros-title"
                    class="website-section-title"
                >
                    {{ __('website.meetings.title') }}
                </h2>

                <div class="website-divider"></div>

                <p class="website-section-description">
                    {{ __('website.meetings.description') }}
                </p>

                <div class="website-section-cta">

                    <a href="#membresia"
                       class="website-btn website-cta">

                        {{ __('website.meetings.action') }}

                        <i class="bi bi-arrow-right"
                           aria-hidden="true"></i>

                    </a>

                </div>

            </div>

            {{-- FOTOGRAFÍA --}}

            <div class="website-proposal-media">

                @if ($tieneImagenEncuentros)

                    <img
                        src="{{ asset($imagenEncuentros) }}"
                        alt="{{ __('website.meetings.image_alt') }}"
                        class="website-proposal-image"
                        loading="lazy"
                        decoding="async"
                    >

                @else

                    <div
                        class="website-image-placeholder website-proposal-image"
                        role="img"
                        aria-label="{{ __('website.meetings.image_alt') }}"
                    >
                        <i class="bi bi-image"
                           aria-hidden="true"></i>
                    </div>

                @endif

            </div>

        </div>

        {{-- MODALIDADES DE ENCUENTROS --}}

        <div class="website-meetings-grid">

            @foreach ($modalidades as $modalidad)

                @php
                    $clave = 'website.meetings.' . $modalidad['key'];

                    $caracteristicas = __(
                        $clave . '.features'
                    );
                @endphp

                <article
                    class="website-meeting-card website-meeting-card-{{ $modalidad['key'] }}"
                >

                    <div class="website-meeting-icon">

                        <i class="bi {{ $modalidad['icon'] }}"
                           aria-hidden="true"></i>

                    </div>

                    <span class="website-meeting-label">
                        {{ __($clave . '.label') }}
                    </span>

                    <h3 class="website-meeting-title">
                        {{ __($clave . '.title') }}
                    </h3>

                    <p class="website-meeting-description">
                        {{ __($clave . '.description') }}
                    </p>

                    {{-- CARACTERÍSTICAS --}}

                    @if (is_array($caracteristicas))

                        <ul class="website-meeting-features">

                            @foreach ($caracteristicas as $caracteristica)

                                <li>

                                    <i class="bi bi-check2"
                                       aria-hidden="true"></i>

                                    <span>
                                        {{ $caracteristica }}
                                    </span>

                                </li>

                            @endforeach

                        </ul>

                    @endif

                    {{-- BOTÓN COMERCIAL --}}

                    <a href="#membresia"
                       class="website-btn website-cta">

                        {{ __($clave . '.action') }}

                        <i class="bi bi-arrow-right"
                           aria-hidden="true"></i>

                    </a>

                </article>

            @endforeach

        </div>

        {{-- TEMAS DE CONVERSACIÓN --}}

        @if (is_array($temas) && count($temas) > 0)

            <div class="website-meeting-topics">

                <h3 class="website-meeting-topics-title">
                    {{ __('website.meetings.topics.title') }}
                </h3>

                <div class="website-meeting-topics-list">

                    @foreach ($temas as $tema)

                        <span class="website-meeting-topic">
                            {{ $tema }}
                        </span>

                    @endforeach

                </div>

            </div>

        @endif

    </div>

</section>