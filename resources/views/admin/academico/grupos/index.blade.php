@extends('layouts.admin')

@section('title', 'Administración de grupos')

@section('topbar-title', 'Grupos')

@section('content')

    @php

        $estados = [
            'borrador' => [
                'nombre' => 'Borrador',
                'plural' => 'Borradores',
                'cantidad' => $borradores->count(),
                'icono' => 'bi-pencil-square',
                'color' => '#92978E',
                'clase' => 'bg-secondary-subtle text-secondary-emphasis',
            ],
            'en_formacion' => [
                'nombre' => 'En formación',
                'plural' => 'En formación',
                'cantidad' => $enFormacion->count(),
                'icono' => 'bi-people',
                'color' => '#C69B52',
                'clase' => 'bg-warning-subtle text-warning-emphasis',
            ],
            'activo' => [
                'nombre' => 'Activo',
                'plural' => 'Activos',
                'cantidad' => $activos->count(),
                'icono' => 'bi-check-circle',
                'color' => '#65866B',
                'clase' => 'bg-success-subtle text-success-emphasis',
            ],
            'suspendido' => [
                'nombre' => 'Suspendido',
                'plural' => 'Suspendidos',
                'cantidad' => $suspendidos->count(),
                'icono' => 'bi-pause-circle',
                'color' => '#B85C50',
                'clase' => 'bg-danger-subtle text-danger-emphasis',
            ],
            'finalizado' => [
                'nombre' => 'Finalizado',
                'plural' => 'Finalizados',
                'cantidad' => $finalizados->count(),
                'icono' => 'bi-archive',
                'color' => '#704735',
                'clase' => 'bg-light text-dark border',
            ],
        ];

    @endphp


    {{-- ENCABEZADO --}}

    <div class="admin-page-header">

        <div>

            <span class="admin-page-eyebrow">
                Gestión académica
            </span>

            <h1 class="admin-page-title">
                Administración de grupos
            </h1>

            <p class="admin-page-description">
                Administrá los grupos de conversación,
                sus horarios, cupos e integrantes.
            </p>

        </div>

        <div class="admin-page-actions">

            <a href="{{ route('admin.academico.index') }}"
               class="btn btn-outline-secondary">

                <i class="bi bi-arrow-left me-2"></i>
                Volver

            </a>

            @if ($activos->isNotEmpty())
                <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalGeneracionGlobal">
                    <i class="bi bi-calendar-plus me-2"></i>
                    Generar encuentros de grupos activos
                </button>
            @endif

            <a href="{{ route('admin.academico.grupos.create') }}"
               class="btn btn-primary">

                <i class="bi bi-plus-lg me-2"></i>
                Nuevo grupo

            </a>

        </div>

    </div>


    {{-- TARJETAS DE RESUMEN --}}

    <div class="row row-cols-2 row-cols-md-3 row-cols-xl-5 g-3 mb-4">

        @foreach ($estados as $clave => $estado)

            <div class="col">

                <button type="button"
                        class="card h-100 w-100 text-start"
                        data-filtrar-estado="{{ $clave }}"
                        style="cursor: pointer;">

                    <div class="card-body w-100">

                        <div class="d-flex justify-content-between
                                    align-items-center gap-2 mb-2">

                            <span class="small text-muted">

                                {{ $estado['plural'] }}

                            </span>

                            <i class="bi {{ $estado['icono'] }} fs-5"
                               style="color: {{ $estado['color'] }};">
                            </i>

                        </div>

                        <div class="fs-2 fw-semibold"
                             style="color: var(--fc-cafe);">

                            {{ $estado['cantidad'] }}

                        </div>

                    </div>

                </button>

            </div>

        @endforeach

    </div>


    {{-- RESULTADO DE GENERACIÓN GLOBAL --}}
    @if ($resultado = session('resultado_generacion_global'))
        <div class="card mb-4">
            <div class="card-header bg-transparent py-3">
                <h2 class="h5 mb-0">Resultado de generación global</h2>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    @foreach ([
                        'grupos_procesados' => 'Grupos procesados',
                        'grupos_con_errores' => 'Grupos con errores',
                        'encuentros_creados' => 'Encuentros creados',
                        'encuentros_existentes' => 'Encuentros existentes',
                        'encuentros_omitidos' => 'Encuentros omitidos',
                        'encuentros_con_errores' => 'Encuentros con errores',
                        'participantes_incorporados' => 'Participaciones incorporadas',
                        'participantes_existentes' => 'Participaciones existentes',
                        'participantes_omitidos' => 'Participaciones omitidas',
                    ] as $clave => $etiqueta)
                        <div class="col-6 col-md-4">
                            <div class="border rounded p-3 h-100">
                                <div class="small text-muted">{{ $etiqueta }}</div>
                                <div class="fs-4 fw-semibold" style="color: var(--fc-cafe);">{{ $resultado[$clave] }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th class="ps-3">Grupo</th><th>Creados</th><th>Existentes</th><th>Omitidos</th><th>Errores</th><th>Incorporaciones</th><th>Detalle</th></tr></thead>
                    <tbody>
                        @forelse ($resultado['detalle'] as $detalle)
                            @php
                                $grupoResultado = $grupos->firstWhere('id', $detalle['grupo_id']);
                            @endphp
                            <tr>
                                <td class="ps-3">
                                    @if ($grupoResultado)
                                        <a href="{{ route('admin.academico.grupos.encuentros.index', $grupoResultado->id) }}">{{ $grupoResultado->nombre }}</a>
                                    @else
                                        Grupo #{{ $detalle['grupo_id'] }}
                                    @endif
                                </td>
                                <td>{{ $detalle['creados'] ?? '—' }}</td>
                                <td>{{ $detalle['existentes'] ?? '—' }}</td>
                                <td>{{ $detalle['omitidos'] ?? '—' }}</td>
                                <td>{{ $detalle['errores'] ?? '—' }}</td>
                                <td>{{ $detalle['participantes_incorporados'] ?? '—' }}</td>
                                <td>
                                    @if (isset($detalle['motivo']))
                                        <span class="text-danger small">{{ $detalle['motivo'] }}</span>
                                    @else
                                        <details class="small">
                                            <summary>Ver fechas</summary>
                                            @forelse ($detalle['detalle'] ?? [] as $fecha)
                                                <div class="border-bottom py-2">
                                                    {{ $fecha['fecha'] }} · {{ ucfirst($fecha['accion']) }}
                                                    <div class="text-muted">{{ $fecha['motivo'] ?? '' }}</div>
                                                    @foreach ($fecha['participantes']['detalle'] ?? [] as $participacion)
                                                        @if ($participacion['accion'] === 'omitido')
                                                            <div class="text-muted">Estudiante #{{ $participacion['estudiante_id'] }}: {{ $participacion['motivo'] ?? 'Omitido' }}</div>
                                                        @endif
                                                    @endforeach
                                                </div>
                                            @empty
                                                <div class="text-muted">Sin fechas procesadas.</div>
                                            @endforelse
                                        </details>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="text-center text-muted py-3">No se procesaron grupos.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- LISTADO --}}

    <div class="card mb-4">

        <div class="card-header bg-transparent py-3">

            <div class="d-flex flex-wrap justify-content-between
                        align-items-center gap-3">

                <div>

                    <h2 class="h5 mb-1">
                        Grupos registrados
                    </h2>

                    <div class="small text-muted">

                        {{ $grupos->count() }} grupos en total

                    </div>

                </div>

                <div class="d-flex flex-wrap gap-2">

                    <input type="search"
                           id="buscarGrupo"
                           class="form-control form-control-sm"
                           style="width: 220px;"
                           placeholder="Buscar grupo..."
                           aria-label="Buscar grupo">

                    <select id="filtroEstado"
                            class="form-select form-select-sm"
                            style="width: auto;"
                            aria-label="Filtrar por estado">

                        <option value="todos">
                            Todos los estados
                        </option>

                        @foreach ($estados as $clave => $estado)

                            <option value="{{ $clave }}">

                                {{ $estado['plural'] }}

                            </option>

                        @endforeach

                    </select>

                    <select id="filtroOrigen"
                            class="form-select form-select-sm"
                            style="width: auto;"
                            aria-label="Filtrar por origen">

                        <option value="todos">
                            Todos los orígenes
                        </option>

                        <option value="administracion">
                            Manual
                        </option>

                        <option value="automatico">
                            Automático
                        </option>

                    </select>

                </div>

            </div>

        </div>


        <div class="table-responsive">

            <table class="table table-hover align-middle mb-0">

                <thead>

                    <tr>

                        <th class="ps-3">Grupo</th>
                        <th>Horario semanal</th>
                        <th>Nivel</th>
                        <th>Ocupación</th>
                        <th>Inscripciones</th>
                        <th>Estado</th>
                        <th class="text-end pe-3">Acciones</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse ($grupos as $grupo)

                        @php

                            $estado = $estados[$grupo->estado];

                            $ocupados = (int) $grupo->integrantes_vigentes_count;

                            $cantidadActivos = (int) $grupo->integrantes_activos_count;

                            $cantidadGracia = (int) $grupo->integrantes_en_gracia_count;

                            $porcentaje = $grupo->cupo_maximo > 0
                                ? min(100, round(
                                    $ocupados * 100 / $grupo->cupo_maximo
                                ))
                                : 0;

                            $colorOcupacion = $ocupados >= $grupo->cupo_maximo
                                ? '#A66F50'
                                : '#65866B';

                        @endphp

                        <tr data-grupo
                            data-estado="{{ $grupo->estado }}"
                            data-origen="{{ $grupo->origen }}">

                            {{-- NOMBRE Y ORIGEN --}}

                            <td class="ps-3"
                                style="min-width: 190px;">

                                <div class="fw-semibold">

                                    <a href="{{ route('admin.academico.grupos.show', $grupo->id) }}"
                                       class="text-decoration-none"
                                       style="color: var(--fc-cafe);">

                                        {{ $grupo->nombre }}

                                    </a>

                                </div>

                                <div class="small text-muted mt-1">

                                    @if ($grupo->origen === 'automatico')

                                        <i class="bi bi-lightning-charge me-1"></i>
                                        Automático

                                    @else

                                        <i class="bi bi-person-gear me-1"></i>
                                        Manual

                                    @endif

                                </div>

                            </td>


                            {{-- HORARIO --}}

                            <td class="text-nowrap">

                                <div class="fw-medium">

                                    {{ ucfirst($grupo->nombreDia()) }}

                                </div>

                                <div class="small text-muted">

                                    <i class="bi bi-clock me-1"></i>

                                    {{ $grupo->horarioFormateado() }}

                                </div>

                                <div class="small text-muted">

                                    {{ $grupo->zona_horaria }}

                                </div>

                            </td>


                            {{-- NIVEL --}}

                            <td>

                                @if ($grupo->nivel_espanol)

                                    <span class="badge"
                                          style="background: #F3EBDD;
                                                 color: #704735;">

                                        {{ strtoupper($grupo->nivel_espanol) }}

                                    </span>

                                @else

                                    <span class="small text-muted">

                                        Sin definir

                                    </span>

                                @endif

                            </td>


                            {{-- CUPOS --}}

                            <td style="min-width: 150px;">

                                <div class="d-flex justify-content-between
                                            align-items-center mb-1">

                                    <span class="fw-semibold">

                                        {{ $ocupados }} / {{ $grupo->cupo_maximo }}

                                    </span>

                                    <span class="small text-muted">

                                        {{ $porcentaje }}%

                                    </span>

                                </div>

                                <div class="progress"
                                     style="height: 6px;"
                                     role="progressbar"
                                     aria-label="Ocupación del grupo"
                                     aria-valuenow="{{ $porcentaje }}"
                                     aria-valuemin="0"
                                     aria-valuemax="100">

                                    <div class="progress-bar"
                                         style="width: {{ $porcentaje }}%;
                                                background-color: {{ $colorOcupacion }};">

                                    </div>

                                </div>

                                <div class="small text-muted mt-2">

                                    {{ $cantidadActivos }} activos

                                    @if ($cantidadGracia > 0)

                                        · {{ $cantidadGracia }} en gracia

                                    @endif

                                </div>

                                @if ($grupo->estado === 'en_formacion')

                                    <div class="small mt-1">

                                        @if ($cantidadActivos >= $grupo->cupo_minimo)

                                            <span style="color: #65866B;">

                                                <i class="bi bi-check-circle me-1"></i>
                                                Mínimo alcanzado

                                            </span>

                                        @else

                                            <span class="text-muted">

                                                Mínimo: {{ $grupo->cupo_minimo }}

                                            </span>

                                        @endif

                                    </div>

                                @endif

                            </td>


                            {{-- INSCRIPCIONES --}}

                            <td class="text-nowrap">

                                @if (!$grupo->inscripciones_abiertas)

                                    <span class="small text-muted">

                                        <i class="bi bi-lock me-1"></i>
                                        Cerradas

                                    </span>

                                @elseif ($ocupados >= $grupo->cupo_maximo)

                                    <span class="small"
                                          style="color: #A66F50;">

                                        <i class="bi bi-people-fill me-1"></i>
                                        Sin cupo

                                    </span>

                                @else

                                    <span class="small"
                                          style="color: #65866B;">

                                        <i class="bi bi-unlock me-1"></i>
                                        Abiertas

                                    </span>

                                @endif

                            </td>


                            {{-- ESTADO --}}

                            <td class="text-nowrap">

                                <span class="badge {{ $estado['clase'] }}">

                                    {{ $estado['nombre'] }}

                                </span>

                            </td>


                            {{-- ACCIONES --}}

                            <td class="pe-3">

                                <div class="d-flex justify-content-end
                                            flex-wrap gap-2">

                                    <a href="{{ route('admin.academico.grupos.show', $grupo->id) }}"
                                       class="btn btn-sm btn-outline-primary">

                                        <i class="bi bi-eye me-1"></i>
                                        Ver

                                    </a>

                                    @if (!$grupo->estaFinalizado())

                                        <a href="{{ route('admin.academico.grupos.edit', $grupo->id) }}"
                                           class="btn btn-sm btn-outline-secondary">

                                            <i class="bi bi-pencil me-1"></i>
                                            Editar

                                        </a>

                                    @endif

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="7"
                                class="text-center py-5">

                                <i class="bi bi-people fs-1"
                                   style="color: var(--fc-terracota);">
                                </i>

                                <p class="fw-semibold mt-3 mb-1">

                                    Todavía no hay grupos registrados

                                </p>

                                <p class="small text-muted mb-3">

                                    Podés crear un grupo manualmente
                                    o esperar las primeras inscripciones.

                                </p>

                                <a href="{{ route('admin.academico.grupos.create') }}"
                                   class="btn btn-sm btn-primary">

                                    <i class="bi bi-plus-lg me-1"></i>
                                    Crear primer grupo

                                </a>

                            </td>

                        </tr>

                    @endforelse

                    <tr id="sinResultados"
                        class="d-none">

                        <td colspan="7"
                            class="text-center text-muted py-4">

                            No se encontraron grupos con los
                            filtros seleccionados.

                        </td>

                    </tr>

                </tbody>

            </table>

        </div>


        <div class="card-footer bg-transparent">

            <div class="d-flex justify-content-between
                        align-items-center gap-2">

                <span class="small text-muted"
                      id="cantidadResultados">

                    {{ $grupos->count() }} grupos registrados

                </span>

                <button type="button"
                        id="limpiarFiltros"
                        class="btn btn-sm btn-outline-secondary">

                    <i class="bi bi-arrow-counterclockwise me-1"></i>
                    Limpiar filtros

                </button>

            </div>

        </div>

    </div>


    {{-- INFORMACIÓN --}}

    <div class="alert alert-light border mb-4">

        <div class="d-flex align-items-start gap-3">

            <i class="bi bi-info-circle fs-5"></i>

            <div>

                <strong>
                    Funcionamiento de los grupos
                </strong>

                <p class="small mt-1 mb-2">

                    Los grupos creados manualmente comienzan
                    en estado borrador. Los grupos generados
                    automáticamente a partir de las inscripciones
                    comienzan en formación.

                </p>

                <p class="small mb-0">

                    Los estudiantes en período de gracia
                    conservan su lugar dentro del grupo y
                    se contabilizan en la ocupación de cupos.

                </p>

            </div>

        </div>

    </div>

@endsection


@push('modals')
    @if ($activos->isNotEmpty())
        <div class="modal fade" id="modalGeneracionGlobal" tabindex="-1" aria-labelledby="tituloGeneracionGlobal" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <form method="POST" id="formGeneracionGlobal" action="{{ route('admin.academico.grupos.encuentros.generar-todos') }}">
                        @csrf
                        <div class="modal-header">
                            <h2 class="modal-title fs-5" id="tituloGeneracionGlobal">Generar encuentros de grupos activos</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                        </div>
                        <div class="modal-body">
                            <p>Se procesarán los {{ $activos->count() }} grupos activos, independientemente de los filtros del listado.</p>
                            <label for="semanasGlobal" class="form-label">Cantidad de semanas</label>
                            <input type="number" name="semanas" id="semanasGlobal" class="form-control @error('semanas') is-invalid @enderror" min="1" max="52" required value="{{ old('semanas', \App\Services\Academico\EncuentroGrupalService::SEMANAS_ANTICIPACION) }}">
                            @error('semanas')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <p class="small text-muted mt-3 mb-0">Los encuentros existentes no se duplicarán. Se incorporarán los participantes habilitados según su cobertura de membresía.</p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-primary">Generar encuentros</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endpush

@push('scripts')

    <script>

        document.addEventListener('DOMContentLoaded', function () {

            const formGeneracionGlobal = document.getElementById('formGeneracionGlobal');
            if (formGeneracionGlobal) {
                let confirmando = false;
                formGeneracionGlobal.addEventListener('submit', async function (event) {
                    event.preventDefault();
                    if (confirmando) return;
                    confirmando = true;
                    try {
                        const confirmado = await FCNotifications.confirmar({
                            titulo: '¿Generar encuentros de todos los grupos activos?',
                            mensaje: 'Se procesarán todos los grupos activos durante el período seleccionado.',
                            icono: 'question',
                            textoConfirmar: 'Generar encuentros',
                        });
                        if (confirmado) {
                            const boton = formGeneracionGlobal.querySelector('button[type="submit"]');
                            boton.disabled = true;
                            boton.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Generando...';
                            formGeneracionGlobal.submit();
                        }
                    } finally {
                        confirmando = false;
                    }
                });
                @if ($errors->has('semanas'))
                    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalGeneracionGlobal')).show();
                @endif
            }

            const buscar = document.getElementById('buscarGrupo');

            const filtroEstado = document.getElementById('filtroEstado');

            const filtroOrigen = document.getElementById('filtroOrigen');

            const limpiar = document.getElementById('limpiarFiltros');

            const filas = document.querySelectorAll('tr[data-grupo]');

            const tarjetas = document.querySelectorAll(
                '[data-filtrar-estado]'
            );

            const sinResultados = document.getElementById(
                'sinResultados'
            );

            const cantidadResultados = document.getElementById(
                'cantidadResultados'
            );


            /*
            |--------------------------------------------------------------------------
            | NORMALIZAR BÚSQUEDA
            |--------------------------------------------------------------------------
            */

            function normalizar(texto) {

                return texto.toLowerCase()
                    .normalize('NFD')
                    .replace(/[\u0300-\u036f]/g, '');

            }


            /*
            |--------------------------------------------------------------------------
            | APLICAR FILTROS
            |--------------------------------------------------------------------------
            */

            function filtrarGrupos() {

                const texto = normalizar(buscar.value.trim());

                const estado = filtroEstado.value;

                const origen = filtroOrigen.value;

                let visibles = 0;

                filas.forEach(function (fila) {

                    const coincideTexto = normalizar(
                        fila.textContent
                    ).includes(texto);

                    const coincideEstado =
                        estado === 'todos'
                        || fila.dataset.estado === estado;

                    const coincideOrigen =
                        origen === 'todos'
                        || fila.dataset.origen === origen;

                    const mostrar =
                        coincideTexto
                        && coincideEstado
                        && coincideOrigen;

                    fila.classList.toggle('d-none', !mostrar);

                    if (mostrar) {

                        visibles++;

                    }

                });

                sinResultados.classList.toggle(
                    'd-none',
                    visibles > 0 || filas.length === 0
                );

                cantidadResultados.textContent =
                    visibles + ' de ' + filas.length + ' grupos';

                tarjetas.forEach(function (tarjeta) {

                    const seleccionada =
                        tarjeta.dataset.filtrarEstado === estado;

                    tarjeta.classList.toggle(
                        'border-primary',
                        seleccionada
                    );

                    tarjeta.setAttribute(
                        'aria-pressed',
                        String(seleccionada)
                    );

                });

            }


            /*
            |--------------------------------------------------------------------------
            | EVENTOS
            |--------------------------------------------------------------------------
            */

            buscar.addEventListener('input', filtrarGrupos);

            filtroEstado.addEventListener('change', filtrarGrupos);

            filtroOrigen.addEventListener('change', filtrarGrupos);


            /*
            |--------------------------------------------------------------------------
            | FILTRAR DESDE TARJETAS
            |--------------------------------------------------------------------------
            */

            tarjetas.forEach(function (tarjeta) {

                tarjeta.addEventListener('click', function () {

                    const estado = tarjeta.dataset.filtrarEstado;

                    filtroEstado.value =
                        filtroEstado.value === estado
                            ? 'todos'
                            : estado;

                    filtrarGrupos();

                });

            });


            /*
            |--------------------------------------------------------------------------
            | LIMPIAR FILTROS
            |--------------------------------------------------------------------------
            */

            limpiar.addEventListener('click', function () {

                buscar.value = '';

                filtroEstado.value = 'todos';

                filtroOrigen.value = 'todos';

                filtrarGrupos();

            });

            filtrarGrupos();

        });

    </script>

@endpush