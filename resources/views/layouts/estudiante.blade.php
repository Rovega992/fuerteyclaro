
<!DOCTYPE html>

<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>

    {{-- ==================================================
         CONFIGURACIÓN GENERAL
         ================================================== --}}

    <meta charset="utf-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1"
    >

    <meta
        name="csrf-token"
        content="{{ csrf_token() }}"
    >

    <meta
        name="theme-color"
        content="#343D32"
    >

    <meta
        name="robots"
        content="noindex, nofollow"
    >


    {{-- ==================================================
         TÍTULO DE LA PÁGINA
         ================================================== --}}

    <title>
        @yield('title', __('estudiante.dashboard')) |
        {{ config('app.name', 'Fuerte y Claro') }}
    </title>


    {{-- ==================================================
         FAVICON
         ================================================== --}}

    @if (file_exists(public_path('images/brand/favicon.png')))

        <link
            rel="icon"
            type="image/png"
            href="{{ asset('images/brand/favicon.png') }}"
        >

    @endif


    {{-- ==================================================
         PRECARGA DE FUENTES
         ================================================== --}}

    <link
        rel="preload"
        href="{{ asset('fonts/cormorant-garamond/CormorantGaramond-VariableFont_wght.ttf') }}"
        as="font"
        type="font/ttf"
        crossorigin
    >

    <link
        rel="preload"
        href="{{ asset('fonts/dm-sans/DMSans-VariableFont_opsz,wght.ttf') }}"
        as="font"
        type="font/ttf"
        crossorigin
    >


    {{-- ==================================================
         HOJAS DE ESTILO
         ================================================== --}}

    {{-- Bootstrap --}}

    <link
        rel="stylesheet"
        href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}"
    >


    {{-- Bootstrap Icons --}}

    <link
        rel="stylesheet"
        href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}"
    >


    {{-- Identidad visual de Fuerte y Claro --}}

    <link
        rel="stylesheet"
        href="{{ asset('css/theme.css') }}"
    >


    {{-- Estilos específicos del panel del estudiante --}}

    <link
        rel="stylesheet"
        href="{{ asset('css/estudiante.css') }}"
    >


    {{-- Estilos adicionales de cada módulo --}}

    @stack('styles')

</head>


<body class="estudiante-body">

    {{-- ==================================================
         PREFERENCIA INICIAL DEL MENÚ LATERAL
         ================================================== --}}

    <script>

        (function () {

            try {

                const escritorio = window.matchMedia(
                    '(min-width: 992px)'
                ).matches;

                const colapsado = localStorage.getItem(
                    'fuerteyclaro.estudiante.sidebar.collapsed'
                ) === 'true';

                if (escritorio && colapsado) {

                    document.body.classList.add(
                        'sidebar-collapsed'
                    );

                }

            } catch (error) {

                // El panel funciona normalmente aunque
                // localStorage no esté disponible.

            }

        })();

    </script>


    {{-- ==================================================
         ACCESO DIRECTO AL CONTENIDO
         ================================================== --}}

    <a
        href="#estudianteContent"
        class="estudiante-skip-link"
    >

        {{ __('estudiante.navigation.skip_to_content') }}

    </a>


    {{-- ==================================================
         ESTRUCTURA PRINCIPAL
         ================================================== --}}

    <div class="estudiante-layout">


        {{-- ==============================================
             MENÚ LATERAL
             ============================================== --}}

        @include('estudiante.partials.sidebar')


        {{-- ==============================================
             ÁREA PRINCIPAL
             ============================================== --}}

        <div
            id="estudianteMain"
            class="estudiante-main"
        >


            {{-- Barra superior --}}

            @include('estudiante.partials.topbar')


            {{-- ==========================================
                 CONTENIDO PRINCIPAL
                 ========================================== --}}

            <main
                id="estudianteContent"
                class="estudiante-content"
                tabindex="-1"
            >

                <div class="estudiante-content-inner">


                    {{-- ==================================
                         MENSAJES DEL SISTEMA
                         ================================== --}}

                    @php

                        $tiposMensajes = [

                            'success' => [
                                'clase' => 'success',
                                'icono' => 'bi-check-circle-fill',
                            ],

                            'error' => [
                                'clase' => 'danger',
                                'icono' => 'bi-exclamation-circle-fill',
                            ],

                            'warning' => [
                                'clase' => 'warning',
                                'icono' => 'bi-exclamation-triangle-fill',
                            ],

                            'info' => [
                                'clase' => 'info',
                                'icono' => 'bi-info-circle-fill',
                            ],

                            'status' => [
                                'clase' => 'success',
                                'icono' => 'bi-check-circle-fill',
                            ],

                        ];

                    @endphp


                    @foreach ($tiposMensajes as $tipo => $configuracion)

                        @if (session()->has($tipo))

                            <div
                                class="alert alert-{{ $configuracion['clase'] }} alert-dismissible fade show mb-4"
                                role="alert"
                            >

                                <div class="d-flex align-items-start gap-2">

                                    <i
                                        class="bi {{ $configuracion['icono'] }} flex-shrink-0"
                                        aria-hidden="true"
                                    ></i>

                                    <div>

                                        {{ session($tipo) }}

                                    </div>

                                </div>

                                <button
                                    type="button"
                                    class="btn-close"
                                    data-bs-dismiss="alert"
                                    aria-label="{{ __('estudiante.actions.close') }}"
                                ></button>

                            </div>

                        @endif

                    @endforeach


                    {{-- ==================================
                         VERIFICACIÓN DE CORREO ELECTRÓNICO
                         ================================== --}}

                    @if (!auth()->user()->hasVerifiedEmail())

                        <section
                            class="estudiante-verification-banner"
                            aria-labelledby="estudianteVerificationTitle"
                        >

                            <div
                                class="estudiante-verification-icon"
                                aria-hidden="true"
                            >

                                <i class="bi bi-envelope-exclamation"></i>

                            </div>


                            <div class="estudiante-verification-content">

                                <h2
                                    id="estudianteVerificationTitle"
                                    class="estudiante-verification-title"
                                >

                                    {{ __('estudiante.verification.title') }}

                                </h2>

                                <p class="estudiante-verification-description">

                                    {{ __('estudiante.verification.description') }}

                                </p>

                            </div>


                            <div class="estudiante-verification-actions">

                                <a
                                    href="{{ route('verification.notice') }}"
                                    class="btn btn-outline-primary btn-sm"
                                >

                                    <i
                                        class="bi bi-envelope-check me-1"
                                        aria-hidden="true"
                                    ></i>

                                    {{ __('estudiante.verification.action') }}

                                </a>

                            </div>

                        </section>

                    @endif


                    {{-- ==================================
                         CONTENIDO DE CADA MÓDULO
                         ================================== --}}

                    @yield('content')


                </div>

            </main>


            {{-- ==========================================
                 PIE DE PÁGINA
                 ========================================== --}}

            @include('estudiante.partials.footer')


        </div>

    </div>


    {{-- ==================================================
         MODALES ADICIONALES
         ================================================== --}}

    @stack('modals')


    {{-- ==================================================
         JAVASCRIPT
         ================================================== --}}

    {{-- Bootstrap Bundle --}}

    <script
        src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"
    ></script>


    {{-- JavaScript del panel del estudiante --}}

    <script
        src="{{ asset('js/estudiante.js') }}"
        defer
    ></script>


    {{-- Scripts adicionales de cada módulo --}}

    @stack('scripts')

</body>

</html>
