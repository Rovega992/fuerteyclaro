@php

    $email = config('website.contact.email');

    $instagram = config('website.contact.instagram');

    $whatsapp = config('website.contact.whatsapp');

    $canales = [
        [
            'key' => 'email',
            'icon' => 'bi-envelope',
            'url' => $email ? 'mailto:' . $email : null,
            'external' => false,
        ],
        [
            'key' => 'instagram',
            'icon' => 'bi-instagram',
            'url' => $instagram ?: null,
            'external' => true,
        ],
        [
            'key' => 'whatsapp',
            'icon' => 'bi-whatsapp',
            'url' => $whatsapp
                ? 'https://wa.me/' . preg_replace('/\D/', '', $whatsapp)
                : null,
            'external' => true,
        ],
    ];

@endphp

<section id="contacto"
         class="website-section website-contact"
         aria-labelledby="websiteContactTitle">

    <div class="website-container">

        <div class="website-contact-content">

            {{-- ==========================================================
                 ENCABEZADO DE LA SECCIÓN
                 ========================================================== --}}

            <span class="website-eyebrow">

                {{ __('website.contact.eyebrow') }}

            </span>


            <h2 id="websiteContactTitle"
                class="website-section-title">

                {{ __('website.contact.title') }}

            </h2>


            <p class="website-section-description">

                {{ __('website.contact.description') }}

            </p>


            {{-- ==========================================================
                 CANALES DE CONTACTO
                 ========================================================== --}}

            <div class="website-contact-links">

                @foreach ($canales as $canal)

                    @if ($canal['url'])

                        {{-- Canal de contacto habilitado --}}

                        <a href="{{ $canal['url'] }}"
                           class="website-contact-link"
                           @if ($canal['external'])
                               target="_blank"
                               rel="noopener noreferrer"
                           @endif>

                            <span class="website-contact-icon"
                                  aria-hidden="true">

                                <i class="bi {{ $canal['icon'] }}"></i>

                            </span>


                            <span>

                                {{ __('website.contact.' . $canal['key']) }}

                            </span>

                        </a>

                    @elseif (app()->environment('local'))

                        {{-- Vista provisional durante el desarrollo --}}

                        <div class="website-contact-link"
                             aria-disabled="true">

                            <span class="website-contact-icon"
                                  aria-hidden="true">

                                <i class="bi {{ $canal['icon'] }}"></i>

                            </span>


                            <span>

                                {{ __('website.contact.' . $canal['key']) }}

                            </span>

                        </div>

                    @endif

                @endforeach

            </div>

        </div>

    </div>

</section>