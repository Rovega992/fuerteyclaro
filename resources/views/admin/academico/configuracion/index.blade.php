@extends('layouts.admin')

@section('title', 'Configuración académica')

@section('topbar-title', 'Configuración académica')

@section('content')

    @php

        /*
        |--------------------------------------------------------------------------
        | Organización de los parámetros académicos
        |--------------------------------------------------------------------------
        */

        $secciones = [
            [
                'titulo' => 'Duración de los encuentros',
                'descripcion' => 'Duración de las clases y descansos entre encuentros.',
                'icono' => 'bi-clock',
                'campos' => [
                    [
                        'nombre' => 'duracion_individual_minutos',
                        'label' => 'Duración individual',
                        'unidad' => 'minutos',
                        'min' => 15,
                        'max' => 240,
                        'ayuda' => 'Duración de cada encuentro individual.',
                    ],
                    [
                        'nombre' => 'duracion_grupal_minutos',
                        'label' => 'Duración grupal',
                        'unidad' => 'minutos',
                        'min' => 15,
                        'max' => 240,
                        'ayuda' => 'Duración de cada encuentro grupal.',
                    ],
                    [
                        'nombre' => 'descanso_minutos',
                        'label' => 'Descanso entre encuentros',
                        'unidad' => 'minutos',
                        'min' => 0,
                        'max' => 120,
                        'ayuda' => 'Intervalo de descanso entre clases consecutivas.',
                    ],
                ],
            ],
            [
                'titulo' => 'Grupos y membresías',
                'descripcion' => 'Capacidad de los grupos y condiciones de permanencia.',
                'icono' => 'bi-people',
                'campos' => [
                    [
                        'nombre' => 'cupo_minimo_grupal',
                        'label' => 'Cupo mínimo',
                        'unidad' => 'estudiantes',
                        'min' => 1,
                        'max' => 100,
                        'ayuda' => 'Cantidad mínima de estudiantes por defecto.',
                    ],
                    [
                        'nombre' => 'cupo_maximo_grupal',
                        'label' => 'Cupo máximo',
                        'unidad' => 'estudiantes',
                        'min' => 1,
                        'max' => 100,
                        'ayuda' => 'Capacidad máxima de los grupos por defecto.',
                    ],
                    [
                        'nombre' => 'periodo_gracia_dias',
                        'label' => 'Período de gracia',
                        'unidad' => 'días',
                        'min' => 0,
                        'max' => 90,
                        'ayuda' => 'Tiempo durante el cual se conserva el lugar del estudiante tras vencer su membresía.',
                    ],
                ],
            ],
            [
                'titulo' => 'Reservas y reprogramaciones',
                'descripcion' => 'Condiciones aplicables a los encuentros individuales.',
                'icono' => 'bi-calendar-check',
                'campos' => [
                    [
                        'nombre' => 'reserva_anticipacion_maxima_dias',
                        'label' => 'Anticipación máxima de reserva',
                        'unidad' => 'días',
                        'min' => 1,
                        'max' => 365,
                        'ayuda' => 'Cantidad máxima de días hacia adelante para reservar un encuentro.',
                    ],
                    [
                        'nombre' => 'cancelacion_anticipacion_horas',
                        'label' => 'Anticipación mínima',
                        'unidad' => 'horas',
                        'min' => 0,
                        'max' => 720,
                        'ayuda' => 'Anticipación requerida para cancelar con posibilidad de restitución o reprogramar un encuentro.',
                    ],
                    [
                        'nombre' => 'reprogramacion_estudiante_maxima',
                        'label' => 'Reprogramaciones permitidas',
                        'unidad' => 'por crédito',
                        'min' => 0,
                        'max' => 100,
                        'ayuda' => 'Cantidad máxima de reprogramaciones solicitadas por el estudiante.',
                    ],
                ],
            ],
            [
                'titulo' => 'Restitución de créditos',
                'descripcion' => 'Condiciones para recuperar créditos de encuentros individuales.',
                'icono' => 'bi-arrow-counterclockwise',
                'campos' => [
                    [
                        'nombre' => 'restitucion_estudiante_dias',
                        'label' => 'Restitución por cancelación del estudiante',
                        'unidad' => 'días',
                        'min' => 1,
                        'max' => 365,
                        'ayuda' => 'Vigencia mínima del crédito restituido por una cancelación en término.',
                    ],
                    [
                        'nombre' => 'restitucion_profesora_dias',
                        'label' => 'Restitución por parte de la profesora',
                        'unidad' => 'días',
                        'min' => 1,
                        'max' => 365,
                        'ayuda' => 'Vigencia mínima del crédito cuando la profesora cancela o no puede dictar el encuentro.',
                    ],
                    [
                        'nombre' => 'restitucion_excepcional_dias',
                        'label' => 'Restitución excepcional',
                        'unidad' => 'días',
                        'min' => 1,
                        'max' => 365,
                        'ayuda' => 'Vigencia mínima del crédito restituido por una ausencia justificada del estudiante.',
                    ],
                    [
                        'nombre' => 'restitucion_estudiante_maxima',
                        'label' => 'Restituciones permitidas',
                        'unidad' => 'por crédito',
                        'min' => 0,
                        'max' => 100,
                        'ayuda' => 'Cantidad máxima de restituciones por cancelaciones del estudiante.',
                    ],
                ],
            ],
        ];

    @endphp


    {{-- ======================================================
         ENCABEZADO
         ====================================================== --}}

    <div class="admin-page-header">

        <div>

            <span class="admin-page-eyebrow">

                Gestión académica

            </span>

            <h1 class="admin-page-title">

                Configuración académica

            </h1>

            <p class="admin-page-description">

                Administrá los parámetros generales de funcionamiento
                de los encuentros, grupos, reservas y créditos.

            </p>

        </div>

        <div class="admin-page-actions">

            <a href="{{ route('admin.academico.index') }}"
               class="btn btn-outline-secondary">

                <i class="bi bi-arrow-left me-2"></i>

                Volver

            </a>

        </div>

    </div>


    {{-- ======================================================
         MENSAJES
         ====================================================== --}}


    @if ($errors->any())

        <div class="alert alert-danger mb-4">

            <div class="fw-semibold mb-2">

                <i class="bi bi-exclamation-triangle me-2"></i>

                Revisá los datos ingresados.

            </div>

            <ul class="mb-0 small">

                @foreach ($errors->all() as $error)

                    <li>{{ $error }}</li>

                @endforeach

            </ul>

        </div>

    @endif


    {{-- ======================================================
         FORMULARIO
         ====================================================== --}}

    <form method="POST"
          action="{{ route('admin.academico.configuracion.update') }}">

        @csrf

        @method('PUT')


        {{-- ==================================================
             PARÁMETROS ACADÉMICOS
             ================================================== --}}

        @foreach ($secciones as $seccion)

            <section class="card mb-4">

                <div class="card-header bg-transparent py-3">

                    <h2 class="h5 mb-1">

                        <i class="bi {{ $seccion['icono'] }} me-2"
                           style="color: var(--fc-terracota);">
                        </i>

                        {{ $seccion['titulo'] }}

                    </h2>

                    <p class="small text-muted mb-0">

                        {{ $seccion['descripcion'] }}

                    </p>

                </div>

                <div class="card-body">

                    <div class="row g-4">

                        @foreach ($seccion['campos'] as $campo)

                            <div class="col-12 col-md-6 col-xl-4">

                                <label for="{{ $campo['nombre'] }}"
                                       class="form-label fw-semibold">

                                    {{ $campo['label'] }}

                                </label>

                                <div class="input-group">

                                    <input
                                        type="number"
                                        name="{{ $campo['nombre'] }}"
                                        id="{{ $campo['nombre'] }}"
                                        class="form-control @error($campo['nombre']) is-invalid @enderror"
                                        value="{{ old($campo['nombre'], $configuracion->{$campo['nombre']}) }}"
                                        min="{{ $campo['min'] }}"
                                        max="{{ $campo['max'] }}"
                                        step="1"
                                        required
                                    >

                                    <span class="input-group-text">

                                        {{ $campo['unidad'] }}

                                    </span>

                                    @error($campo['nombre'])

                                        <div class="invalid-feedback">

                                            {{ $message }}

                                        </div>

                                    @enderror

                                </div>

                                <div class="form-text">

                                    {{ $campo['ayuda'] }}

                                </div>

                            </div>

                        @endforeach

                    </div>

                </div>

            </section>

        @endforeach


        {{-- ==================================================
             ZONA HORARIA
             ================================================== --}}

        <section class="card mb-4">

            <div class="card-header bg-transparent py-3">

                <h2 class="h5 mb-1">

                    <i class="bi bi-globe-americas me-2"
                       style="color: var(--fc-terracota);">
                    </i>

                    Zona horaria académica

                </h2>

                <p class="small text-muted mb-0">

                    Referencia horaria para la organización
                    de la agenda académica.

                </p>

            </div>

            <div class="card-body">

                <div class="row g-3">

                    <div class="col-12 col-lg-8">

                        <label for="zona_horaria"
                               class="form-label fw-semibold">

                            Zona horaria

                        </label>

                        <select
                            name="zona_horaria"
                            id="zona_horaria"
                            class="form-select @error('zona_horaria') is-invalid @enderror"
                            required
                        >

                            @foreach ($zonasHorarias as $zona)

                                <option
                                    value="{{ $zona }}"
                                    @selected(old('zona_horaria', $configuracion->zona_horaria) === $zona)
                                >

                                    {{ $zona }}

                                </option>

                            @endforeach

                        </select>

                        @error('zona_horaria')

                            <div class="invalid-feedback">

                                {{ $message }}

                            </div>

                        @enderror

                        <div class="form-text">

                            Zona horaria utilizada para interpretar
                            los horarios de la agenda.

                        </div>

                    </div>

                    <div class="col-12 col-lg-4">

                        <div class="border rounded-3 p-3 h-100">

                            <div class="small text-muted mb-1">

                                Hora académica actual

                            </div>

                            <div class="fs-4 fw-semibold"
                                 style="color: var(--fc-cafe);">

                                {{ now($configuracion->zona_horaria)->format('H:i') }}

                            </div>

                            <div class="small text-muted">

                                {{ now($configuracion->zona_horaria)->format('d/m/Y') }}

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </section>


        {{-- ==================================================
             INFORMACIÓN GENERAL
             ================================================== --}}

        <div class="alert alert-light border mb-4">

            <div class="d-flex align-items-start gap-3">

                <i class="bi bi-info-circle fs-5"></i>

                <div>

                    <strong>Aplicación de los parámetros</strong>

                    <p class="small mb-0 mt-1">

                        Los cambios se aplicarán a las operaciones
                        posteriores del sistema según las reglas
                        académicas correspondientes.

                        La modificación de estos parámetros no
                        reprograma automáticamente los encuentros
                        existentes ni modifica los cupos de los
                        grupos ya registrados.

                    </p>

                </div>

            </div>

        </div>


        {{-- ==================================================
             ACCIONES
             ================================================== --}}

        <div class="card">

            <div class="card-body">

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">

                    <a href="{{ route('admin.academico.index') }}"
                       class="btn btn-outline-secondary">

                        <i class="bi bi-arrow-left me-2"></i>

                        Cancelar

                    </a>

                    <button type="submit"
                            class="btn btn-primary">

                        <i class="bi bi-check-lg me-2"></i>

                        Guardar configuración

                    </button>

                </div>

            </div>

        </div>

    </form>


    {{-- ======================================================
         ÚLTIMA ACTUALIZACIÓN
         ====================================================== --}}

    <div class="small text-muted mt-4 mb-3">

        <i class="bi bi-clock-history me-1"></i>

        Última actualización:

        {{ $configuracion->updated_at?->format('d/m/Y H:i') ?? '—' }}

    </div>

@endsection