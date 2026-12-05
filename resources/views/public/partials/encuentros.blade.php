@php

    $modalidades = [
        [
            'key' => 'individual',
            'icon' => 'bi-person',
        ],
        [
            'key' => 'group',
            'icon' => 'bi-people',
        ],
    ];

    $tematicas = __('website.meetings.topics.items');

@endphp

<section id="encuentros"
         class="website-section website-meetings"
         aria-labelledby="websiteMeetingsTitle">

    <div class="website-container">

        {{-- ==============================================================
             ENCABEZADO DE LA SECCIÓN
             ============================================================== --}}

        <div class="website-section-header website-section-header-centered">

            <span class="website-eyebrow">

                {{ __('website.meetings.eyebrow') }}

            </span>


            <h2 id="websiteMeetingsTitle"
                class="website-section-title">

                {{ __('website.meetings.title') }}

            </h2>


            <p class="website-section-description">

                {{ __('website.meetings.description') }}

            </p>

        </div>


        {{-- ==============================================================
             MODALIDADES DE ENCUENTROS
             ============================================================== --}}

        <div class="website-meetings-grid">

            @foreach ($modalidades as $modalidad)

                @php

                    $translationKey = 'website.meetings.' . $modalidad['key'];

                    $caracteristicas = __($translationKey . '.features');

                @endphp

                <article class="website-meeting-card"
                         aria-labelledby="meeting-{{ $modalidad['key'] }}-title">

                    {{-- Icono de la modalidad --}}

                    <div class="website-meeting-icon"
                         aria-hidden="true">

                        <i class="bi {{ $modalidad['icon'] }}"></i>

                    </div>


                    {{-- Identificación de la modalidad --}}

                    <span class="website-meeting-label">

                        {{ __($translationKey . '.label') }}

                    </span>


                    {{-- Título --}}

                    <h3 id="meeting-{{ $modalidad['key'] }}-title"
                        class="website-meeting-title">

                        {{ __($translationKey . '.title') }}

                    </h3>


                    {{-- Descripción --}}

                    <p class="website-meeting-description">

                        {{ __($translationKey . '.description') }}

                    </p>


                    {{-- Características --}}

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


                    {{-- Llamado a la acción --}}

                    <a href="#membresia"
                       class="website-btn website-btn-outline"
                       aria-label="{{ __($translationKey . '.action') }}: {{ __($translationKey . '.label') }}">

                        {{ __($translationKey . '.action') }}

                        <i class="bi bi-arrow-right"
                           aria-hidden="true"></i>

                    </a>

                </article>

            @endforeach

        </div>


        {{-- ==============================================================
             TEMÁTICAS DE CONVERSACIÓN
             ============================================================== --}}

        @if (is_array($tematicas) && count($tematicas) > 0)

            <div class="website-topics">

                <h3 class="website-topics-title">

                    {{ __('website.meetings.topics.title') }}

                </h3>


                <ul class="website-topics-list">

                    @foreach ($tematicas as $tematica)

                        <li class="website-topic">

                            {{ $tematica }}

                        </li>

                    @endforeach

                </ul>

            </div>

        @endif

    </div>

</section>