@extends('layouts.admin')

@section('title', __('admin.menu.academic_management'))

@section('topbar-title', __('admin.menu.academic_management'))

@section('content')

    @php

        /*
        |--------------------------------------------------------------------------
        | Módulos de gestión académica
        |--------------------------------------------------------------------------
        */

        $modulos = [
            [
                'titulo' => 'Agenda',
                'descripcion' => 'Consultá el calendario de encuentros individuales y grupales.',
                'icono' => 'bi-calendar3',
                'ruta' => 'admin.schedule.index',
            ],
            [
                'titulo' => 'Grupos',
                'descripcion' => 'Administrá los grupos, sus horarios e integrantes.',
                'icono' => 'bi-people',
                'ruta' => 'admin.academico.grupos.index',
            ],
            [
                'titulo' => 'Estudiantes',
                'descripcion' => 'Consultá estudiantes, membresías y créditos disponibles.',
                'icono' => 'bi-person-vcard',
                'ruta' => 'admin.students.index',
            ],
            [
                'titulo' => 'Disponibilidades',
                'descripcion' => 'Configurá los horarios semanales para los encuentros.',
                'icono' => 'bi-clock',
                'ruta' => 'admin.academico.disponibilidades.index',
            ],
            [
                'titulo' => 'Bloqueos de agenda',
                'descripcion' => 'Registrá fechas y horarios no disponibles.',
                'icono' => 'bi-calendar-x',
                'ruta' => 'admin.academico.bloqueos.index',
            ],
            [
                'titulo' => 'Finalizaciones',
                'descripcion' => 'Registrá asistencias y resultados de los encuentros.',
                'icono' => 'bi-clipboard-check',
                'ruta' => 'admin.academico.finalizaciones.index',
            ],
            [
                'titulo' => 'Recuperatorios',
                'descripcion' => 'Programá la recuperación de encuentros grupales.',
                'icono' => 'bi-calendar-plus',
                'ruta' => 'admin.academico.recuperatorios.index',
            ],
            [
                'titulo' => 'Configuración académica',
                'descripcion' => 'Administrá los parámetros generales de funcionamiento.',
                'icono' => 'bi-gear',
                'ruta' => 'admin.academico.configuracion.index',
            ],
        ];

    @endphp


    {{-- ======================================================
         ENCABEZADO PRINCIPAL
         ====================================================== --}}

    <div class="admin-page-header">

        <div>

            <span class="admin-page-eyebrow">

                Fuerte y Claro

            </span>

            <h1 class="admin-page-title">

                Gestión académica

            </h1>

            <p class="admin-page-description">

                Administrá los encuentros, estudiantes y recursos
                académicos desde un mismo lugar.

            </p>

        </div>

        <div class="admin-page-actions">

            <a href="{{ route('admin.dashboard') }}"
               class="btn btn-outline-secondary">

                <i class="bi bi-arrow-left me-2"
                   aria-hidden="true"></i>

                Volver al inicio

            </a>

        </div>

    </div>


    {{-- ======================================================
         MÓDULOS ACADÉMICOS
         ====================================================== --}}

    <div class="row g-3 mb-4">

        @foreach ($modulos as $modulo)

            @php

                $disponible = \Illuminate\Support\Facades\Route::has(
                    $modulo['ruta']
                );

            @endphp

            <div class="col-12 col-md-6 col-xl-3">

                <div class="card h-100">

                    <div class="card-body d-flex flex-column p-4">

                        {{-- ICONO --}}

                        <div class="fs-2 mb-3"
                             style="color: var(--fc-terracota);">

                            <i class="bi {{ $modulo['icono'] }}"
                               aria-hidden="true"></i>

                        </div>


                        {{-- TÍTULO --}}

                        <h2 class="h5 mb-2">

                            {{ $modulo['titulo'] }}

                        </h2>


                        {{-- DESCRIPCIÓN --}}

                        <p class="small text-muted mb-4">

                            {{ $modulo['descripcion'] }}

                        </p>


                        {{-- ACCESO AL MÓDULO --}}

                        <div class="mt-auto">

                            @if ($disponible)

                                <a href="{{ route($modulo['ruta']) }}"
                                   class="btn btn-outline-primary w-100">

                                    Ingresar

                                    <i class="bi bi-arrow-right ms-2"
                                       aria-hidden="true"></i>

                                </a>

                            @else

                                <button type="button"
                                        class="btn btn-outline-secondary w-100"
                                        disabled>

                                    <i class="bi bi-clock me-2"
                                       aria-hidden="true"></i>

                                    Próximamente

                                </button>

                            @endif

                        </div>

                    </div>

                </div>

            </div>

        @endforeach

    </div>

@endsection