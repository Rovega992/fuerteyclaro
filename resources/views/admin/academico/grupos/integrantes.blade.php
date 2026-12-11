@extends('layouts.admin')

@section('title', 'Integrantes del grupo')

@section('topbar-title', 'Integrantes del grupo')

@section('content')

    @php

        $puedeIncorporar = in_array($grupo->estado, [
            'activo',
            'en_formacion',
        ], true) && $resumen['cupos_disponibles'] > 0;

        $motivosEgreso = [
            'cambio_grupo' => 'Cambio de grupo',
            'gracia_vencida' => 'Período de gracia vencido',
            'baja_administrativa' => 'Baja administrativa',
            'grupo_finalizado' => 'Grupo finalizado',
            'otro' => 'Otro motivo',
        ];

        $tarjetas = [
            [
                'titulo' => 'Estudiantes activos',
                'cantidad' => $resumen['estudiantes_activos'],
                'icono' => 'bi-person-check',
                'color' => '#65866B',
            ],
            [
                'titulo' => 'En período de gracia',
                'cantidad' => $resumen['estudiantes_en_gracia'],
                'icono' => 'bi-hourglass-split',
                'color' => '#C69B52',
            ],
            [
                'titulo' => 'Cupos disponibles',
                'cantidad' => $resumen['cupos_disponibles'],
                'icono' => 'bi-person-plus',
                'color' => '#A66F50',
            ],
            [
                'titulo' => 'Integrantes históricos',
                'cantidad' => $historial->count(),
                'icono' => 'bi-clock-history',
                'color' => '#704735',
            ],
        ];

        $formatearFecha = function ($fecha) use ($grupo) {

            return $fecha
                ? \Carbon\CarbonImmutable::parse($fecha, 'UTC')
                    ->setTimezone($grupo->zona_horaria)
                    ->format('d/m/Y H:i')
                : '—';

        };

    @endphp


    {{-- ENCABEZADO --}}

    <div class="admin-page-header">

        <div>

            <span class="admin-page-eyebrow">
                Gestión académica / Grupos / Integrantes
            </span>

            <h1 class="admin-page-title">
                Integrantes del grupo
            </h1>

            <p class="admin-page-description">

                {{ $grupo->nombre }}

                · {{ ucfirst($grupo->nombreDia()) }}

                · {{ $grupo->horarioFormateado() }}

            </p>

        </div>

        <div class="admin-page-actions">

            <a href="{{ route('admin.academico.grupos.show', $grupo->id) }}"
               class="btn btn-outline-secondary">

                <i class="bi bi-arrow-left me-2"></i>
                Volver al grupo

            </a>

            @if ($puedeIncorporar)

                <a href="{{ route('admin.academico.grupos.integrantes.create', $grupo->id) }}"
                   class="btn btn-primary">

                    <i class="bi bi-person-plus me-2"></i>
                    Incorporar estudiante

                </a>

            @endif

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


    {{-- INFORMACIÓN SOBRE LOS CUPOS --}}

    <div class="card mb-4">

        <div class="card-body">

            <div class="d-flex flex-wrap justify-content-between
                        align-items-center gap-2 mb-2">

                <div class="fw-semibold">

                    Ocupación del grupo

                </div>

                <div class="small text-muted">

                    {{ $resumen['cupos_ocupados'] }}
                    de {{ $grupo->cupo_maximo }} lugares ocupados

                </div>

            </div>

            @php

                $porcentaje = $grupo->cupo_maximo > 0
                    ? min(
                        100,
                        round(
                            $resumen['cupos_ocupados']
                            * 100 / $grupo->cupo_maximo
                        )
                    )
                    : 0;

            @endphp

            <div class="progress"
                 style="height: 8px;"
                 role="progressbar"
                 aria-label="Ocupación del grupo"
                 aria-valuenow="{{ $porcentaje }}"
                 aria-valuemin="0"
                 aria-valuemax="100">

                <div class="progress-bar"
                     style="width: {{ $porcentaje }}%;
                            background-color: #65866B;">

                </div>

            </div>

            <div class="small text-muted mt-2">

                Los estudiantes en período de gracia
                también ocupan un lugar dentro del grupo.

            </div>

        </div>

    </div>


    {{-- INTEGRANTES VIGENTES --}}

    <div class="card mb-4">

        <div class="card-header bg-transparent py-3">

            <div class="d-flex flex-wrap justify-content-between
                        align-items-center gap-3">

                <div>

                    <h2 class="h5 mb-1">

                        <i class="bi bi-people me-2"></i>
                        Integrantes vigentes

                    </h2>

                    <div class="small text-muted">

                        Estudiantes activos y en período de gracia.

                    </div>

                </div>

                <span class="small text-muted">

                    {{ $vigentes->count() }} integrantes

                </span>

            </div>

        </div>

        <div class="table-responsive">

            <table class="table table-hover align-middle mb-0">

                <thead>

                    <tr>

                        <th class="ps-3">Estudiante</th>
                        <th>Ingreso</th>
                        <th>Origen</th>
                        <th>Estado</th>
                        <th>Fin de gracia</th>
                        <th class="text-end pe-3">Acciones</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse ($vigentes as $integrante)

                        @php

                            $usuario = $integrante->estudiante?->user;

                        @endphp

                        <tr>

                            <td class="ps-3">

                                <div class="d-flex align-items-center gap-3">

                                    <div class="rounded-circle d-flex
                                                align-items-center
                                                justify-content-center"
                                         style="width: 38px;
                                                height: 38px;
                                                flex-shrink: 0;
                                                background: #F3EBDD;
                                                color: #704735;">

                                        <i class="bi bi-person"></i>

                                    </div>

                                    <div>

                                        <div class="fw-semibold">

                                            {{ $usuario?->name
                                                ?? 'Estudiante #' . $integrante->estudiante_id }}

                                        </div>

                                        <div class="small text-muted">

                                            {{ $usuario?->email }}

                                        </div>

                                    </div>

                                </div>

                            </td>

                            <td class="small text-nowrap">

                                {{ $formatearFecha($integrante->fecha_ingreso) }}

                            </td>

                            <td class="small">

                                {{ $integrante->origen === 'estudiante'
                                    ? 'Estudiante'
                                    : 'Administración' }}

                            </td>

                            <td>

                                @if ($integrante->estado === 'activo')

                                    <span class="badge bg-success-subtle
                                                 text-success-emphasis">

                                        Activo

                                    </span>

                                @else

                                    <span class="badge bg-warning-subtle
                                                 text-warning-emphasis">

                                        En gracia

                                    </span>

                                @endif

                            </td>

                            <td class="small text-nowrap">

                                {{ $integrante->estado === 'en_gracia'
                                    ? $formatearFecha($integrante->gracia_fin_at)
                                    : '—' }}

                            </td>

                            <td class="text-end pe-3">

                                <div class="d-flex justify-content-end
                                            gap-1">

                                    {{-- HISTORIAL --}}

                                    <a href="{{ route(
                                        'admin.academico.estudiantes.historial-grupal',
                                        $integrante->estudiante_id
                                    ) }}"
                                       class="btn btn-sm btn-outline-secondary"
                                       title="Historial grupal"
                                       aria-label="Historial grupal">

                                        <i class="bi bi-clock-history"></i>

                                    </a>


                                    {{-- CAMBIAR GRUPO --}}

                                    @if (
                                        $integrante->estado === 'activo'
                                        && $gruposDisponibles->isNotEmpty()
                                    )

                                        <button type="button"
                                                class="btn btn-sm btn-outline-primary"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalCambiar"
                                                data-estudiante="{{ $usuario?->name ?? 'Estudiante' }}"
                                                data-url="{{ route(
                                                    'admin.academico.grupos.integrantes.cambiar',
                                                    [
                                                        $grupo->id,
                                                        $integrante->estudiante_id,
                                                    ]
                                                ) }}"
                                                title="Cambiar de grupo"
                                                aria-label="Cambiar de grupo">

                                            <i class="bi bi-arrow-left-right"></i>

                                        </button>

                                    @endif


                                    {{-- DESVINCULAR --}}

                                    <button type="button"
                                            class="btn btn-sm btn-outline-danger"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalDesvincular"
                                            data-estudiante="{{ $usuario?->name ?? 'Estudiante' }}"
                                            data-url="{{ route(
                                                'admin.academico.grupos.integrantes.desvincular',
                                                [
                                                    $grupo->id,
                                                    $integrante->estudiante_id,
                                                ]
                                            ) }}"
                                            title="Desvincular estudiante"
                                            aria-label="Desvincular estudiante">

                                        <i class="bi bi-person-dash"></i>

                                    </button>

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="6"
                                class="text-center py-5">

                                <i class="bi bi-people fs-1"
                                   style="color: var(--fc-terracota);">
                                </i>

                                <p class="fw-semibold mt-3 mb-1">

                                    No hay integrantes vigentes

                                </p>

                                <p class="small text-muted mb-3">

                                    Todavía no hay estudiantes
                                    asignados a este grupo.

                                </p>

                                @if ($puedeIncorporar)

                                    <a href="{{ route(
                                        'admin.academico.grupos.integrantes.create',
                                        $grupo->id
                                    ) }}"
                                       class="btn btn-sm btn-primary">

                                        <i class="bi bi-person-plus me-1"></i>
                                        Incorporar estudiante

                                    </a>

                                @endif

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>


    {{-- HISTORIAL DE INTEGRANTES --}}

    <div class="card mb-4">

        <div class="card-header bg-transparent py-3">

            <div class="d-flex flex-wrap justify-content-between
                        align-items-center gap-2">

                <div>

                    <h2 class="h5 mb-1">

                        <i class="bi bi-clock-history me-2"></i>
                        Historial de integrantes

                    </h2>

                    <div class="small text-muted">

                        Pertenencias finalizadas de este grupo.

                    </div>

                </div>

                <span class="small text-muted">

                    {{ $historial->count() }} registros

                </span>

            </div>

        </div>

        <div class="table-responsive">

            <table class="table table-hover align-middle mb-0">

                <thead>

                    <tr>

                        <th class="ps-3">Estudiante</th>
                        <th>Ingreso</th>
                        <th>Egreso</th>
                        <th>Motivo</th>
                        <th>Observaciones</th>
                        <th class="text-end pe-3">Historial</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse ($historial->sortByDesc('fecha_egreso') as $integrante)

                        @php

                            $usuario = $integrante->estudiante?->user;

                        @endphp

                        <tr>

                            <td class="ps-3">

                                <div class="fw-semibold">

                                    {{ $usuario?->name
                                        ?? 'Estudiante #' . $integrante->estudiante_id }}

                                </div>

                                <div class="small text-muted">

                                    {{ $usuario?->email }}

                                </div>

                            </td>

                            <td class="small text-nowrap">

                                {{ $formatearFecha($integrante->fecha_ingreso) }}

                            </td>

                            <td class="small text-nowrap">

                                {{ $formatearFecha($integrante->fecha_egreso) }}

                            </td>

                            <td>

                                <span class="badge bg-light text-dark border">

                                    {{ $motivosEgreso[$integrante->motivo_egreso]
                                        ?? 'Sin especificar' }}

                                </span>

                            </td>

                            <td class="small text-muted"
                                style="min-width: 150px; max-width: 260px;">

                                <div class="text-break"
                                     title="{{ $integrante->observaciones }}">

                                    {{ \Illuminate\Support\Str::limit(
                                        $integrante->observaciones ?? '—',
                                        80
                                    ) }}

                                </div>

                            </td>

                            <td class="text-end pe-3">

                                <a href="{{ route(
                                    'admin.academico.estudiantes.historial-grupal',
                                    $integrante->estudiante_id
                                ) }}"
                                   class="btn btn-sm btn-outline-secondary"
                                   title="Historial grupal"
                                   aria-label="Historial grupal">

                                    <i class="bi bi-clock-history"></i>

                                </a>

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="6"
                                class="text-center text-muted small py-4">

                                No hay pertenencias finalizadas.

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

@endsection


@push('modals')

    {{-- MODAL CAMBIAR DE GRUPO --}}

    <div class="modal fade"
         id="modalCambiar"
         tabindex="-1"
         aria-labelledby="modalCambiarTitulo"
         aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content">

                <form method="POST"
                      id="formCambiarGrupo">

                    @csrf
                    @method('PATCH')

                    <div class="modal-header">

                        <h2 class="modal-title fs-5"
                            id="modalCambiarTitulo">

                            Cambiar de grupo

                        </h2>

                        <button type="button"
                                class="btn-close"
                                data-bs-dismiss="modal"
                                aria-label="Cerrar">
                        </button>

                    </div>

                    <div class="modal-body">

                        <div class="small text-muted">
                            Estudiante
                        </div>

                        <div class="fw-semibold mb-3"
                             id="cambiarEstudianteNombre">
                        </div>

                        <div class="small text-muted">
                            Grupo actual
                        </div>

                        <div class="fw-semibold mb-3">

                            {{ $grupo->nombre }}

                        </div>

                        <div class="mb-3">

                            <label for="nuevo_grupo_id"
                                   class="form-label fw-semibold">

                                Grupo de destino

                            </label>

                            <select name="nuevo_grupo_id"
                                    id="nuevo_grupo_id"
                                    class="form-select"
                                    required>

                                <option value="">

                                    Seleccionar grupo

                                </option>

                                @foreach ($gruposDisponibles as $destino)

                                    <option value="{{ $destino->id }}">

                                        {{ $destino->nombre }}

                                        — {{ ucfirst($destino->nombreDia()) }}

                                        {{ $destino->horarioFormateado() }}

                                        ({{ $destino->cupo_maximo
                                            - $destino->integrantes_vigentes_count }}
                                        disponibles)

                                    </option>

                                @endforeach

                            </select>

                        </div>

                        <div class="mb-3">

                            <label for="observacionesCambio"
                                   class="form-label fw-semibold">

                                Observaciones

                            </label>

                            <textarea name="observaciones"
                                      id="observacionesCambio"
                                      class="form-control"
                                      rows="3"
                                      placeholder="Motivo del cambio (opcional)"></textarea>

                        </div>

                        <div class="alert alert-light border small mb-0">

                            <i class="bi bi-info-circle me-1"></i>

                            Se finalizará la pertenencia actual
                            y se registrará una nueva pertenencia
                            en el grupo seleccionado.

                            La membresía contratada no se modificará.

                        </div>

                    </div>

                    <div class="modal-footer">

                        <button type="button"
                                class="btn btn-outline-secondary"
                                data-bs-dismiss="modal">

                            Cancelar

                        </button>

                        <button type="submit"
                                class="btn btn-primary">

                            <i class="bi bi-arrow-left-right me-1"></i>
                            Confirmar cambio

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>


    {{-- MODAL DESVINCULAR --}}

    <div class="modal fade"
         id="modalDesvincular"
         tabindex="-1"
         aria-labelledby="modalDesvincularTitulo"
         aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content">

                <form method="POST"
                      id="formDesvincular">

                    @csrf
                    @method('PATCH')

                    <div class="modal-header">

                        <h2 class="modal-title fs-5"
                            id="modalDesvincularTitulo">

                            Desvincular estudiante

                        </h2>

                        <button type="button"
                                class="btn-close"
                                data-bs-dismiss="modal"
                                aria-label="Cerrar">
                        </button>

                    </div>

                    <div class="modal-body">

                        <div class="small text-muted">
                            Estudiante
                        </div>

                        <div class="fw-semibold mb-3"
                             id="desvincularEstudianteNombre">
                        </div>

                        <div class="small text-muted">
                            Grupo
                        </div>

                        <div class="fw-semibold mb-3">

                            {{ $grupo->nombre }}

                        </div>

                        <div class="mb-3">

                            <label for="observacionesDesvinculacion"
                                   class="form-label fw-semibold">

                                Observaciones

                            </label>

                            <textarea name="observaciones"
                                      id="observacionesDesvinculacion"
                                      class="form-control"
                                      rows="3"
                                      placeholder="Motivo de la desvinculación (opcional)"></textarea>

                        </div>

                        <div class="alert alert-warning small mb-0">

                            <i class="bi bi-exclamation-triangle me-1"></i>

                            El estudiante dejará de pertenecer al grupo
                            y se liberará su lugar.

                            Su historial se conservará y la membresía
                            contratada no se modificará.

                        </div>

                    </div>

                    <div class="modal-footer">

                        <button type="button"
                                class="btn btn-outline-secondary"
                                data-bs-dismiss="modal">

                            Cancelar

                        </button>

                        <button type="submit"
                                class="btn btn-danger">

                            <i class="bi bi-person-dash me-1"></i>
                            Confirmar desvinculación

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

@endpush


@push('scripts')

    <script>

        document.addEventListener('DOMContentLoaded', function () {

            const modalCambiar = document.getElementById(
                'modalCambiar'
            );

            const modalDesvincular = document.getElementById(
                'modalDesvincular'
            );


            /*
            |--------------------------------------------------------------------------
            | CAMBIAR DE GRUPO
            |--------------------------------------------------------------------------
            */

            modalCambiar.addEventListener(
                'show.bs.modal',
                function (event) {

                    const boton = event.relatedTarget;

                    if (!boton) {
                        return;
                    }

                    const formulario = document.getElementById(
                        'formCambiarGrupo'
                    );

                    formulario.reset();

                    formulario.action = boton.dataset.url;

                    document.getElementById(
                        'cambiarEstudianteNombre'
                    ).textContent = boton.dataset.estudiante;

                }
            );


            /*
            |--------------------------------------------------------------------------
            | DESVINCULAR ESTUDIANTE
            |--------------------------------------------------------------------------
            */

            modalDesvincular.addEventListener(
                'show.bs.modal',
                function (event) {

                    const boton = event.relatedTarget;

                    if (!boton) {
                        return;
                    }

                    const formulario = document.getElementById(
                        'formDesvincular'
                    );

                    formulario.reset();

                    formulario.action = boton.dataset.url;

                    document.getElementById(
                        'desvincularEstudianteNombre'
                    ).textContent = boton.dataset.estudiante;

                }
            );

        });

    </script>

@endpush