<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta
        name="csrf-token"
        content="{{ csrf_token() }}"
    >

    <meta name="theme-color" content="#343D32">

    <meta name="robots" content="noindex, nofollow">

    <title>
        @yield('title', __('admin.admin_panel')) | {{ __('admin.brand_name') }}
    </title>


    {{-- ==================================================
         HOJAS DE ESTILOS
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

    {{-- Identidad visual general --}}

    <link
        rel="stylesheet"
        href="{{ asset('css/theme.css') }}"
    >

    {{-- Estilos del panel administrativo --}}

    <link
        rel="stylesheet"
        href="{{ asset('css/admin.css') }}"
    >

    {{-- Estilos específicos de cada módulo --}}

    @stack('styles')

</head>


<body class="admin-body">

    {{-- ==================================================
         PREFERENCIA INICIAL DEL MENÚ LATERAL
         ================================================== --}}

    <script>
        try {
            if (
                window.matchMedia('(min-width: 992px)').matches &&
                localStorage.getItem(
                    'fuerteyclaro.admin.sidebar.collapsed'
                ) === 'true'
            ) {
                document.body.classList.add('sidebar-collapsed');
            }
        } catch (error) {
            // El panel continuará funcionando normalmente.
        }
    </script>


    {{-- ==================================================
         ACCESIBILIDAD
         ================================================== --}}

    <a
        href="#adminContent"
        class="visually-hidden-focusable position-fixed top-0 start-0 m-2 btn btn-primary"
        style="z-index: 1100;"
    >
        {{ __('admin.navigation.skip_to_content') }}
    </a>


    {{-- ==================================================
         ESTRUCTURA PRINCIPAL
         ================================================== --}}

    <div class="admin-layout">

        {{-- Menú lateral --}}

        @include('admin.partials.sidebar')


        {{-- ==================================================
             CONTENEDOR PRINCIPAL
             ================================================== --}}

        <div id="adminMain" class="admin-main">

            {{-- Barra superior --}}

            @include('admin.partials.topbar')


            {{-- ==================================================
                 CONTENIDO DE CADA MÓDULO
                 ================================================== --}}

            <main
                id="adminContent"
                class="admin-content"
                tabindex="-1"
            >

                <div class="admin-content-inner">

                    {{-- ==========================================
                         MENSAJES DE SESIÓN
                         ========================================== --}}

                    @if (session('success'))

                        <div
                            class="alert alert-success alert-dismissible fade show"
                            role="status"
                        >

                            <i
                                class="bi bi-check-circle me-2"
                                aria-hidden="true"
                            ></i>

                            {{ session('success') }}

                            <button
                                type="button"
                                class="btn-close"
                                data-bs-dismiss="alert"
                                aria-label="{{ __('admin.actions.close') }}"
                            ></button>

                        </div>

                    @endif


                    @if (session('error'))

                        <div
                            class="alert alert-danger alert-dismissible fade show"
                            role="alert"
                        >

                            <i
                                class="bi bi-exclamation-circle me-2"
                                aria-hidden="true"
                            ></i>

                            {{ session('error') }}

                            <button
                                type="button"
                                class="btn-close"
                                data-bs-dismiss="alert"
                                aria-label="{{ __('admin.actions.close') }}"
                            ></button>

                        </div>

                    @endif


                    @if (session('warning'))

                        <div
                            class="alert alert-warning alert-dismissible fade show"
                            role="alert"
                        >

                            <i
                                class="bi bi-exclamation-triangle me-2"
                                aria-hidden="true"
                            ></i>

                            {{ session('warning') }}

                            <button
                                type="button"
                                class="btn-close"
                                data-bs-dismiss="alert"
                                aria-label="{{ __('admin.actions.close') }}"
                            ></button>

                        </div>

                    @endif


                    @if (session('info'))

                        <div
                            class="alert alert-info alert-dismissible fade show"
                            role="status"
                        >

                            <i
                                class="bi bi-info-circle me-2"
                                aria-hidden="true"
                            ></i>

                            {{ session('info') }}

                            <button
                                type="button"
                                class="btn-close"
                                data-bs-dismiss="alert"
                                aria-label="{{ __('admin.actions.close') }}"
                            ></button>

                        </div>

                    @endif


                    @if (session('status'))

                        <div
                            class="alert alert-info alert-dismissible fade show"
                            role="status"
                        >

                            {{ session('status') }}

                            <button
                                type="button"
                                class="btn-close"
                                data-bs-dismiss="alert"
                                aria-label="{{ __('admin.actions.close') }}"
                            ></button>

                        </div>

                    @endif


                    {{-- Contenido específico de la página --}}

                    @yield('content')

                </div>

            </main>


            {{-- Pie de página --}}

            @include('admin.partials.footer')

        </div>

    </div>


    {{-- ==================================================
         MODALES ESPECÍFICOS DE CADA MÓDULO
         ================================================== --}}

    @stack('modals')


    {{-- ==================================================
         JAVASCRIPT
         ================================================== --}}

    {{-- Bootstrap Bundle --}}

    <script
        src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"
    ></script>

    {{-- Funciones generales del panel administrativo --}}

    <script
        src="{{ asset('js/admin.js') }}"
    ></script>

    {{-- Scripts específicos de cada módulo --}}

    @stack('scripts')

</body>

</html>