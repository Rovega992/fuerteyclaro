@extends('layouts.admin')

@section('title', __('admin.home.title'))

@section('topbar-title', __('admin.home.title'))

@section('content')

    @php

        /*
        |--------------------------------------------------------------------------
        | Indicadores principales
        |--------------------------------------------------------------------------
        */

        $indicadores = [
            [
                'label' => 'active_students',
                'icon' => 'bi-people',
                'value' => $estadisticas['estudiantes_activos'],
            ],
            [
                'label' => 'upcoming_classes',
                'icon' => 'bi-calendar3',
                'value' => $estadisticas['proximas_clases'],
            ],
            [
                'label' => 'pending_bookings',
                'icon' => 'bi-calendar-check',
                'value' => $estadisticas['reservas_pendientes'],
            ],
            [
                'label' => 'monthly_revenue',
                'icon' => 'bi-wallet2',
                'value' => $estadisticas['ingresos_mes'],
            ],
        ];

    @endphp


    {{-- ======================================================
         ENCABEZADO PRINCIPAL
         ====================================================== --}}

    <div class="admin-page-header">

        <div>

            <span class="admin-page-eyebrow">

                {{ __('admin.home.overview') }}

            </span>

            <h1 class="admin-page-title">

                {{ __('admin.home.welcome', [
                    'name' => $primerNombre
                ]) }}

            </h1>

            <p class="admin-page-description">

                {{ __('admin.home.description') }}

            </p>

        </div>

        <div class="admin-page-actions">

            <span class="text-muted small">

                <i class="bi bi-calendar3 me-2" aria-hidden="true"></i>

                {{ now()->locale(app()->getLocale())->isoFormat('LL') }}

            </span>

        </div>

    </div>


    {{-- ======================================================
         INDICADORES PRINCIPALES
         ====================================================== --}}

    <div class="admin-stats-grid">

        @foreach ($indicadores as $indicador)

            <div class="admin-stat-card">

                <div class="admin-stat-icon">

                    <i
                        class="bi {{ $indicador['icon'] }}"
                        aria-hidden="true"
                    ></i>

                </div>

                <div>

                    <p class="admin-stat-label mb-2">

                        {{ __('admin.stats.' . $indicador['label']) }}

                    </p>

                    <p class="admin-stat-value">

                        {{ $indicador['value'] ?? '—' }}

                    </p>

                </div>

                <p class="admin-stat-detail">

                    @if (is_null($indicador['value']))

                        {{ __('admin.stats.not_available') }}

                    @else

                        {{ __('admin.stats.' . $indicador['label'] . '_description') }}

                    @endif

                </p>

            </div>

        @endforeach

    </div>


    {{-- ======================================================
         PRÓXIMOS ENCUENTROS Y ACTIVIDAD RECIENTE
         ====================================================== --}}

    <div class="admin-dashboard-grid mb-4">


        {{-- ==================================================
             PRÓXIMOS ENCUENTROS
             ================================================== --}}

        <section class="admin-card">

            <div class="admin-card-header">

                <div>

                    <h2 class="admin-card-title">

                        {{ __('admin.home.upcoming_classes') }}

                    </h2>

                    <p class="admin-card-subtitle">

                        {{ __('admin.home.upcoming_classes_description') }}

                    </p>

                </div>

                @if (
                    $modulosDisponibles['agenda'] &&
                    \Illuminate\Support\Facades\Route::has('admin.schedule.index')
                )

                    <a
                        href="{{ route('admin.schedule.index') }}"
                        class="btn btn-outline-primary btn-sm"
                    >

                        <i
                            class="bi bi-calendar3 me-1"
                            aria-hidden="true"
                        ></i>

                        {{ __('admin.home.view_schedule') }}

                    </a>

                @endif

            </div>


            <div class="admin-card-body">

                @if (!$modulosDisponibles['clases'])

                    {{-- Módulo todavía no implementado --}}

                    <div class="admin-empty-state">

                        <div class="admin-empty-icon">

                            <i
                                class="bi bi-calendar-event"
                                aria-hidden="true"
                            ></i>

                        </div>

                        <h3 class="admin-empty-title">

                            {{ __('admin.empty.module_pending') }}

                        </h3>

                        <p class="admin-empty-description">

                            {{ __('admin.empty.module_pending_description') }}

                        </p>

                    </div>

                @elseif ($proximosEncuentros->isEmpty())

                    {{-- Módulo disponible, sin registros --}}

                    <div class="admin-empty-state">

                        <div class="admin-empty-icon">

                            <i
                                class="bi bi-calendar-x"
                                aria-hidden="true"
                            ></i>

                        </div>

                        <h3 class="admin-empty-title">

                            {{ __('admin.empty.no_classes') }}

                        </h3>

                        <p class="admin-empty-description">

                            {{ __('admin.empty.no_classes_description') }}

                        </p>

                    </div>

                @else

                    {{--
                        Aquí se incorporará el listado de encuentros
                        cuando desarrollemos el módulo de clases.
                    --}}

                @endif

            </div>

        </section>


        {{-- ==================================================
             ACTIVIDAD RECIENTE
             ================================================== --}}

        <section class="admin-card">

            <div class="admin-card-header">

                <div>

                    <h2 class="admin-card-title">

                        {{ __('admin.home.recent_activity') }}

                    </h2>

                    <p class="admin-card-subtitle">

                        {{ __('admin.home.recent_activity_description') }}

                    </p>

                </div>

            </div>


            <div class="admin-card-body">

                @if (!$modulosDisponibles['actividad'])

                    {{-- Módulo todavía no implementado --}}

                    <div class="admin-empty-state">

                        <div class="admin-empty-icon">

                            <i
                                class="bi bi-clock-history"
                                aria-hidden="true"
                            ></i>

                        </div>

                        <h3 class="admin-empty-title">

                            {{ __('admin.empty.module_pending') }}

                        </h3>

                        <p class="admin-empty-description">

                            {{ __('admin.empty.module_pending_description') }}

                        </p>

                    </div>

                @elseif ($actividadReciente->isEmpty())

                    {{-- Módulo disponible, sin registros --}}

                    <div class="admin-empty-state">

                        <div class="admin-empty-icon">

                            <i
                                class="bi bi-activity"
                                aria-hidden="true"
                            ></i>

                        </div>

                        <h3 class="admin-empty-title">

                            {{ __('admin.empty.no_activity') }}

                        </h3>

                        <p class="admin-empty-description">

                            {{ __('admin.empty.no_activity_description') }}

                        </p>

                    </div>

                @else

                    {{--
                        Aquí se incorporará el listado de movimientos
                        cuando implementemos el registro de actividad.
                    --}}

                @endif

            </div>

        </section>

    </div>


    {{-- ======================================================
         ACCESOS RÁPIDOS
         ====================================================== --}}

    <section class="admin-card">

        <div class="admin-card-header">

            <h2 class="admin-card-title">

                {{ __('admin.home.quick_actions') }}

            </h2>

        </div>

        <div class="admin-card-body">

            <div class="d-flex flex-wrap gap-3">


                {{-- Estudiantes --}}

                @if (\Illuminate\Support\Facades\Route::has('admin.students.index'))

                    <a
                        href="{{ route('admin.students.index') }}"
                        class="btn btn-outline-primary"
                    >

                        <i class="bi bi-people me-2" aria-hidden="true"></i>

                        {{ __('admin.menu.students') }}

                    </a>

                @else

                    <button
                        type="button"
                        class="btn btn-outline-primary"
                        disabled
                    >

                        <i class="bi bi-people me-2" aria-hidden="true"></i>

                        {{ __('admin.menu.students') }}

                    </button>

                @endif


                {{-- Profesores --}}

                @if (\Illuminate\Support\Facades\Route::has('admin.teachers.index'))

                    <a
                        href="{{ route('admin.teachers.index') }}"
                        class="btn btn-outline-primary"
                    >

                        <i class="bi bi-person-video3 me-2" aria-hidden="true"></i>

                        {{ __('admin.menu.teachers') }}

                    </a>

                @else

                    <button
                        type="button"
                        class="btn btn-outline-primary"
                        disabled
                    >

                        <i class="bi bi-person-video3 me-2" aria-hidden="true"></i>

                        {{ __('admin.menu.teachers') }}

                    </button>

                @endif


                {{-- Agenda --}}

                @if (\Illuminate\Support\Facades\Route::has('admin.schedule.index'))

                    <a
                        href="{{ route('admin.schedule.index') }}"
                        class="btn btn-outline-primary"
                    >

                        <i class="bi bi-calendar3 me-2" aria-hidden="true"></i>

                        {{ __('admin.menu.schedule') }}

                    </a>

                @else

                    <button
                        type="button"
                        class="btn btn-outline-primary"
                        disabled
                    >

                        <i class="bi bi-calendar3 me-2" aria-hidden="true"></i>

                        {{ __('admin.menu.schedule') }}

                    </button>

                @endif


                {{-- Sitio web público --}}

                <a
                    href="{{ route('home') }}"
                    class="btn btn-fc-oliva"
                >

                    <i class="bi bi-globe me-2" aria-hidden="true"></i>

                    {{ __('admin.menu.website') }}

                </a>

            </div>

        </div>

    </section>

@endsection