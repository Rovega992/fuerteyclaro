@extends('layouts.estudiante')

@section('title', __('estudiante.home.title'))

@section('page_title', __('estudiante.home.title'))

@section('content')

    @php

        /*
        |--------------------------------------------------------------------------
        | Indicadores del dashboard
        |--------------------------------------------------------------------------
        */

        $indicadores = [

            [
                'titulo' => 'estudiante.stats.available_credits',
                'descripcion' => 'estudiante.stats.available_credits_description',
                'valor' => $estadisticas['creditos_disponibles'],
                'icono' => 'bi-wallet2',
                'estilo' => 'estudiante-stat-icon--oliva',
            ],

            [
                'titulo' => 'estudiante.stats.upcoming_classes',
                'descripcion' => 'estudiante.stats.upcoming_classes_description',
                'valor' => $estadisticas['proximas_clases'],
                'icono' => 'bi-calendar-check',
                'estilo' => '',
            ],

            [
                'titulo' => 'estudiante.stats.completed_classes',
                'descripcion' => 'estudiante.stats.completed_classes_description',
                'valor' => $estadisticas['clases_realizadas'],
                'icono' => 'bi-book',
                'estilo' => 'estudiante-stat-icon--arena',
            ],

            [
                'titulo' => 'estudiante.stats.completed_purchases',
                'descripcion' => 'estudiante.stats.completed_purchases_description',
                'valor' => $estadisticas['compras_realizadas'],
                'icono' => 'bi-receipt',
                'estilo' => 'estudiante-stat-icon--oliva',
            ],

        ];


        /*
        |--------------------------------------------------------------------------
        | Accesos rápidos
        |--------------------------------------------------------------------------
        */

        $accesosRapidos = [

            [
                'titulo' => 'estudiante.quick_actions.bookings.title',
                'descripcion' => 'estudiante.quick_actions.bookings.description',
                'icono' => 'bi-calendar-check',
                'ruta' => 'estudiante.bookings.index',
                'disponible' => $modulosDisponibles['reservas'],
            ],

            [
                'titulo' => 'estudiante.quick_actions.credits.title',
                'descripcion' => 'estudiante.quick_actions.credits.description',
                'icono' => 'bi-wallet2',
                'ruta' => 'estudiante.credits.index',
                'disponible' => $modulosDisponibles['creditos'],
            ],

            [
                'titulo' => 'estudiante.quick_actions.payments.title',
                'descripcion' => 'estudiante.quick_actions.payments.description',
                'icono' => 'bi-receipt',
                'ruta' => 'estudiante.payments.index',
                'disponible' => $modulosDisponibles['pagos'],
            ],

            [
                'titulo' => 'estudiante.quick_actions.profile.title',
                'descripcion' => 'estudiante.quick_actions.profile.description',
                'icono' => 'bi-person-circle',
                'ruta' => 'estudiante.profile.edit',
                'disponible' => $modulosDisponibles['perfil'],
            ],

        ];

    @endphp


    {{-- ======================================================
         01. ENCABEZADO Y BIENVENIDA
         ====================================================== --}}

    <div class="estudiante-page-header">

        <div>

            <span class="estudiante-page-eyebrow">

                {{ __('estudiante.home.eyebrow') }}

            </span>

            <h1 class="estudiante-page-title">

                {{ __('estudiante.home.welcome', ['name' => $nombre]) }}

            </h1>

            <p class="estudiante-page-description">

                {{ __('estudiante.home.description') }}

            </p>

        </div>


        {{-- Fecha actual según la zona horaria del estudiante --}}

        <div class="estudiante-page-actions">

            <div class="d-flex align-items-center gap-2 text-muted small">

                <i
                    class="bi bi-calendar3"
                    aria-hidden="true"
                ></i>

                <time datetime="{{ $fechaActual->toDateString() }}">

                    {{ $fechaActual->isoFormat('LL') }}

                </time>

            </div>

        </div>

    </div>


    {{-- ======================================================
         02. ESTADO DEL PERFIL
         ====================================================== --}}

    @unless ($perfilActivo)

        <div
            class="alert alert-warning d-flex align-items-start gap-2 mb-4"
            role="alert"
        >

            <i
                class="bi bi-exclamation-triangle-fill flex-shrink-0"
                aria-hidden="true"
            ></i>

            <div>

                {{ __('estudiante.purchase.profile_inactive') }}

            </div>

        </div>

    @endunless


    {{-- ======================================================
         03. INDICADORES DE ACTIVIDAD
         ====================================================== --}}

    <section aria-label="{{ __('estudiante.home.overview') }}">

        <div class="estudiante-stats-grid">

            @foreach ($indicadores as $indicador)

                <article class="estudiante-stat-card">

                    <div
                        class="estudiante-stat-icon {{ $indicador['estilo'] }}"
                        aria-hidden="true"
                    >

                        <i class="bi {{ $indicador['icono'] }}"></i>

                    </div>


                    {{-- Valor del indicador --}}

                    <div class="estudiante-stat-value">

                        {{ $indicador['valor'] ?? '—' }}

                    </div>


                    {{-- Nombre del indicador --}}

                    <div class="estudiante-stat-label">

                        {{ __($indicador['titulo']) }}

                    </div>


                    {{-- Descripción o estado pendiente --}}

                    <div class="estudiante-stat-detail">

                        @if (is_null($indicador['valor']))

                            {{ __('estudiante.stats.not_available') }}

                        @else

                            {{ __($indicador['descripcion']) }}

                        @endif

                    </div>

                </article>

            @endforeach

        </div>

    </section>


    {{-- ======================================================
         04. CONTENIDO PRINCIPAL DEL DASHBOARD
         ====================================================== --}}

    <div class="estudiante-dashboard-grid">


        {{-- ==================================================
             COLUMNA IZQUIERDA
             ================================================== --}}

        <div class="estudiante-dashboard-column">


            {{-- ==============================================
                 05. PRÓXIMO ENCUENTRO
                 ============================================== --}}

            <section
                class="estudiante-card"
                aria-labelledby="estudianteNextClassTitle"
            >

                <div class="estudiante-card-header">

                    <div>

                        <h2
                            id="estudianteNextClassTitle"
                            class="estudiante-card-title"
                        >

                            {{ __('estudiante.home.next_class') }}

                        </h2>

                        <p class="estudiante-card-subtitle">

                            {{ __('estudiante.home.next_class_description') }}

                        </p>

                    </div>


                    @if ($modulosDisponibles['reservas'])

                        <a
                            href="{{ route('estudiante.bookings.index') }}"
                            class="btn btn-outline-primary btn-sm"
                        >

                            {{ __('estudiante.home.view_bookings') }}

                        </a>

                    @endif

                </div>


                <div class="estudiante-card-body">

                    @if (!$modulosDisponibles['reservas'])

                        {{-- Módulo pendiente de implementación --}}

                        <div class="estudiante-empty-state">

                            <div
                                class="estudiante-empty-icon"
                                aria-hidden="true"
                            >

                                <i class="bi bi-calendar-event"></i>

                            </div>

                            <h3 class="estudiante-empty-title">

                                {{ __('estudiante.empty.module_pending') }}

                            </h3>

                            <p class="estudiante-empty-description">

                                {{ __('estudiante.empty.module_pending_description') }}

                            </p>

                        </div>

                    @elseif (is_null($proximoEncuentro))

                        {{-- Estudiante sin reservas --}}

                        <div class="estudiante-empty-state">

                            <div
                                class="estudiante-empty-icon"
                                aria-hidden="true"
                            >

                                <i class="bi bi-calendar-event"></i>

                            </div>

                            <h3 class="estudiante-empty-title">

                                {{ __('estudiante.bookings.no_bookings') }}

                            </h3>

                            <p class="estudiante-empty-description">

                                {{ __('estudiante.bookings.no_bookings_description') }}

                            </p>

                            @if ($modulosDisponibles['agenda'])

                                <a
                                    href="{{ route('estudiante.schedule.index') }}"
                                    class="btn btn-outline-primary"
                                >

                                    <i
                                        class="bi bi-calendar3 me-1"
                                        aria-hidden="true"
                                    ></i>

                                    {{ __('estudiante.home.view_schedule') }}

                                </a>

                            @elseif ($catalogoDisponible)

                                <a
                                    href="{{ route('estudiante.catalog.index') }}"
                                    class="btn btn-outline-primary"
                                >

                                    {{ __('estudiante.purchase.action') }}

                                </a>

                            @endif

                        </div>

                    @else

                        {{-- Los detalles se incorporarán con el módulo de reservas --}}

                        <div class="d-flex align-items-center gap-3">

                            <div
                                class="estudiante-stat-icon estudiante-stat-icon--oliva mb-0"
                                aria-hidden="true"
                            >

                                <i class="bi bi-calendar-check"></i>

                            </div>

                            <div class="flex-grow-1">

                                <div class="fw-semibold">

                                    {{ __('estudiante.status.confirmed') }}

                                </div>

                                <a
                                    href="{{ route('estudiante.bookings.index') }}"
                                    class="small"
                                >

                                    {{ __('estudiante.home.view_bookings') }}

                                </a>

                            </div>

                        </div>

                    @endif

                </div>

            </section>


            {{-- ==============================================
                 06. ACTIVIDAD RECIENTE
                 ============================================== --}}

            <section
                class="estudiante-card"
                aria-labelledby="estudianteRecentActivityTitle"
            >

                <div class="estudiante-card-header">

                    <div>

                        <h2
                            id="estudianteRecentActivityTitle"
                            class="estudiante-card-title"
                        >

                            {{ __('estudiante.home.recent_activity') }}

                        </h2>

                        <p class="estudiante-card-subtitle">

                            {{ __('estudiante.home.recent_activity_description') }}

                        </p>

                    </div>

                </div>


                <div class="estudiante-card-body">

                    @if (
                        !$modulosDisponibles['pagos']
                        && !$modulosDisponibles['reservas']
                        && !$modulosDisponibles['creditos']
                        && !$modulosDisponibles['clases']
                    )

                        <div class="estudiante-empty-state">

                            <div
                                class="estudiante-empty-icon"
                                aria-hidden="true"
                            >

                                <i class="bi bi-clock-history"></i>

                            </div>

                            <h3 class="estudiante-empty-title">

                                {{ __('estudiante.empty.module_pending') }}

                            </h3>

                            <p class="estudiante-empty-description">

                                {{ __('estudiante.empty.module_pending_description') }}

                            </p>

                        </div>

                    @elseif ($actividadReciente->isEmpty())

                        <div class="estudiante-empty-state">

                            <div
                                class="estudiante-empty-icon"
                                aria-hidden="true"
                            >

                                <i class="bi bi-clock-history"></i>

                            </div>

                            <h3 class="estudiante-empty-title">

                                {{ __('estudiante.empty.no_activity') }}

                            </h3>

                            <p class="estudiante-empty-description">

                                {{ __('estudiante.empty.no_activity_description') }}

                            </p>

                        </div>

                    @else

                        {{-- La estructura definitiva de los movimientos
                             se incorporará con los módulos correspondientes. --}}

                        <div class="d-flex flex-column gap-3">

                            @foreach ($actividadReciente as $actividad)

                                <div class="d-flex align-items-center gap-3 border-bottom pb-3">

                                    <div
                                        class="estudiante-stat-icon mb-0"
                                        aria-hidden="true"
                                    >

                                        <i class="bi bi-clock-history"></i>

                                    </div>

                                    <div class="flex-grow-1">

                                        <div class="fw-semibold">

                                            {{ data_get($actividad, 'titulo', '') }}

                                        </div>

                                        <div class="small text-muted">

                                            {{ data_get($actividad, 'descripcion', '') }}

                                        </div>

                                    </div>

                                    <span class="small text-muted">

                                        {{ data_get($actividad, 'fecha', '') }}

                                    </span>

                                </div>

                            @endforeach

                        </div>

                    @endif

                </div>

            </section>

        </div>


        {{-- ==================================================
             COLUMNA DERECHA
             ================================================== --}}

        <div class="estudiante-dashboard-column">


            {{-- ==============================================
                 07. CONTRATACIÓN DE CLASES
                 ============================================== --}}

            <section
                class="estudiante-purchase-card"
                aria-labelledby="estudiantePurchaseTitle"
            >

                <span class="estudiante-purchase-eyebrow">

                    {{ __('estudiante.purchase.eyebrow') }}

                </span>


                <h2
                    id="estudiantePurchaseTitle"
                    class="estudiante-purchase-title"
                >

                    {{ __('estudiante.purchase.title') }}

                </h2>


                <p class="estudiante-purchase-description">

                    {{ __('estudiante.purchase.description') }}

                </p>


                {{-- Acceso al catálogo de servicios --}}

                @if ($catalogoDisponible)

                    <a
                        href="{{ route('estudiante.catalog.index') }}"
                        class="estudiante-purchase-button"
                    >

                        {{ __('estudiante.purchase.action') }}

                        <i
                            class="bi bi-arrow-right"
                            aria-hidden="true"
                        ></i>

                    </a>

                @else

                    <button
                        type="button"
                        class="estudiante-purchase-button"
                        disabled
                    >

                        {{ __('estudiante.purchase.action') }}

                        <i
                            class="bi bi-arrow-right"
                            aria-hidden="true"
                        ></i>

                    </button>

                @endif


                {{-- Estado de habilitación para contratar --}}

                @if ($motivoCompraNoDisponible)

                    <p class="estudiante-purchase-note">

                        <i
                            class="bi bi-info-circle flex-shrink-0"
                            aria-hidden="true"
                        ></i>

                        <span>

                            {{ __($motivoCompraNoDisponible) }}

                        </span>

                    </p>

                @endif

            </section>


            {{-- ==============================================
                 08. ACCESOS RÁPIDOS
                 ============================================== --}}

            <section
                class="estudiante-card"
                aria-labelledby="estudianteQuickActionsTitle"
            >

                <div class="estudiante-card-header">

                    <h2
                        id="estudianteQuickActionsTitle"
                        class="estudiante-card-title"
                    >

                        {{ __('estudiante.home.quick_actions') }}

                    </h2>

                </div>


                <div class="estudiante-card-body">

                    <div class="estudiante-quick-actions">

                        @foreach ($accesosRapidos as $acceso)

                            @if ($acceso['disponible'])

                                <a
                                    href="{{ route($acceso['ruta']) }}"
                                    class="estudiante-quick-action"
                                >

                                    <span
                                        class="estudiante-quick-action-icon"
                                        aria-hidden="true"
                                    >

                                        <i class="bi {{ $acceso['icono'] }}"></i>

                                    </span>

                                    <span class="estudiante-quick-action-content">

                                        <span class="estudiante-quick-action-title">

                                            {{ __($acceso['titulo']) }}

                                        </span>

                                        <span class="estudiante-quick-action-description">

                                            {{ __($acceso['descripcion']) }}

                                        </span>

                                    </span>

                                    <i
                                        class="bi bi-chevron-right estudiante-quick-action-arrow"
                                        aria-hidden="true"
                                    ></i>

                                </a>

                            @else

                                <button
                                    type="button"
                                    class="estudiante-quick-action"
                                    disabled
                                >

                                    <span
                                        class="estudiante-quick-action-icon"
                                        aria-hidden="true"
                                    >

                                        <i class="bi {{ $acceso['icono'] }}"></i>

                                    </span>

                                    <span class="estudiante-quick-action-content">

                                        <span class="estudiante-quick-action-title">

                                            {{ __($acceso['titulo']) }}

                                        </span>

                                        <span class="estudiante-quick-action-description">

                                            {{ __('estudiante.navigation.coming_soon') }}

                                        </span>

                                    </span>

                                    <i
                                        class="bi bi-lock estudiante-quick-action-arrow"
                                        aria-hidden="true"
                                    ></i>

                                </button>

                            @endif

                        @endforeach

                    </div>

                </div>

            </section>


        </div>

    </div>

@endsection
