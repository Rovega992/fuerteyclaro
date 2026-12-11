@php
    /*
    |--------------------------------------------------------------------------
    | Estructura del menú administrativo
    |--------------------------------------------------------------------------
    */

    $menuGroups = [

        'general' => [
            [
                'label' => 'dashboard',
                'icon' => 'bi-speedometer2',
                'route' => 'admin.dashboard',
                'active' => 'admin.dashboard',
            ],
        ],

        'community' => [
            [
                'label' => 'students',
                'icon' => 'bi-people',
                'route' => 'admin.students.index',
                'active' => 'admin.students.*',
            ],
            [
                'label' => 'teachers',
                'icon' => 'bi-person-video3',
                'route' => 'admin.teachers.index',
                'active' => 'admin.teachers.*',
            ],
        ],

        'academic' => [
            [
                'label' => 'academic_management',
                'icon' => 'bi-mortarboard',
                'route' => 'admin.academico.index',
                'active' => 'admin.academico.*',
            ],
            [
                'label' => 'schedule',
                'icon' => 'bi-calendar3',
                'route' => 'admin.schedule.index',
                'active' => 'admin.schedule.*',
            ],
            [
                'label' => 'classes',
                'icon' => 'bi-book',
                'route' => 'admin.classes.index',
                'active' => 'admin.classes.*',
            ],
            [
                'label' => 'bookings',
                'icon' => 'bi-calendar-check',
                'route' => 'admin.bookings.index',
                'active' => 'admin.bookings.*',
            ],
        ],

        'commercial' => [
            [
                'label' => 'payments',
                'icon' => 'bi-wallet2',
                'route' => 'admin.payments.index',
                'active' => 'admin.payments.*',
            ],
            [
                'label' => 'products',
                'icon' => 'bi-box-seam',
                'route' => 'admin.productos.index',
                'active' => 'admin.productos.*',
            ],
        ],

        'system' => [
            [
                'label' => 'settings',
                'icon' => 'bi-gear',
                'route' => 'admin.settings.index',
                'active' => 'admin.settings.*',
            ],
        ],

    ];
@endphp


{{-- ======================================================
     MENÚ LATERAL ADMINISTRATIVO
     ====================================================== --}}

<aside
    id="adminSidebar"
    class="admin-sidebar"
    aria-label="{{ __('admin.navigation.main') }}"
>

    {{-- ==================================================
         IDENTIDAD DE MARCA
         ================================================== --}}

    <header class="admin-sidebar-header">

        <a
            href="{{ route('admin.dashboard') }}"
            class="admin-sidebar-brand"
            aria-label="{{ __('admin.brand_name') }}"
            title="{{ __('admin.brand_name') }}"
        >

            <span class="admin-brand-name">
                {{ __('admin.brand_name') }}
            </span>

            <span class="admin-brand-short" aria-hidden="true">
                {{ __('admin.brand_short') }}
            </span>

            <span class="admin-brand-subtitle">
                {{ __('admin.administration') }}
            </span>

        </a>

        {{-- Botón de cierre para dispositivos móviles --}}

        <button
            type="button"
            id="adminSidebarClose"
            class="admin-icon-button admin-mobile-close"
            aria-label="{{ __('admin.navigation.close_mobile_menu') }}"
            title="{{ __('admin.navigation.close_mobile_menu') }}"
        >
            <i class="bi bi-x-lg" aria-hidden="true"></i>
        </button>

    </header>


    {{-- ==================================================
         NAVEGACIÓN PRINCIPAL
         ================================================== --}}

    <nav
        class="admin-sidebar-nav"
        aria-label="{{ __('admin.navigation.main') }}"
    >

        @foreach ($menuGroups as $group => $items)

            <div class="admin-nav-group">

                <span class="admin-nav-heading">
                    {{ __('admin.menu_groups.' . $group) }}
                </span>

                <ul class="admin-nav-list">

                    @foreach ($items as $item)

                        @php
                            $available = \Illuminate\Support\Facades\Route::has(
                                $item['route']
                            );

                            $active = $available &&
                                request()->routeIs($item['active']);

                            $label = __('admin.menu.' . $item['label']);
                        @endphp

                        <li>

                            @if ($available)

                                {{-- Módulo disponible --}}

                                <a
                                    href="{{ route($item['route']) }}"
                                    class="admin-nav-link {{ $active ? 'active' : '' }}"
                                    title="{{ $label }}"
                                    aria-label="{{ $label }}"
                                    @if ($active)
                                        aria-current="page"
                                    @endif
                                >

                                    <i
                                        class="bi {{ $item['icon'] }}"
                                        aria-hidden="true"
                                    ></i>

                                    <span class="admin-nav-label">
                                        {{ $label }}
                                    </span>

                                </a>

                            @else

                                {{-- Módulo todavía no implementado --}}

                                <span
                                    class="admin-nav-link disabled"
                                    role="link"
                                    aria-disabled="true"
                                    aria-label="{{ $label }} — {{ __('admin.navigation.coming_soon') }}"
                                    title="{{ __('admin.navigation.coming_soon') }}"
                                >

                                    <i
                                        class="bi {{ $item['icon'] }}"
                                        aria-hidden="true"
                                    ></i>

                                    <span class="admin-nav-label">
                                        {{ $label }}
                                    </span>

                                </span>

                            @endif

                        </li>

                    @endforeach

                </ul>

            </div>

        @endforeach


        {{-- ==================================================
             ACCESO AL SITIO WEB PÚBLICO
             ================================================== --}}

        <div class="admin-nav-group">

            <ul class="admin-nav-list">

                <li>

                    <a
                        href="{{ route('home') }}"
                        class="admin-nav-link"
                        title="{{ __('admin.menu.website') }}"
                        aria-label="{{ __('admin.menu.website') }}"
                    >

                        <i
                            class="bi bi-globe"
                            aria-hidden="true"
                        ></i>

                        <span class="admin-nav-label">
                            {{ __('admin.menu.website') }}
                        </span>

                    </a>

                </li>

            </ul>

        </div>

    </nav>


    {{-- ==================================================
         PIE DEL MENÚ Y CIERRE DE SESIÓN
         ================================================== --}}

    <footer class="admin-sidebar-footer">

        <form method="POST" action="{{ route('logout') }}">

            @csrf

            <button
                type="submit"
                class="admin-nav-link admin-logout-button"
                title="{{ __('admin.menu.logout') }}"
                aria-label="{{ __('admin.menu.logout') }}"
            >

                <i
                    class="bi bi-box-arrow-right"
                    aria-hidden="true"
                ></i>

                <span class="admin-nav-label">
                    {{ __('admin.menu.logout') }}
                </span>

            </button>

        </form>

    </footer>

</aside>


{{-- Fondo para el menú lateral en dispositivos móviles --}}

<div
    id="adminSidebarOverlay"
    class="admin-sidebar-overlay"
    aria-hidden="true"
></div>