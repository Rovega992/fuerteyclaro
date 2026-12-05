<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="csrf-token"
          content="{{ csrf_token() }}">

    <meta name="theme-color"
          content="#F3EBDD">

    <meta name="robots"
          content="noindex, nofollow">


    {{-- Título de la página --}}

    <title>@yield('title', __('auth.login')) | {{ __('auth.brand_name') }}</title>


    {{-- Bootstrap --}}

    <link rel="stylesheet"
          href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}">


    {{-- Estilos generales --}}

    <link rel="stylesheet"
          href="{{ asset('css/theme.css') }}">


    {{-- Estilos de autenticación --}}

    <link rel="stylesheet"
          href="{{ asset('css/auth.css') }}">


    @stack('styles')

</head>

<body class="auth-body">

    <div class="auth-layout">

        {{-- ==========================================================
             PANEL DE IDENTIDAD VISUAL
             ========================================================== --}}

        <aside class="auth-brand-panel">

            <header class="auth-brand-header">

                <a href="{{ url('/') }}"
                   class="auth-brand-logo">

                    {{ __('auth.brand_name') }}

                </a>

            </header>


            {{-- Contenido editorial --}}

            <div class="auth-brand-content">

                <span class="fc-eyebrow">

                    {{ __('auth.brand_eyebrow') }}

                </span>

                <p class="auth-brand-title">

                    {{ __('auth.brand_title_line_1') }}

                    <br>

                    {{ __('auth.brand_title_line_2') }}

                    <br>

                    <em>

                        {{ __('auth.brand_title_line_3') }}

                    </em>

                </p>

                <hr class="auth-brand-divider">

                <p class="auth-brand-description">

                    {{ __('auth.brand_description') }}

                </p>

            </div>


            {{-- Pie del panel editorial --}}

            <footer class="auth-brand-footer">

                &copy; {{ now()->year }} {{ __('auth.brand_name') }}

            </footer>

        </aside>


        {{-- ==========================================================
             PANEL PRINCIPAL
             ========================================================== --}}

        <div class="auth-main-panel">

            {{-- Barra superior --}}

            <header class="auth-topbar">

                {{-- Volver al inicio --}}

                <a href="{{ url('/') }}"
                   class="auth-back-link">

                    <svg xmlns="http://www.w3.org/2000/svg"
                         viewBox="0 0 24 24"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="1.5"
                         stroke-linecap="round"
                         stroke-linejoin="round"
                         aria-hidden="true">

                        <path d="M19 12H5"></path>

                        <path d="M12 19l-7-7 7-7"></path>

                    </svg>

                    <span>

                        {{ __('auth.back_home') }}

                    </span>

                </a>


                {{-- Selector de idioma --}}

                @if(\Illuminate\Support\Facades\Route::has('language.switch'))

                    <nav class="auth-language"
                         aria-label="{{ __('auth.select_language') }}">

                        {{-- Español --}}

                        <a href="{{ route('language.switch', ['locale' => 'es']) }}"
                           class="auth-language-link {{ app()->getLocale() === 'es' ? 'active' : '' }}"
                           lang="es"
                           hreflang="es"
                           aria-label="Español"
                           @if(app()->getLocale() === 'es')
                               aria-current="true"
                           @endif>

                            ES

                        </a>

                        <span class="auth-language-separator"
                              aria-hidden="true">

                            /

                        </span>


                        {{-- Inglés --}}

                        <a href="{{ route('language.switch', ['locale' => 'en']) }}"
                           class="auth-language-link {{ app()->getLocale() === 'en' ? 'active' : '' }}"
                           lang="en"
                           hreflang="en"
                           aria-label="English"
                           @if(app()->getLocale() === 'en')
                               aria-current="true"
                           @endif>

                            EN

                        </a>

                    </nav>

                @endif

            </header>


            {{-- ======================================================
                 CONTENIDO PRINCIPAL
                 ====================================================== --}}

            <main class="auth-content">

                <div class="auth-form-container">

                    {{-- Identidad visual para dispositivos móviles --}}

                    <div class="auth-mobile-brand">

                        <a href="{{ url('/') }}"
                           class="fc-brand">

                            {{ __('auth.brand_name') }}

                        </a>

                    </div>


                    {{-- Mensajes de éxito --}}

                    @if(session('success'))

                        <div class="alert alert-success"
                             role="status">

                            {{ session('success') }}

                        </div>

                    @endif


                    {{-- Mensajes de error --}}

                    @if(session('error'))

                        <div class="alert alert-danger"
                             role="alert">

                            {{ session('error') }}

                        </div>

                    @endif


                    {{-- Mensajes informativos --}}

                    @if(session('status'))

                        <div class="alert alert-info"
                             role="status">

                            {{ session('status') }}

                        </div>

                    @endif


                    {{-- Contenido de cada vista --}}

                    @yield('content')

                </div>

            </main>


            {{-- ======================================================
                 PIE DE PÁGINA
                 ====================================================== --}}

            <footer class="auth-footer">

                &copy; {{ now()->year }} {{ __('auth.brand_name') }}.

                {{ __('auth.all_rights_reserved') }}

            </footer>

        </div>

    </div>


    {{-- ==============================================================
         JAVASCRIPT
         ============================================================== --}}

    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>

    @stack('scripts')

</body>

</html>
