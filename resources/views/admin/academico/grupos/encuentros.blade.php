@extends('layouts.admin')

@section('title', 'Encuentros - ' . $grupo->nombre)

@section('topbar-title', 'Encuentros grupales')

@section('content')

    @php

        $estados = [
            'programado' => [
                'nombre' => 'Programado',
                'clase' => 'bg-primary-subtle text-primary-emphasis',
            ],
            'realizado' => [
                'nombre' => 'Realizado',
                'clase' => 'bg-success-subtle text-success-emphasis',
            ],
            'cancelado' => [
                'nombre' => 'Cancelado',
                'clase' => 'bg-danger-subtle text-danger-emphasis',
            ],
            'reprogramado' => [
                'nombre' => 'Reprogramado',
                'clase' => 'bg-info-subtle text-info-emphasis',
            ],
            'no_realizado' => [
                'nombre' => 'No realizado',
                'clase' => 'bg-warning-subtle text-warning-emphasis',
            ],
        ];

        $zonaHoraria = $grupo->zona_horaria;

        $hoy = \Carbon\CarbonImmutable::now($zonaHoraria)
            ->toDateString();

        $fechaHastaPredeterminada = \Carbon\CarbonImmutable::now($zonaHoraria)
            ->addWeeks($semanasPredeterminadas)
            ->subDay()
            ->toDateString();

        $enCurso = $encuentros
            ->where('estado', 'programado')
            ->filter(fn ($encuentro) =>
                $encuentro->inicio_at->lessThanOrEqualTo($ahora)
                && $encuentro->fin_at->greaterThan($ahora)
            );

        $tarjetas = [
            [
                'titulo' => 'Próximos encuentros',
                'cantidad' => $proximos->count(),
                'icono' => 'bi-calendar-event',
                'color' => '#65866B',
            ],
            [
                'titulo' => 'En curso',
                'cantidad' => $enCurso->count(),
                'icono' => 'bi-camera-video',
                'color' => '#64849A',
            ],
            [
                'titulo' => 'Pendientes de finalización',
                'cantidad' => $pendientes->count(),
                'icono' => 'bi-hourglass-split',
                'color' => '#C69B52',
            ],
            [
                'titulo' => 'Historial',
                'cantidad' => $historial->count(),
                'icono' => 'bi-clock-history',
                'color' => '#704735',
            ],
        ];

        $resultadoGeneracion = session('resultado_generacion');

        $resultadoSincronizacion = session('resultado_sincronizacion');

        $accionesGeneracion = [
            'creado' => [
                'nombre' => 'Creado',
                'clase' => 'bg-success-subtle text-success-emphasis',
            ],
            'existente' => [
                'nombre' => 'Existente',
                'clase' => 'bg-primary-subtle text-primary-emphasis',
            ],
            'omitido' => [
                'nombre' => 'Omitido',
                'clase' => 'bg-warning-subtle text-warning-emphasis',
            ],
            'error' => [
                'nombre' => 'Error',
                'clase' => 'bg-danger-subtle text-danger-emphasis',
            ],
        ];

    @endphp


    {{-- ENCABEZADO --}}

    <div class="admin-page-header">

        <div>

            <span class="admin-page-eyebrow">
                Gestión académica / Grupos
            </span>

            <h1 class="admin-page-title">
                Encuentros grupales
            </h1>

            <p class="admin-page-description">
                {{ $grupo->nombre }}
            </p>

        </div>

        <div class="admin-page-actions">

            <a href="{{ route('admin.academico.grupos.show', $grupo->id) }}"
               class="btn btn-outline-secondary">

                <i class="bi bi-arrow-left me-2"></i>
                Volver al grupo

            </a>

            @if ($grupo->estaActivo())

                <button type="button"
                        class="btn btn-primary"
                        data-bs-toggle="modal"
                        data-bs-target="#modalGenerarEncuentros">

                    <i class="bi bi-calendar-plus me-2"></i>
                    Generar encuentros

                </button>

            @endif

        </div>

    </div>


    {{-- INFORMACIÓN DEL GRUPO --}}

    <div class="card mb-4">

        <div class="card-body p-4">

            <div class="row g-3 align-items-center">

                <div class="col-12 col-md-4">

                    <div class="small text-muted mb-1">
                        Grupo
                    </div>

                    <div class="fs-5 fw-semibold"
                         style="color: var(--fc-cafe);">

                        {{ $grupo->nombre }}

                    </div>

                    <div class="small text-muted">

                        {{ $grupo->nivel_espanol
                            ? strtoupper($grupo->nivel_espanol)
                            : 'Nivel sin definir' }}

                    </div>

                </div>

                <div class="col-12 col-md-4">

                    <div class="small text-muted mb-1">
                        Horario semanal
                    </div>

                    <div class="fw-semibold">

                        {{ ucfirst($grupo->nombreDia()) }}

                        {{ $grupo->horarioFormateado() }}

                    </div>

                    <div class="small text-muted">
                        {{ $zonaHoraria }}
                    </div>

                </div>

                <div class="col-6 col-md-2">

                    <div class="small text-muted mb-1">
                        Estudiantes activos
                    </div>

                    <div class="fs-4 fw-semibold"
                         style="color: #65866B;">

                        {{ $resumen['estudiantes_activos'] }}

                    </div>

                </div>

                <div class="col-6 col-md-2">

                    <div class="small text-muted mb-1">
                        Estado
                    </div>

                    @if ($grupo->estaActivo())

                        <span class="badge bg-success-subtle
                                     text-success-emphasis">
                            Activo
                        </span>

                    @else

                        <span class="badge bg-secondary-subtle
                                     text-secondary-emphasis">

                            {{ ucfirst(str_replace('_', ' ', $grupo->estado)) }}

                        </span>

                    @endif

                </div>

            </div>

        </div>

    </div>


    {{-- TARJETAS DE RESUMEN --}}

    <div class="row g-3 mb-4">

        @foreach ($tarjetas as $tarjeta)

            <div class="col-6 col-xl-3">

                <div class="card h-100">

                    <div class="card-body">

                        <div class="d-flex justify-content-between
                                    align-items-center gap-2 mb-2">

                            <span class="small text-muted">

                                {{ $tarjeta['titulo'] }}

                            </span>

                            <i class="bi {{ $tarjeta['icono'] }} fs-5"
                               style="color: {{ $tarjeta['color'] }};">
                            </i>

                        </div>

                        <div class="fs-2 fw-semibold"
                             style="color: var(--fc-cafe);">

                            {{ $tarjeta['cantidad'] }}

                        </div>

                    </div>

                </div>

            </div>

        @endforeach

    </div>


    {{-- ERRORES DE VALIDACIÓN --}}

    @if ($errors->any())

        <div class="alert alert-danger">

            <div class="fw-semibold mb-2">
                No se pudo completar la operación.
            </div>

            <ul class="mb-0 small">

                @foreach ($errors->all() as $error)

                    <li>{{ $error }}</li>

                @endforeach

            </ul>

        </div>

    @endif


    {{-- RESULTADO DE GENERACIÓN --}}

    @if ($resultadoGeneracion)

        <div class="card mb-4">

            <div class="card-header bg-transparent py-3">

                <div class="d-flex flex-wrap justify-content-between
                            align-items-center gap-2">

                    <div>

                        <h2 class="h5 mb-1">

                            <i class="bi bi-clipboard-check me-2"></i>
                            Resultado de generación

                        </h2>

                        <div class="small text-muted">

                            {{ \Carbon\CarbonImmutable::parse(
                                $resultadoGeneracion['fecha_desde']
                            )->format('d/m/Y') }}

                            al

                            {{ \Carbon\CarbonImmutable::parse(
                                $resultadoGeneracion['fecha_hasta']
                            )->format('d/m/Y') }}

                        </div>

                    </div>

                    <button type="button"
                            class="btn btn-sm btn-outline-secondary"
                            data-bs-toggle="collapse"
                            data-bs-target="#detalleGeneracion"
                            aria-expanded="false"
                            aria-controls="detalleGeneracion">

                        <i class="bi bi-list-ul me-1"></i>
                        Ver detalle

                    </button>

                </div>

            </div>

            <div class="card-body">

                <div class="row g-3 text-center">

                    <div class="col-6 col-md-3">

                        <div class="border rounded p-3 h-100">

                            <div class="fs-3 fw-semibold text-success">

                                {{ $resultadoGeneracion['creados'] }}

                            </div>

                            <div class="small text-muted">
                                Creados
                            </div>

                        </div>

                    </div>

                    <div class="col-6 col-md-3">

                        <div class="border rounded p-3 h-100">

                            <div class="fs-3 fw-semibold"
                                 style="color: var(--fc-cafe);">

                                {{ $resultadoGeneracion['existentes'] }}

                            </div>

                            <div class="small text-muted">
                                Existentes
                            </div>

                        </div>

                    </div>

                    <div class="col-6 col-md-3">

                        <div class="border rounded p-3 h-100">

                            <div class="fs-3 fw-semibold"
                                 style="color: #C69B52;">

                                {{ $resultadoGeneracion['omitidos'] }}

                            </div>

                            <div class="small text-muted">
                                Omitidos
                            </div>

                        </div>

                    </div>

                    <div class="col-6 col-md-3">

                        <div class="border rounded p-3 h-100">

                            <div class="fs-3 fw-semibold text-danger">

                                {{ $resultadoGeneracion['errores'] }}

                            </div>

                            <div class="small text-muted">
                                Errores
                            </div>

                        </div>

                    </div>

                </div>

                <hr>

                <div class="row g-3">

                    <div class="col-12 col-md-4">

                        <span class="small text-muted">
                            Participaciones incorporadas:
                        </span>

                        <strong class="text-success">

                            {{ $resultadoGeneracion['participantes_incorporados'] }}

                        </strong>

                    </div>

                    <div class="col-12 col-md-4">

                        <span class="small text-muted">
                            Participaciones existentes:
                        </span>

                        <strong>

                            {{ $resultadoGeneracion['participantes_existentes'] }}

                        </strong>

                    </div>

                    <div class="col-12 col-md-4">

                        <span class="small text-muted">
                            Participaciones omitidas:
                        </span>

                        <strong>

                            {{ $resultadoGeneracion['participantes_omitidos'] }}

                        </strong>

                    </div>

                </div>

            </div>

            <div class="collapse" id="detalleGeneracion">

                <div class="table-responsive border-top">

                    <table class="table table-sm align-middle mb-0">

                        <thead>

                            <tr>

                                <th class="ps-3">Fecha</th>
                                <th>Resultado</th>
                                <th>Incorporados</th>
                                <th>Existentes</th>
                                <th>Omitidos</th>
                                <th class="pe-3">Motivo</th>

                            </tr>

                        </thead>

                        <tbody>

                            @forelse ($resultadoGeneracion['detalle'] as $detalle)

                                @php

                                    $accion = $accionesGeneracion[$detalle['accion']]
                                        ?? [
                                            'nombre' => $detalle['accion'],
                                            'clase' => 'bg-light text-dark',
                                        ];

                                @endphp

                                <tr>

                                    <td class="ps-3 text-nowrap">

                                        {{ \Carbon\CarbonImmutable::parse(
                                            $detalle['fecha']
                                        )->format('d/m/Y') }}

                                    </td>

                                    <td>

                                        <span class="badge {{ $accion['clase'] }}">

                                            {{ $accion['nombre'] }}

                                        </span>

                                    </td>

                                    <td>

                                        {{ $detalle['participantes']['incorporados'] ?? '—' }}

                                    </td>

                                    <td>

                                        {{ $detalle['participantes']['existentes'] ?? '—' }}

                                    </td>

                                    <td>

                                        {{ $detalle['participantes']['omitidos'] ?? '—' }}

                                    </td>

                                    <td class="small pe-3">

                                        {{ $detalle['motivo'] ?? '—' }}

                                        @if (!empty($detalle['participantes']['detalle']))

                                            @foreach ($detalle['participantes']['detalle'] as $participacion)

                                                @if ($participacion['accion'] === 'omitido')

                                                    <div class="small text-muted">

                                                        Estudiante #{{ $participacion['estudiante_id'] }}:

                                                        {{ $participacion['motivo'] ?? 'Omitido' }}

                                                    </div>

                                                @endif

                                            @endforeach

                                        @endif

                                    </td>

                                </tr>

                            @empty

                                <tr>

                                    <td colspan="6"
                                        class="text-center text-muted py-3">

                                        No hay fechas procesadas.

                                    </td>

                                </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

    @endif


    {{-- RESULTADO DE SINCRONIZACIÓN --}}

    @if ($resultadoSincronizacion)

        <div class="card mb-4">

            <div class="card-header bg-transparent py-3">

                <h2 class="h5 mb-0">

                    <i class="bi bi-arrow-repeat me-2"></i>
                    Resultado de sincronización

                </h2>

            </div>

            <div class="card-body">

                <div class="row g-3">

                    <div class="col-4">

                        <div class="fs-4 fw-semibold text-success">

                            {{ $resultadoSincronizacion['incorporados'] }}

                        </div>

                        <div class="small text-muted">
                            Incorporados
                        </div>

                    </div>

                    <div class="col-4">

                        <div class="fs-4 fw-semibold">

                            {{ $resultadoSincronizacion['existentes'] }}

                        </div>

                        <div class="small text-muted">
                            Existentes
                        </div>

                    </div>

                    <div class="col-4">

                        <div class="fs-4 fw-semibold"
                             style="color: #C69B52;">

                            {{ $resultadoSincronizacion['omitidos'] }}

                        </div>

                        <div class="small text-muted">
                            Omitidos
                        </div>

                    </div>

                </div>

                @if ($resultadoSincronizacion['omitidos'] > 0)

                    <hr>

                    <div class="small fw-semibold mb-2">
                        Motivos de omisión
                    </div>

                    @foreach ($resultadoSincronizacion['detalle'] as $detalle)

                        @if ($detalle['accion'] === 'omitido')

                            <div class="small text-muted mb-1">

                                Estudiante #{{ $detalle['estudiante_id'] }}:

                                {{ $detalle['motivo'] ?? 'Omitido' }}

                            </div>

                        @endif

                    @endforeach

                @endif

            </div>

        </div>

    @endif


    {{-- LISTADO DE ENCUENTROS --}}

    <div class="card mb-4">

        <div class="card-header bg-transparent py-3">

            <h2 class="h5 mb-1">

                <i class="bi bi-calendar-week me-2"></i>
                Encuentros del grupo

            </h2>

            <div class="small text-muted">

                Los horarios se muestran en la zona horaria del grupo.

            </div>

        </div>

        {{-- FILTROS --}}

        <div class="card-body border-bottom">

            <div class="row g-3 align-items-end">

                <div class="col-12 col-md-5">

                    <label for="filtroBusqueda"
                           class="form-label small fw-semibold">

                        Buscar encuentro

                    </label>

                    <div class="input-group">

                        <span class="input-group-text bg-transparent">

                            <i class="bi bi-search"></i>

                        </span>

                        <input type="search"
                               id="filtroBusqueda"
                               class="form-control"
                               placeholder="Título o fecha...">

                    </div>

                </div>

                <div class="col-12 col-md-4">

                    <label for="filtroEstado"
                           class="form-label small fw-semibold">

                        Estado

                    </label>

                    <select id="filtroEstado"
                            class="form-select">

                        <option value="todos">
                            Todos los encuentros
                        </option>

                        <option value="proximo">
                            Próximos encuentros
                        </option>

                        <option value="en_curso">
                            En curso
                        </option>

                        <option value="pendiente">
                            Pendientes de finalización
                        </option>

                        <option value="realizado">
                            Realizados
                        </option>

                        <option value="cancelado">
                            Cancelados
                        </option>

                        <option value="reprogramado">
                            Reprogramados
                        </option>

                        <option value="no_realizado">
                            No realizados
                        </option>

                    </select>

                </div>

                <div class="col-12 col-md-3">

                    <label for="filtroTipo"
                           class="form-label small fw-semibold">

                        Tipo de encuentro

                    </label>

                    <select id="filtroTipo"
                            class="form-select">

                        <option value="todos">Todos</option>

                        <option value="ordinario">Ordinarios</option>

                        <option value="recuperatorio">Recuperatorios</option>

                    </select>

                </div>

            </div>

        </div>


        {{-- TABLA --}}

        <div class="table-responsive">

            <table class="table table-hover align-middle mb-0">

                <thead>

                    <tr>

                        <th class="ps-3">Fecha</th>
                        <th>Horario</th>
                        <th>Encuentro</th>
                        <th class="text-center">Participantes</th>
                        <th>Estado</th>
                        <th class="text-end pe-3">Acciones</th>

                    </tr>

                </thead>

                <tbody id="tablaEncuentros">

                    @forelse ($encuentros as $encuentro)

                        @php

                            $inicio = \Carbon\CarbonImmutable::parse(
                                $encuentro->inicio_at,
                                'UTC'
                            )->setTimezone($zonaHoraria);

                            $fin = \Carbon\CarbonImmutable::parse(
                                $encuentro->fin_at,
                                'UTC'
                            )->setTimezone($zonaHoraria);

                            $estado = $estados[$encuentro->estado]
                                ?? [
                                    'nombre' => $encuentro->estado,
                                    'clase' => 'bg-light text-dark',
                                ];

                            $estadoFiltro = $encuentro->estado;

                            if ($encuentro->estado === 'programado') {

                                if ($encuentro->inicio_at->greaterThan($ahora)) {

                                    $estadoFiltro = 'proximo';

                                } elseif ($encuentro->fin_at->lessThanOrEqualTo($ahora)) {

                                    $estadoFiltro = 'pendiente';

                                    $estado = [
                                        'nombre' => 'Pendiente de finalización',
                                        'clase' => 'bg-warning-subtle text-warning-emphasis',
                                    ];

                                } else {

                                    $estadoFiltro = 'en_curso';

                                    $estado = [
                                        'nombre' => 'En curso',
                                        'clase' => 'bg-info-subtle text-info-emphasis',
                                    ];

                                }

                            }

                            $esRecuperatorio = $encuentro->esRecuperatorio();

                            $puedeSincronizar =
                                $grupo->estaActivo()
                                && !$esRecuperatorio
                                && $estadoFiltro === 'proximo';

                        @endphp

                        <tr data-encuentro
                            data-estado="{{ $estadoFiltro }}"
                            data-tipo="{{ $esRecuperatorio ? 'recuperatorio' : 'ordinario' }}"
                            data-busqueda="{{ $encuentro->titulo }} {{ $inicio->format('d/m/Y') }} {{ $inicio->format('Y-m-d') }}">

                            <td class="ps-3 text-nowrap">

                                <div class="fw-semibold">

                                    {{ $inicio->format('d/m/Y') }}

                                </div>

                                <div class="small text-muted">

                                    {{ ucfirst(
                                        $inicio->locale('es')->translatedFormat('l')
                                    ) }}

                                </div>

                            </td>

                            <td class="text-nowrap">

                                <div class="fw-semibold">

                                    {{ $inicio->format('H:i') }}
                                    –
                                    {{ $fin->format('H:i') }}

                                </div>

                                <div class="small text-muted">

                                    {{ $encuentro->duracion_minutos }} min

                                </div>

                            </td>

                            <td>

                                <a href="{{ route(
                                    'admin.academico.grupos.encuentros.show',
                                    [$grupo->id, $encuentro->id]
                                ) }}"
                                   class="fw-semibold text-decoration-none"
                                   style="color: var(--fc-cafe);">

                                    {{ $encuentro->titulo }}

                                </a>

                                @if ($esRecuperatorio)

                                    <div class="mt-1">

                                        <span class="badge bg-info-subtle
                                                     text-info-emphasis">

                                            Recuperatorio

                                        </span>

                                    </div>

                                @else

                                    <div class="small text-muted">

                                        Encuentro ordinario

                                    </div>

                                @endif

                            </td>

                            <td class="text-center">

                                <span class="badge rounded-pill
                                             bg-light text-dark border">

                                    <i class="bi bi-people me-1"></i>

                                    {{ $encuentro->participantes_confirmados_count }}

                                </span>

                            </td>

                            <td>

                                <span class="badge {{ $estado['clase'] }}">

                                    {{ $estado['nombre'] }}

                                </span>

                            </td>

                            <td class="text-end pe-3">

                                <div class="d-flex justify-content-end gap-2">

                                    <a href="{{ route(
                                        'admin.academico.grupos.encuentros.show',
                                        [$grupo->id, $encuentro->id]
                                    ) }}"
                                       class="btn btn-sm btn-outline-secondary"
                                       title="Ver encuentro"
                                       aria-label="Ver encuentro">

                                        <i class="bi bi-eye"></i>

                                    </a>

                                    @if ($puedeSincronizar)

                                        <form method="POST"
                                              action="{{ route(
                                                  'admin.academico.grupos.encuentros.sincronizar',
                                                  [$grupo->id, $encuentro->id]
                                              ) }}"
                                              data-sincronizar>

                                            @csrf

                                            <button type="submit"
                                                    class="btn btn-sm btn-outline-primary"
                                                    title="Sincronizar participantes"
                                                    aria-label="Sincronizar participantes">

                                                <i class="bi bi-arrow-repeat"></i>

                                            </button>

                                        </form>

                                    @endif

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="6"
                                class="text-center py-5">

                                <i class="bi bi-calendar-x fs-1"
                                   style="color: var(--fc-terracota);">
                                </i>

                                <p class="fw-semibold mt-3 mb-1">

                                    No hay encuentros registrados

                                </p>

                                <p class="small text-muted mb-3">

                                    Los encuentros generados aparecerán
                                    en este listado.

                                </p>

                                @if ($grupo->estaActivo())

                                    <button type="button"
                                            class="btn btn-primary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalGenerarEncuentros">

                                        <i class="bi bi-calendar-plus me-2"></i>
                                        Generar encuentros

                                    </button>

                                @endif

                            </td>

                        </tr>

                    @endforelse

                    <tr id="sinResultados" class="d-none">

                        <td colspan="6"
                            class="text-center text-muted py-4">

                            No se encontraron encuentros
                            con los filtros seleccionados.

                        </td>

                    </tr>

                </tbody>

            </table>

        </div>

        <div class="card-footer bg-transparent py-3">

            <div class="d-flex flex-wrap justify-content-between
                        align-items-center gap-2">

                <span class="small text-muted"
                      id="contadorEncuentros">

                    {{ $encuentros->count() }} encuentros registrados

                </span>

                <button type="button"
                        class="btn btn-sm btn-outline-secondary"
                        id="limpiarFiltros">

                    <i class="bi bi-x-circle me-1"></i>
                    Limpiar filtros

                </button>

            </div>

        </div>

    </div>


    {{-- INFORMACIÓN SOBRE LA GENERACIÓN --}}

    <div class="card mb-4">

        <div class="card-body">

            <div class="d-flex align-items-start gap-3">

                <i class="bi bi-info-circle fs-4"
                   style="color: var(--fc-terracota);">
                </i>

                <div class="small text-muted">

                    <div class="fw-semibold mb-2"
                         style="color: var(--fc-cafe);">

                        Funcionamiento de los encuentros grupales

                    </div>

                    <p class="mb-2">

                        Los encuentros ordinarios se generan de acuerdo
                        con el día y horario semanal del grupo,
                        respetando los bloqueos y conflictos de agenda
                        al crear nuevos encuentros.

                    </p>

                    <p class="mb-2">

                        Los estudiantes se incorporan cuando poseen
                        una pertenencia activa y una membresía que
                        cubre la fecha del encuentro.

                    </p>

                    <p class="mb-0">

                        Volver a generar un período no duplica los
                        encuentros existentes. La sincronización
                        incorpora participantes habilitados, pero no
                        elimina participaciones anteriores.

                    </p>

                </div>

            </div>

        </div>

    </div>

@endsection


{{-- MODAL DE GENERACIÓN --}}

@push('modals')

    @if ($grupo->estaActivo())

        <div class="modal fade"
             id="modalGenerarEncuentros"
             tabindex="-1"
             aria-labelledby="tituloModalGeneracion"
             aria-hidden="true">

            <div class="modal-dialog modal-dialog-centered modal-lg">

                <div class="modal-content">

                    <div class="modal-header">

                        <h2 class="modal-title fs-5"
                            id="tituloModalGeneracion">

                            Generar encuentros

                        </h2>

                        <button type="button"
                                class="btn-close"
                                data-bs-dismiss="modal"
                                aria-label="Cerrar">
                        </button>

                    </div>

                    <div class="modal-body p-4">

                        <div class="border rounded p-3 mb-4">

                            <div class="fw-semibold">

                                {{ $grupo->nombre }}

                            </div>

                            <div class="small text-muted">

                                {{ ucfirst($grupo->nombreDia()) }}

                                {{ $grupo->horarioFormateado() }}

                                · {{ $zonaHoraria }}

                            </div>

                        </div>


                        {{-- GENERACIÓN POR SEMANAS --}}

                        <form method="POST"
                              action="{{ route(
                                  'admin.academico.grupos.encuentros.generar',
                                  $grupo->id
                              ) }}"
                              data-generar>

                            @csrf

                            <h3 class="h6 mb-2">

                                <i class="bi bi-calendar-week me-2"></i>
                                Generar próximas semanas

                            </h3>

                            <p class="small text-muted">

                                Genera los encuentros correspondientes
                                al horario semanal del grupo a partir
                                de la fecha actual.

                            </p>

                            <div class="row g-3 align-items-end">

                                <div class="col-12 col-md-6">

                                    <label for="semanas"
                                           class="form-label">

                                        Cantidad de semanas

                                    </label>

                                    <input type="number"
                                           name="semanas"
                                           id="semanas"
                                           class="form-control @error('semanas') is-invalid @enderror"
                                           min="1"
                                           max="52"
                                           value="{{ old('semanas', $semanasPredeterminadas) }}"
                                           required>

                                    @error('semanas')

                                        <div class="invalid-feedback">
                                            {{ $message }}
                                        </div>

                                    @enderror

                                </div>

                                <div class="col-12 col-md-6">

                                    <button type="submit"
                                            class="btn btn-primary w-100">

                                        <i class="bi bi-calendar-plus me-2"></i>
                                        Generar encuentros

                                    </button>

                                </div>

                            </div>

                        </form>

                        <hr class="my-4">


                        {{-- GENERACIÓN ENTRE FECHAS --}}

                        <form method="POST"
                              action="{{ route(
                                  'admin.academico.grupos.encuentros.generar-entre-fechas',
                                  $grupo->id
                              ) }}"
                              data-generar>

                            @csrf

                            <h3 class="h6 mb-2">

                                <i class="bi bi-calendar-range me-2"></i>
                                Generar entre fechas

                            </h3>

                            <p class="small text-muted">

                                Permite seleccionar un período específico
                                para generar los encuentros del grupo.

                            </p>

                            <div class="row g-3">

                                <div class="col-12 col-md-6">

                                    <label for="fecha_desde"
                                           class="form-label">

                                        Desde

                                    </label>

                                    <input type="date"
                                           name="fecha_desde"
                                           id="fecha_desde"
                                           class="form-control @error('fecha_desde') is-invalid @enderror"
                                           value="{{ old('fecha_desde', $hoy) }}"
                                           required>

                                    @error('fecha_desde')

                                        <div class="invalid-feedback">
                                            {{ $message }}
                                        </div>

                                    @enderror

                                </div>

                                <div class="col-12 col-md-6">

                                    <label for="fecha_hasta"
                                           class="form-label">

                                        Hasta

                                    </label>

                                    <input type="date"
                                           name="fecha_hasta"
                                           id="fecha_hasta"
                                           class="form-control @error('fecha_hasta') is-invalid @enderror"
                                           value="{{ old('fecha_hasta', $fechaHastaPredeterminada) }}"
                                           required>

                                    @error('fecha_hasta')

                                        <div class="invalid-feedback">
                                            {{ $message }}
                                        </div>

                                    @enderror

                                </div>

                                <div class="col-12">

                                    <button type="submit"
                                            class="btn btn-outline-primary w-100">

                                        <i class="bi bi-calendar-range me-2"></i>
                                        Generar período seleccionado

                                    </button>

                                </div>

                            </div>

                        </form>

                    </div>

                    <div class="modal-footer">

                        <button type="button"
                                class="btn btn-outline-secondary"
                                data-bs-dismiss="modal">

                            Cerrar

                        </button>

                    </div>

                </div>

            </div>

        </div>

    @endif

@endpush


{{-- SCRIPTS --}}

@push('scripts')

    <script>

        document.addEventListener('DOMContentLoaded', function () {

            const busqueda = document.getElementById('filtroBusqueda');

            const estado = document.getElementById('filtroEstado');

            const tipo = document.getElementById('filtroTipo');

            const filas = Array.from(
                document.querySelectorAll('[data-encuentro]')
            );

            const sinResultados = document.getElementById('sinResultados');

            const contador = document.getElementById('contadorEncuentros');

            const limpiar = document.getElementById('limpiarFiltros');


            function normalizar(valor) {

                return String(valor || '')
                    .normalize('NFD')
                    .replace(/[\u0300-\u036f]/g, '')
                    .toLowerCase()
                    .trim();

            }


            function aplicarFiltros() {

                const texto = normalizar(busqueda.value);

                let visibles = 0;

                filas.forEach(function (fila) {

                    const coincideBusqueda = normalizar(
                        fila.dataset.busqueda
                    ).includes(texto);

                    const coincideEstado =
                        estado.value === 'todos'
                        || fila.dataset.estado === estado.value;

                    const coincideTipo =
                        tipo.value === 'todos'
                        || fila.dataset.tipo === tipo.value;

                    const mostrar =
                        coincideBusqueda
                        && coincideEstado
                        && coincideTipo;

                    fila.classList.toggle('d-none', !mostrar);

                    if (mostrar) {

                        visibles++;

                    }

                });

                sinResultados.classList.toggle(
                    'd-none',
                    visibles > 0 || filas.length === 0
                );

                contador.textContent =
                    visibles + ' de ' + filas.length + ' encuentros';

            }


            busqueda.addEventListener('input', aplicarFiltros);

            estado.addEventListener('change', aplicarFiltros);

            tipo.addEventListener('change', aplicarFiltros);

            limpiar.addEventListener('click', function () {

                busqueda.value = '';

                estado.value = 'todos';

                tipo.value = 'todos';

                aplicarFiltros();

            });


            /*
            |--------------------------------------------------------------------------
            | CONFIRMAR GENERACIÓN
            |--------------------------------------------------------------------------
            */

            document.querySelectorAll('form[data-generar]')
                .forEach(function (formulario) {

                    formulario.addEventListener(
                        'submit',
                        async function (event) {

                            event.preventDefault();

                            const confirmado = await FCNotifications.confirmar({

                                titulo: '¿Generar encuentros?',

                                mensaje: 'Se crearán los encuentros correspondientes al período seleccionado y se incorporarán los estudiantes habilitados.',

                                icono: 'question',

                                textoConfirmar: 'Generar encuentros',

                            });

                            if (confirmado) {

                                const boton = formulario.querySelector(
                                    'button[type="submit"]'
                                );

                                boton.disabled = true;

                                boton.innerHTML =
                                    '<span class="spinner-border spinner-border-sm me-2"></span>'
                                    + 'Generando...';

                                formulario.submit();

                            }

                        }
                    );

                });


            /*
            |--------------------------------------------------------------------------
            | CONFIRMAR SINCRONIZACIÓN
            |--------------------------------------------------------------------------
            */

            document.querySelectorAll('form[data-sincronizar]')
                .forEach(function (formulario) {

                    formulario.addEventListener(
                        'submit',
                        async function (event) {

                            event.preventDefault();

                            const confirmado = await FCNotifications.confirmar({

                                titulo: '¿Sincronizar participantes?',

                                mensaje: 'Se incorporarán los estudiantes habilitados que todavía no estén registrados en este encuentro.',

                                icono: 'question',

                                textoConfirmar: 'Sincronizar',

                            });

                            if (confirmado) {

                                formulario.querySelector(
                                    'button[type="submit"]'
                                ).disabled = true;

                                formulario.submit();

                            }

                        }
                    );

                });


            /*
            |--------------------------------------------------------------------------
            | REABRIR MODAL SI EXISTEN ERRORES
            |--------------------------------------------------------------------------
            */

            @if (
                $grupo->estaActivo()
                && $errors->hasAny([
                    'semanas',
                    'fecha_desde',
                    'fecha_hasta',
                ])
            )

                const modalGeneracion = document.getElementById(
                    'modalGenerarEncuentros'
                );

                if (modalGeneracion) {

                    bootstrap.Modal
                        .getOrCreateInstance(modalGeneracion)
                        .show();

                }

            @endif

        });

    </script>

@endpush