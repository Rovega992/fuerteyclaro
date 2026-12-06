
@php

    /*
    |--------------------------------------------------------------------------
    | Información del estudiante autenticado
    |--------------------------------------------------------------------------
    */

    $usuarioActual = auth()->user();

    $nombreUsuario = $usuarioActual->name;

    $idiomaActual = app()->getLocale();

    /*
    |--------------------------------------------------------------------------
    | Iniciales del usuario
    |--------------------------------------------------------------------------
    */

    $inicialesUsuario = collect(
        preg_split('/\s+/u', trim($nombreUsuario), -1, PREG_SPLIT_NO_EMPTY)
    )
        ->take(2)
        ->map(function ($palabra) {
            return mb_strtoupper(mb_substr($palabra, 0, 1));
        })
        ->implode('');

    /*
    |--------------------------------------------------------------------------
    | Disponibilidad de las opciones de cuenta
    |--------------------------------------------------------------------------
    */

    $perfilDisponible = \Illuminate\Support\Facades\Route::has(
        'estudiante.profile.edit'
    );

    $contrasenaDisponible = \Illuminate\Support\Facades\Route::has(
        'estudiante.password.edit'
    );

    $configuracionDisponible = \Illuminate\Support\Facades\Route::has(
        'estudiante.settings.index'
    );

@endphp


{{-- ======================================================
     BARRA SUPERIOR DEL ESTUDIANTE
     ====================================================== --}}

<header class="estudiante-topbar">

    {{-- ==================================================
         SECCIÓN IZQUIERDA
         ================================================== --}}

    <div class="estudiante-topbar-left">

        {{-- Botón del menú lateral --}}

        <button
            type="button"
            id="estudianteSidebarToggle"
            class="estudiante-icon-button"
            aria-controls="estudianteSidebar"
            aria-expanded="false"
            aria-label="{{ __('estudiante.navigation.open_sidebar') }}"
            title="{{ __('estudiante.navigation.open_sidebar') }}"
            data-open-label="{{ __('estudiante.navigation.open_sidebar') }}"
            data-close-label="{{ __('estudiante.navigation.close_sidebar') }}"
        >

            <i
                class="bi bi-list"
                aria-hidden="true"
            ></i>

        </button>


        {{-- Título de la sección actual --}}

        <span class="estudiante-topbar-title">

            @yield('page_title', __('estudiante.dashboard'))

        </span>

    </div>


    {{-- ==================================================
         SECCIÓN DERECHA
         ================================================== --}}

    <div class="estudiante-topbar-right">

        {{-- ==============================================
             SELECTOR DE IDIOMA
             ============================================== --}}

        <nav
            class="estudiante-language"
            aria-label="{{ __('estudiante.navigation.select_language') }}"
        >

            {{-- Español --}}

            <a
                href="{{ route('language.switch', ['locale' => 'es']) }}"
                @class([
                    'estudiante-language-link',
                    'active' => $idiomaActual === 'es',
                ])
                lang="es"
                hreflang="es"
                title="Español"
                aria-label="Español"
                @if ($idiomaActual === 'es')
                    aria-current="true"
                @endif
            >
                ES
            </a>


            <span
                class="estudiante-language-separator"
                aria-hidden="true"
            >
                |
            </span>


            {{-- Inglés --}}

            <a
                href="{{ route('language.switch', ['locale' => 'en']) }}"
                @class([
                    'estudiante-language-link',
                    'active' => $idiomaActual === 'en',
                ])
                lang="en"
                hreflang="en"
                title="English"
                aria-label="English"
                @if ($idiomaActual === 'en')
                    aria-current="true"
                @endif
            >
                EN
            </a>

        </nav>


        {{-- Separador vertical --}}

        <span
            class="estudiante-topbar-divider"
            aria-hidden="true"
        ></span>


        {{-- ==============================================
             MENÚ DE LA CUENTA DEL ESTUDIANTE
             ============================================== --}}

        <div class="dropdown">

            <button
                type="button"
                id="estudianteUserMenu"
                class="estudiante-user-button dropdown-toggle"
                data-bs-toggle="dropdown"
                aria-expanded="false"
                aria-label="{{ __('estudiante.navigation.user_menu') }}"
            >

                {{-- Avatar del usuario --}}

                <span
                    class="estudiante-user-avatar"
                    aria-hidden="true"
                >
                    {{ $inicialesUsuario }}
                </span>


                {{-- Información del usuario --}}

                <span class="estudiante-user-info">

                    <span class="estudiante-user-name">
                        {{ $nombreUsuario }}
                    </span>

                    <span class="estudiante-user-role">
                        {{ __('estudiante.student') }}
                    </span>

                </span>


                {{-- Indicador del menú desplegable --}}

                <i
                    class="bi bi-chevron-down estudiante-user-chevron"
                    aria-hidden="true"
                ></i>

            </button>


            {{-- ==========================================
                 CONTENIDO DEL MENÚ DESPLEGABLE
                 ========================================== --}}

            <ul
                class="dropdown-menu dropdown-menu-end estudiante-user-dropdown"
                aria-labelledby="estudianteUserMenu"
            >

                {{-- Información de la cuenta --}}

                <li>

                    <div class="px-3 py-2">

                        <div class="fw-semibold small text-break">
                            {{ $nombreUsuario }}
                        </div>

                        <div class="text-muted small text-break">
                            {{ $usuarioActual->email }}
                        </div>

                        <div class="mt-2">

                            @if ($usuarioActual->hasVerifiedEmail())

                                <span class="estudiante-status estudiante-status--confirmed">

                                    <i
                                        class="bi bi-patch-check"
                                        aria-hidden="true"
                                    ></i>

                                    {{ __('estudiante.verification.verified') }}

                                </span>

                            @else

                                <span class="estudiante-status estudiante-status--pending">

                                    <i
                                        class="bi bi-envelope-exclamation"
                                        aria-hidden="true"
                                    ></i>

                                    {{ __('estudiante.verification.pending') }}

                                </span>

                            @endif

                        </div>

                    </div>

                </li>


                <li>
                    <hr class="dropdown-divider">
                </li>


                {{-- ======================================
                     VERIFICACIÓN DE CORREO
                     ====================================== --}}

                @unless ($usuarioActual->hasVerifiedEmail())

                    <li>

                        <a
                            href="{{ route('verification.notice') }}"
                            class="dropdown-item"
                        >

                            <i
                                class="bi bi-envelope-check"
                                aria-hidden="true"
                            ></i>

                            {{ __('estudiante.verification.action') }}

                        </a>

                    </li>

                @endunless


                {{-- ======================================
                     MI PERFIL
                     ====================================== --}}

                <li>

                    @if ($perfilDisponible)

                        <a
                            href="{{ route('estudiante.profile.edit') }}"
                            class="dropdown-item"
                        >

                            <i
                                class="bi bi-person-circle"
                                aria-hidden="true"
                            ></i>

                            {{ __('estudiante.account.my_profile') }}

                        </a>

                    @else

                        <button
                            type="button"
                            class="dropdown-item disabled"
                            disabled
                            title="{{ __('estudiante.navigation.coming_soon') }}"
                        >

                            <i
                                class="bi bi-person-circle"
                                aria-hidden="true"
                            ></i>

                            {{ __('estudiante.account.my_profile') }}

                        </button>

                    @endif

                </li>


                {{-- ======================================
                     CAMBIAR CONTRASEÑA
                     ====================================== --}}

                <li>

                    @if ($contrasenaDisponible)

                        <a
                            href="{{ route('estudiante.password.edit') }}"
                            class="dropdown-item"
                        >

                            <i
                                class="bi bi-shield-lock"
                                aria-hidden="true"
                            ></i>

                            {{ __('estudiante.account.change_password') }}

                        </a>

                    @else

                        <button
                            type="button"
                            class="dropdown-item disabled"
                            disabled
                            title="{{ __('estudiante.navigation.coming_soon') }}"
                        >

                            <i
                                class="bi bi-shield-lock"
                                aria-hidden="true"
                            ></i>

                            {{ __('estudiante.account.change_password') }}

                        </button>

                    @endif

                </li>


                {{-- ======================================
                     CONFIGURACIÓN
                     ====================================== --}}

                <li>

                    @if ($configuracionDisponible)

                        <a
                            href="{{ route('estudiante.settings.index') }}"
                            class="dropdown-item"
                        >

                            <i
                                class="bi bi-gear"
                                aria-hidden="true"
                            ></i>

                            {{ __('estudiante.menu.settings') }}

                        </a>

                    @else

                        <button
                            type="button"
                            class="dropdown-item disabled"
                            disabled
                            title="{{ __('estudiante.navigation.coming_soon') }}"
                        >

                            <i
                                class="bi bi-gear"
                                aria-hidden="true"
                            ></i>

                            {{ __('estudiante.menu.settings') }}

                        </button>

                    @endif

                </li>


                <li>
                    <hr class="dropdown-divider">
                </li>


                {{-- ======================================
                     VOLVER AL SITIO WEB
                     ====================================== --}}

                <li>

                    <a
                        href="{{ route('home') }}"
                        class="dropdown-item"
                    >

                        <i
                            class="bi bi-globe2"
                            aria-hidden="true"
                        ></i>

                        {{ __('estudiante.navigation.back_to_website') }}

                    </a>

                </li>


                <li>
                    <hr class="dropdown-divider">
                </li>


                {{-- ======================================
                     CERRAR SESIÓN
                     ====================================== --}}

                <li>

                    <form
                        method="POST"
                        action="{{ route('logout') }}"
                        class="m-0"
                    >

                        @csrf

                        <button
                            type="submit"
                            class="dropdown-item"
                        >

                            <i
                                class="bi bi-box-arrow-right"
                                aria-hidden="true"
                            ></i>

                            {{ __('estudiante.account.logout') }}

                        </button>

                    </form>

                </li>

            </ul>

        </div>

    </div>

</header>
