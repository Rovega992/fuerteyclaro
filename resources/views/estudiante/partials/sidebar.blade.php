
@php

    /*
    |--------------------------------------------------------------------------
    | Configuración del menú lateral del estudiante
    |--------------------------------------------------------------------------
    |
    | Los módulos se habilitan automáticamente cuando existe
    | la ruta correspondiente en el sistema.
    |
    */

    $gruposMenu = [

        [
            'titulo' => 'estudiante.menu_groups.general',

            'items' => [

                [
                    'titulo' => 'estudiante.menu.dashboard',
                    'icono' => 'bi-grid-1x2',
                    'ruta' => 'estudiante.dashboard',
                    'activo' => 'estudiante.dashboard',
                ],

            ],
        ],

        [
            'titulo' => 'estudiante.menu_groups.learning',

            'items' => [

                [
                    'titulo' => 'estudiante.menu.bookings',
                    'icono' => 'bi-calendar-check',
                    'ruta' => 'estudiante.bookings.index',
                    'activo' => 'estudiante.bookings.*',
                ],

                [
                    'titulo' => 'estudiante.menu.classes',
                    'icono' => 'bi-book',
                    'ruta' => 'estudiante.classes.index',
                    'activo' => 'estudiante.classes.*',
                ],

                [
                    'titulo' => 'estudiante.menu.schedule',
                    'icono' => 'bi-calendar3',
                    'ruta' => 'estudiante.schedule.index',
                    'activo' => 'estudiante.schedule.*',
                ],

            ],
        ],

        [
            'titulo' => 'estudiante.menu_groups.commercial',

            'items' => [

                [
                    'titulo' => 'estudiante.menu.catalog',
                    'icono' => 'bi-bag',
                    'ruta' => 'estudiante.catalog.index',
                    'activo' => 'estudiante.catalog.*',
                ],

                [
                    'titulo' => 'estudiante.menu.credits',
                    'icono' => 'bi-wallet2',
                    'ruta' => 'estudiante.credits.index',
                    'activo' => 'estudiante.credits.*',
                ],

                [
                    'titulo' => 'estudiante.menu.payments',
                    'icono' => 'bi-receipt',
                    'ruta' => 'estudiante.payments.index',
                    'activo' => 'estudiante.payments.*',
                ],

            ],
        ],

        [
            'titulo' => 'estudiante.menu_groups.account',

            'items' => [

                [
                    'titulo' => 'estudiante.menu.profile',
                    'icono' => 'bi-person-circle',
                    'ruta' => 'estudiante.profile.edit',
                    'activo' => 'estudiante.profile.*',
                ],

                [
                    'titulo' => 'estudiante.menu.settings',
                    'icono' => 'bi-gear',
                    'ruta' => 'estudiante.settings.index',
                    'activo' => 'estudiante.settings.*',
                ],

            ],
        ],

    ];

@endphp


{{-- ======================================================
     MENÚ LATERAL DEL ESTUDIANTE
     ====================================================== --}}

<aside
    id="estudianteSidebar"
    class="estudiante-sidebar"
    aria-labelledby="estudianteSidebarBrand"
    tabindex="-1"
>

    {{-- ==================================================
         IDENTIDAD DE MARCA
         ================================================== --}}

    <div class="estudiante-sidebar-header">

        <a
            href="{{ route('estudiante.dashboard') }}"
            class="estudiante-sidebar-brand"
            aria-label="{{ __('estudiante.brand_name') }} - {{ __('estudiante.dashboard') }}"
        >

            <span
                id="estudianteSidebarBrand"
                class="estudiante-brand-name"
            >
                {{ __('estudiante.brand_name') }}
            </span>

            <span
                class="estudiante-brand-short"
                aria-hidden="true"
            >
                {{ __('estudiante.brand_short') }}
            </span>

            <span class="estudiante-brand-subtitle">
                {{ __('estudiante.student_panel') }}
            </span>

        </a>


        {{-- Botón de cierre para dispositivos móviles --}}

        <button
            type="button"
            id="estudianteSidebarClose"
            class="estudiante-sidebar-close"
            aria-label="{{ __('estudiante.navigation.close_mobile_menu') }}"
            title="{{ __('estudiante.navigation.close_mobile_menu') }}"
        >

            <i
                class="bi bi-x-lg"
                aria-hidden="true"
            ></i>

        </button>

    </div>


    {{-- ==================================================
         NAVEGACIÓN PRINCIPAL
         ================================================== --}}

    <nav
        class="estudiante-sidebar-nav"
        aria-label="{{ __('estudiante.navigation.main') }}"
    >

        @foreach ($gruposMenu as $grupo)

            <div class="estudiante-nav-group">

                <h2 class="estudiante-nav-heading">
                    {{ __($grupo['titulo']) }}
                </h2>

                <ul class="estudiante-nav-list">

                    @foreach ($grupo['items'] as $item)

                        @php

                            $disponible = \Illuminate\Support\Facades\Route::has(
                                $item['ruta']
                            );

                            $activo = $disponible
                                && request()->routeIs($item['activo']);

                            $titulo = __($item['titulo']);

                        @endphp

                        <li>

                            @if ($disponible)

                                {{-- Módulo disponible --}}

                                <a
                                    href="{{ route($item['ruta']) }}"
                                    @class([
                                        'estudiante-nav-link',
                                        'active' => $activo,
                                    ])
                                    title="{{ $titulo }}"
                                    aria-label="{{ $titulo }}"
                                    @if ($activo)
                                        aria-current="page"
                                    @endif
                                >

                                    <i
                                        class="bi {{ $item['icono'] }}"
                                        aria-hidden="true"
                                    ></i>

                                    <span class="estudiante-nav-label">
                                        {{ $titulo }}
                                    </span>

                                    @if ($activo)

                                        <span
                                            class="estudiante-nav-indicator"
                                            aria-hidden="true"
                                        ></span>

                                    @endif

                                </a>

                            @else

                                {{-- Módulo pendiente de implementación --}}

                                <span
                                    class="estudiante-nav-link disabled"
                                    role="link"
                                    aria-disabled="true"
                                    aria-label="{{ $titulo }} - {{ __('estudiante.navigation.coming_soon') }}"
                                    title="{{ $titulo }} - {{ __('estudiante.navigation.coming_soon') }}"
                                >

                                    <i
                                        class="bi {{ $item['icono'] }}"
                                        aria-hidden="true"
                                    ></i>

                                    <span class="estudiante-nav-label">
                                        {{ $titulo }}
                                    </span>

                                </span>

                            @endif

                        </li>

                    @endforeach

                </ul>

            </div>

        @endforeach

    </nav>


    {{-- ==================================================
         PIE DEL MENÚ LATERAL
         ================================================== --}}

    <div class="estudiante-sidebar-footer">

        {{-- Volver al sitio público --}}

        <a
            href="{{ route('home') }}"
            class="estudiante-nav-link mb-2"
            title="{{ __('estudiante.menu.website') }}"
            aria-label="{{ __('estudiante.menu.website') }}"
        >

            <i
                class="bi bi-globe2"
                aria-hidden="true"
            ></i>

            <span class="estudiante-nav-label">
                {{ __('estudiante.menu.website') }}
            </span>

        </a>


        {{-- Cerrar sesión --}}

        <form
            method="POST"
            action="{{ route('logout') }}"
        >

            @csrf

            <button
                type="submit"
                class="estudiante-logout-button"
                title="{{ __('estudiante.menu.logout') }}"
                aria-label="{{ __('estudiante.menu.logout') }}"
            >

                <i
                    class="bi bi-box-arrow-right"
                    aria-hidden="true"
                ></i>

                <span class="estudiante-nav-label">
                    {{ __('estudiante.menu.logout') }}
                </span>

            </button>

        </form>

    </div>

</aside>


{{-- ======================================================
     OVERLAY PARA DISPOSITIVOS MÓVILES
     ====================================================== --}}

<div
    id="estudianteSidebarOverlay"
    class="estudiante-sidebar-overlay"
    aria-hidden="true"
    hidden
></div>
