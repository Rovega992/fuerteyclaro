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

    {{-- SweetAlert2 --}}

    <link
        rel="stylesheet"
        href="{{ asset('vendor/sweetalert2/sweetalert2.min.css') }}"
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

    {{-- Sistema global de notificaciones --}}

    <link
        rel="stylesheet"
        href="{{ asset('css/notifications.css') }}"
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

    {{-- SweetAlert2 --}}

    <script
        src="{{ asset('vendor/sweetalert2/sweetalert2.min.js') }}"
    ></script>

    {{-- Sistema global de notificaciones --}}

    <script
        src="{{ asset('js/notifications.js') }}"
    ></script>

    {{-- Funciones generales del panel administrativo --}}

    <script
        src="{{ asset('js/admin.js') }}"
    ></script>


    {{-- ==================================================
         MENSAJES DE SESIÓN
         ================================================== --}}

    @php

        $mensajesNotificacion = [
            'success' => session('success'),
            'error' => session('error'),
            'warning' => session('warning'),
            'info' => session('info'),
            'status' => session('status'),
        ];

    @endphp

    <script>

        document.addEventListener('DOMContentLoaded', function () {

            const mensajes = {{ \Illuminate\Support\Js::from($mensajesNotificacion) }};

            if (
                typeof window.FCNotifications !== 'undefined' &&
                typeof window.Swal !== 'undefined'
            ) {

                window.FCNotifications.procesarMensajes(mensajes);

            } else {

                /*
                |--------------------------------------------------------------------------
                | Respaldo en caso de que SweetAlert2 no esté disponible
                |--------------------------------------------------------------------------
                */

                const contenedor = document.querySelector(
                    '.admin-content-inner'
                );

                if (!contenedor) {
                    return;
                }

                Object.entries(mensajes).forEach(function ([tipo, mensaje]) {

                    if (!mensaje) {
                        return;
                    }

                    const clase = tipo === 'error'
                        ? 'danger'
                        : tipo === 'status'
                            ? 'info'
                            : tipo;

                    const alerta = document.createElement('div');

                    alerta.className = 'alert alert-' + clase;

                    alerta.setAttribute('role', 'alert');

                    alerta.textContent = String(mensaje);

                    contenedor.prepend(alerta);

                });

            }

        });

    </script>


    {{-- Scripts específicos de cada módulo --}}

    @stack('scripts')

</body>

</html>