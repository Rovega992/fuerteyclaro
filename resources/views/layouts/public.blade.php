<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>

    {{-- Configuración general --}}
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#F3EBDD">

    {{-- Título y descripción --}}
    <title>@yield('title', __('website.meta.title'))</title>

    <meta name="description"
          content="@yield('meta_description', __('website.meta.description'))">

    {{-- Open Graph --}}
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ __('website.brand.name') }}">
    <meta property="og:title"
          content="@yield('title', __('website.meta.title'))">
    <meta property="og:description"
          content="@yield('meta_description', __('website.meta.description'))">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:locale"
          content="{{ app()->getLocale() === 'en' ? 'en_US' : 'es_AR' }}">

    {{-- Favicon --}}
    @if (file_exists(public_path('images/brand/favicon.png')))
        <link rel="icon"
              type="image/png"
              href="{{ asset('images/brand/favicon.png') }}">
    @endif

    {{-- Precarga de fuentes locales --}}
    <link rel="preload"
          href="{{ asset('fonts/cormorant-garamond/CormorantGaramond-VariableFont_wght.ttf') }}"
          as="font"
          type="font/ttf"
          crossorigin>

    <link rel="preload"
          href="{{ asset('fonts/dm-sans/DMSans-VariableFont_opsz,wght.ttf') }}"
          as="font"
          type="font/ttf"
          crossorigin>

    {{-- Bootstrap --}}
    <link rel="stylesheet"
          href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">

    {{-- Bootstrap Icons --}}
    <link rel="stylesheet"
          href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">

    {{-- Identidad visual general --}}
    <link rel="stylesheet"
          href="{{ asset('css/theme.css') }}">

    {{-- Estilos del sitio público --}}
    <link rel="stylesheet"
          href="{{ asset('css/website.css') }}">

    {{-- Estilos adicionales --}}
    @stack('styles')

</head>

<body class="website-body">

    {{-- Accesibilidad --}}
    <a href="#main-content"
       class="visually-hidden-focusable website-skip-link">

        {{ __('website.nav.skip_to_content') }}

    </a>

    {{-- Estructura general --}}
    <div class="website-layout">

        {{-- Navegación principal --}}
        @include('public.partials.navbar')

        {{-- Contenido principal --}}
        <main id="main-content"
              class="website-main"
              tabindex="-1">

            {{-- Mensajes del sistema --}}
            @if (
                session('success') ||
                session('error') ||
                session('warning') ||
                session('info') ||
                session('status')
            )

                <div class="website-flash-messages">
                    <div class="fc-container">

                        @php
                            $flashTypes = [
                                'success' => 'success',
                                'error' => 'danger',
                                'warning' => 'warning',
                                'info' => 'info',
                                'status' => 'info',
                            ];
                        @endphp

                        @foreach ($flashTypes as $key => $type)

                            @if (session($key))

                                <div class="alert alert-{{ $type }} alert-dismissible fade show"
                                     role="alert">

                                    {{ session($key) }}

                                    <button type="button"
                                            class="btn-close"
                                            data-bs-dismiss="alert"
                                            aria-label="{{ __('admin.actions.close') }}">
                                    </button>

                                </div>

                            @endif

                        @endforeach

                    </div>
                </div>

            @endif

            {{-- Contenido de la página --}}
            @yield('content')

        </main>

        {{-- Pie de página --}}
        @include('public.partials.footer')

    </div>

    {{-- Botón para volver al inicio --}}
    <a href="#inicio"
       id="websiteBackToTop"
       class="website-back-to-top"
       aria-label="{{ __('website.footer.back_to_top') }}"
       title="{{ __('website.footer.back_to_top') }}"
       hidden>

        <i class="bi bi-arrow-up" aria-hidden="true"></i>

    </a>

    {{-- Modales adicionales --}}
    @stack('modals')

    {{-- Bootstrap JavaScript --}}
    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>

    {{-- JavaScript del sitio público --}}
    <script src="{{ asset('js/website.js') }}" defer></script>

    {{-- Scripts adicionales --}}
    @stack('scripts')

</body>

</html>