@php
    /*
    |--------------------------------------------------------------------------
    | Información del usuario autenticado
    |--------------------------------------------------------------------------
    */

    $usuario = auth()->user();

    $nombreCompleto = trim($usuario->name);

    $partesNombre = preg_split(
        '/\s+/u',
        $nombreCompleto,
        -1,
        PREG_SPLIT_NO_EMPTY
    );

    $iniciales = collect($partesNombre)
        ->take(2)
        ->map(fn ($parte) => mb_strtoupper(mb_substr($parte, 0, 1)))
        ->implode('');

    $iniciales = $iniciales ?: 'U';

    $idiomaActual = app()->getLocale();
@endphp


{{-- ======================================================
     BARRA SUPERIOR ADMINISTRATIVA
     ====================================================== --}}

<header class="admin-topbar">

    {{-- ==================================================
         SECCIÓN IZQUIERDA
         ================================================== --}}

    <div class="admin-topbar-left">

        {{-- Botón del menú lateral --}}

        <button
            type="button"
            id="adminSidebarToggle"
            class="admin-icon-button"
            aria-controls="adminSidebar"
            aria-expanded="true"
            aria-label="{{ __('admin.navigation.close_sidebar') }}"
            title="{{ __('admin.navigation.close_sidebar') }}"
            data-open-label="{{ __('admin.navigation.open_sidebar') }}"
            data-close-label="{{ __('admin.navigation.close_sidebar') }}"
        >

            <i class="bi bi-list" aria-hidden="true"></i>

        </button>

        {{-- Título de la sección actual --}}

        <span class="admin-topbar-title">

            @yield('topbar-title', __('admin.admin_panel'))

        </span>

    </div>


    {{-- ==================================================
         SECCIÓN DERECHA
         ================================================== --}}

    <div class="admin-topbar-right">

        {{-- ==================================================
             SELECTOR DE IDIOMA
             ================================================== --}}

        <nav
            class="admin-language"
            aria-label="{{ __('admin.navigation.select_language') }}"
        >

            <a
                href="{{ route('language.switch', ['locale' => 'es']) }}"
                class="admin-language-link {{ $idiomaActual === 'es' ? 'active' : '' }}"
                lang="es"
                hreflang="es"
                aria-label="Español"
                title="Español"
                @if ($idiomaActual === 'es')
                    aria-current="true"
                @endif
            >
                ES
            </a>

            <span
                class="admin-language-separator"
                aria-hidden="true"
            >
                /
            </span>

            <a
                href="{{ route('language.switch', ['locale' => 'en']) }}"
                class="admin-language-link {{ $idiomaActual === 'en' ? 'active' : '' }}"
                lang="en"
                hreflang="en"
                aria-label="English"
                title="English"
                @if ($idiomaActual === 'en')
                    aria-current="true"
                @endif
            >
                EN
            </a>

        </nav>


        {{-- Separador visual --}}

        <span
            class="admin-topbar-divider"
            aria-hidden="true"
        ></span>


        {{-- ==================================================
             MENÚ DEL USUARIO
             ================================================== --}}

        <div class="dropdown">

            <button
                type="button"
                id="adminUserMenu"
                class="admin-user-button"
                data-bs-toggle="dropdown"
                aria-expanded="false"
                aria-label="{{ __('admin.navigation.user_menu') }}"
            >

                {{-- Avatar con iniciales --}}

                <span
                    class="admin-user-avatar"
                    aria-hidden="true"
                >
                    {{ $iniciales }}
                </span>


                {{-- Información del usuario --}}

                <span class="admin-user-info">

                    <span
                        class="admin-user-name"
                        title="{{ $nombreCompleto }}"
                    >
                        {{ $nombreCompleto }}
                    </span>

                    <span class="admin-user-role">
                        {{ __('admin.administrator') }}
                    </span>

                </span>


                {{-- Indicador del menú desplegable --}}

                <i
                    class="bi bi-chevron-down admin-user-chevron"
                    aria-hidden="true"
                ></i>

            </button>


            {{-- ==================================================
                 OPCIONES DEL MENÚ DESPLEGABLE
                 ================================================== --}}

            <ul
                class="dropdown-menu dropdown-menu-end"
                aria-labelledby="adminUserMenu"
            >

                {{-- Información de la cuenta --}}

                <li>

                    <div class="px-3 py-2">

                        <div class="fw-semibold text-break small">
                            {{ $nombreCompleto }}
                        </div>

                        <div class="text-muted text-break small">
                            {{ $usuario->email }}
                        </div>

                    </div>

                </li>

                <li>
                    <hr class="dropdown-divider">
                </li>


                {{-- Mi perfil --}}

                <li>

                    @if (\Illuminate\Support\Facades\Route::has('admin.profile.edit'))

                        <a
                            href="{{ route('admin.profile.edit') }}"
                            class="dropdown-item"
                        >

                            <i
                                class="bi bi-person"
                                aria-hidden="true"
                            ></i>

                            {{ __('admin.account.my_profile') }}

                        </a>

                    @else

                        <span
                            class="dropdown-item disabled"
                            aria-disabled="true"
                        >

                            <i
                                class="bi bi-person"
                                aria-hidden="true"
                            ></i>

                            {{ __('admin.account.my_profile') }}

                        </span>

                    @endif

                </li>


                {{-- Cambiar contraseña --}}

                <li>

                    @if (\Illuminate\Support\Facades\Route::has('admin.password.edit'))

                        <a
                            href="{{ route('admin.password.edit') }}"
                            class="dropdown-item"
                        >

                            <i
                                class="bi bi-shield-lock"
                                aria-hidden="true"
                            ></i>

                            {{ __('admin.account.change_password') }}

                        </a>

                    @else

                        <span
                            class="dropdown-item disabled"
                            aria-disabled="true"
                        >

                            <i
                                class="bi bi-shield-lock"
                                aria-hidden="true"
                            ></i>

                            {{ __('admin.account.change_password') }}

                        </span>

                    @endif

                </li>


                <li>
                    <hr class="dropdown-divider">
                </li>


                {{-- Volver al sitio web público --}}

                <li>

                    <a
                        href="{{ route('home') }}"
                        class="dropdown-item"
                    >

                        <i
                            class="bi bi-globe"
                            aria-hidden="true"
                        ></i>

                        {{ __('admin.navigation.back_to_website') }}

                    </a>

                </li>


                {{-- Cerrar sesión --}}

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

                            {{ __('admin.account.logout') }}

                        </button>

                    </form>

                </li>

            </ul>

        </div>

    </div>

</header>