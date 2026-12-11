@extends('layouts.admin')

@section('title', 'Encuentros afectados')

@section('topbar-title', 'Encuentros afectados')

@section('content')

    @php

        $zonaHoraria = $configuracion->zona_horaria;

        $inicio = $bloqueo->inicio_at->setTimezone($zonaHoraria);

        $fin = $bloqueo->fin_at->setTimezone($zonaHoraria);

        $totalIndividuales = $encuentros
            ->where('modalidad', 'individual')
            ->count();

        $totalGrupales = $encuentros
            ->where('modalidad', 'grupal')
            ->count();

        $totalParticipaciones = $encuentros->sum(
            fn ($encuentro) => $encuentro->participantesConfirmados->count()
        );

    @endphp


    {{-- ENCABEZADO --}}

    <div class="admin-page-header">

        <div>

            <span class="admin-page-eyebrow">
                Gestión académica / Bloqueos de agenda
            </span>

            <h1 class="admin-page-title">
                Encuentros afectados
            </h1>

            <p class="admin-page-description">
                Consultá los encuentros programados que coinciden
                con el período bloqueado.
            </p>

        </div>

        <div class="admin-page-actions">

            <a href="{{ route('admin.academico.bloqueos.index') }}"
               class="btn btn-outline-secondary">

                <i class="bi bi-arrow-left me-2"></i>
                Volver a bloqueos

            </a>

        </div>

    </div>


    {{-- INFORMACIÓN DEL BLOQUEO --}}

    <div class="card mb-4">

        <div class="card-header bg-transparent py-3">

            <div class="d-flex justify-content-between
                        align-items-center gap-3">

                <h2 class="h5 mb-0">

                    <i class="bi bi-calendar-x me-2"></i>
                    Información del bloqueo

                </h2>

                @if ($bloqueo->activo)

                    <span class="badge bg-success-subtle
                                 text-success-emphasis">

                        Activo

                    </span>

                @else

                    <span class="badge bg-secondary-subtle
                                 text-secondary-emphasis">

                        Inactivo

                    </span>

                @endif

            </div>

        </div>

        <div class="card-body">

            <div class="row g-4">

                <div class="col-12 col-md-6 col-xl-3">

                    <div class="small text-muted mb-1">
                        Inicio del bloqueo
                    </div>

                    <div class="fw-semibold">

                        {{ $inicio->format('d/m/Y H:i') }}

                    </div>

                </div>

                <div class="col-12 col-md-6 col-xl-3">

                    <div class="small text-muted mb-1">
                        Finalización del bloqueo
                    </div>

                    <div class="fw-semibold">

                        {{ $fin->format('d/m/Y H:i') }}

                    </div>

                </div>

                <div class="col-12 col-md-6 col-xl-3">

                    <div class="small text-muted mb-1">
                        Motivo
                    </div>

                    <div class="fw-semibold">

                        {{ $bloqueo->motivo ?: 'Sin motivo especificado' }}

                    </div>

                </div>

                <div class="col-12 col-md-6 col-xl-3">

                    <div class="small text-muted mb-1">
                        Zona horaria
                    </div>

                    <div class="fw-semibold">

                        {{ $zonaHoraria }}

                    </div>

                </div>

                @if ($bloqueo->observaciones)

                    <div class="col-12">

                        <div class="small text-muted mb-1">
                            Observaciones
                        </div>

                        <div style="white-space: pre-wrap;">{{ $bloqueo->observaciones }}</div>

                    </div>

                @endif

            </div>

        </div>

    </div>


    {{-- RESUMEN --}}

    @php

        $resumen = [
            [
                'titulo' => 'Encuentros afectados',
                'cantidad' => $encuentros->count(),
                'icono' => 'bi-calendar-x',
                'color' => '#B85C50',
            ],
            [
                'titulo' => 'Encuentros individuales',
                'cantidad' => $totalIndividuales,
                'icono' => 'bi-person',
                'color' => '#A66F50',
            ],
            [
                'titulo' => 'Encuentros grupales',
                'cantidad' => $totalGrupales,
                'icono' => 'bi-people',
                'color' => '#65866B',
            ],
            [
                'titulo' => 'Participaciones confirmadas',
                'cantidad' => $totalParticipaciones,
                'icono' => 'bi-person-check',
                'color' => '#704735',
            ],
        ];

    @endphp

    <div class="row g-3 mb-4">

        @foreach ($resumen as $item)

            <div class="col-6 col-xl-3">

                <div class="card h-100">

                    <div class="card-body">

                        <div class="d-flex justify-content-between
                                    align-items-center gap-2 mb-2">

                            <span class="small text-muted">

                                {{ $item['titulo'] }}

                            </span>

                            <i class="bi {{ $item['icono'] }} fs-5"
                               style="color: {{ $item['color'] }};">
                            </i>

                        </div>

                        <div class="fs-2 fw-semibold"
                             style="color: var(--fc-cafe);">

                            {{ $item['cantidad'] }}

                        </div>

                    </div>

                </div>

            </div>

        @endforeach

    </div>


    {{-- AVISO SOBRE ENCUENTROS PROGRAMADOS --}}

    @if ($encuentros->isNotEmpty())

        <div class="alert alert-warning border mb-4">

            <div class="d-flex align-items-start gap-3">

                <i class="bi bi-exclamation-triangle fs-5"></i>

                <div>

                    <strong>
                        Existen encuentros previamente programados.
                    </strong>

                    <p class="small mb-0 mt-1">

                        Estos encuentros conservan su programación
                        original. El bloqueo no los cancela ni los
                        reprograma automáticamente.

                        Deberás gestionar cada encuentro desde
                        el módulo correspondiente.

                    </p>

                </div>

            </div>

        </div>

    @endif


    {{-- LISTADO DE ENCUENTROS --}}

    <div class="card mb-4">

        <div class="card-header bg-transparent py-3">

            <h2 class="h5 mb-1">
                Encuentros programados
            </h2>

            <div class="small text-muted">
                Encuentros pendientes que coinciden con el bloqueo.
            </div>

        </div>

        <div class="table-responsive">

            <table class="table table-hover align-middle mb-0">

                <thead>

                    <tr>

                        <th class="ps-3">Fecha</th>
                        <th>Horario</th>
                        <th>Encuentro</th>
                        <th>Modalidad</th>
                        <th>Participantes</th>
                        <th class="text-end pe-3">Estado</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse ($encuentros as $encuentro)

                        @php

                            $inicioEncuentro = $encuentro->inicio_at
                                ->setTimezone($zonaHoraria);

                            $finEncuentro = $encuentro->fin_at
                                ->setTimezone($zonaHoraria);

                            $participantes = $encuentro
                                ->participantesConfirmados;

                        @endphp

                        <tr>

                            <td class="ps-3 text-nowrap">

                                <div class="fw-semibold">

                                    {{ $inicioEncuentro->format('d/m/Y') }}

                                </div>

                                <div class="small text-muted">

                                    {{ ucfirst($inicioEncuentro->locale('es')->translatedFormat('l')) }}

                                </div>

                            </td>

                            <td class="text-nowrap">

                                <div class="fw-semibold">

                                    {{ $inicioEncuentro->format('H:i') }}

                                    —

                                    {{ $finEncuentro->format('H:i') }}

                                </div>

                                <div class="small text-muted">

                                    {{ $encuentro->duracion_minutos }} min

                                </div>

                            </td>

                            <td style="min-width: 180px;">

                                <div class="fw-semibold">

                                    {{ $encuentro->titulo }}

                                </div>

                                @if ($encuentro->grupo)

                                    <div class="small text-muted">

                                        {{ $encuentro->grupo->nombre }}

                                    </div>

                                @endif

                                @if ($encuentro->esRecuperatorio())

                                    <span class="badge bg-info-subtle
                                                 text-info-emphasis mt-1">

                                        Recuperatorio

                                    </span>

                                @endif

                            </td>

                            <td>

                                @if ($encuentro->modalidad === 'individual')

                                    <span class="badge"
                                          style="background: #F3EBDD;
                                                 color: #704735;">

                                        <i class="bi bi-person me-1"></i>
                                        Individual

                                    </span>

                                @else

                                    <span class="badge"
                                          style="background: #E6EDE6;
                                                 color: #343D32;">

                                        <i class="bi bi-people me-1"></i>
                                        Grupal

                                    </span>

                                @endif

                            </td>

                            <td style="min-width: 160px;">

                                @if ($participantes->isNotEmpty())

                                    <button type="button"
                                            class="btn btn-sm btn-outline-secondary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalParticipantes{{ $encuentro->id }}">

                                        <i class="bi bi-people me-1"></i>

                                        {{ $participantes->count() }}

                                        {{ $participantes->count() === 1
                                            ? 'estudiante'
                                            : 'estudiantes' }}

                                    </button>

                                @else

                                    <span class="small text-muted">

                                        Sin participantes

                                    </span>

                                @endif

                            </td>

                            <td class="text-end pe-3">

                                <span class="badge bg-warning-subtle
                                             text-warning-emphasis">

                                    Programado

                                </span>

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="6"
                                class="text-center py-5">

                                <i class="bi bi-calendar-check fs-1"
                                   style="color: #65866B;">
                                </i>

                                <p class="fw-semibold mt-3 mb-1">

                                    No hay encuentros afectados

                                </p>

                                <p class="small text-muted mb-0">

                                    @if ($bloqueo->activo)

                                        No existen encuentros pendientes
                                        que coincidan con este bloqueo.

                                    @else

                                        El bloqueo se encuentra desactivado.

                                    @endif

                                </p>

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        <div class="card-footer bg-transparent">

            <span class="small text-muted">

                {{ $encuentros->count() }} encuentros afectados

            </span>

        </div>

    </div>

@endsection


{{-- MODALES DE PARTICIPANTES --}}

@push('modals')

    @foreach ($encuentros as $encuentro)

        @if ($encuentro->participantesConfirmados->isNotEmpty())

            <div class="modal fade"
                 id="modalParticipantes{{ $encuentro->id }}"
                 tabindex="-1"
                 aria-labelledby="tituloParticipantes{{ $encuentro->id }}"
                 aria-hidden="true">

                <div class="modal-dialog modal-dialog-centered
                            modal-dialog-scrollable">

                    <div class="modal-content">

                        <div class="modal-header">

                            <h2 class="modal-title fs-5"
                                id="tituloParticipantes{{ $encuentro->id }}">

                                Participantes confirmados

                            </h2>

                            <button type="button"
                                    class="btn-close"
                                    data-bs-dismiss="modal"
                                    aria-label="Cerrar">
                            </button>

                        </div>

                        <div class="modal-body">

                            <div class="mb-3">

                                <div class="fw-semibold">

                                    {{ $encuentro->titulo }}

                                </div>

                                <div class="small text-muted">

                                    {{ $encuentro->inicio_at
                                        ->setTimezone($zonaHoraria)
                                        ->format('d/m/Y H:i') }}

                                </div>

                            </div>

                            <div class="list-group list-group-flush">

                                @foreach ($encuentro->participantesConfirmados as $participante)

                                    @php

                                        $usuario = $participante->estudiante?->user;

                                    @endphp

                                    <div class="list-group-item px-0 py-3">

                                        <div class="d-flex
                                                    align-items-center gap-3">

                                            <div class="rounded-circle
                                                        d-flex
                                                        align-items-center
                                                        justify-content-center"
                                                 style="width: 42px;
                                                        height: 42px;
                                                        flex-shrink: 0;
                                                        background: #F3EBDD;
                                                        color: #704735;">

                                                <i class="bi bi-person fs-5"></i>

                                            </div>

                                            <div class="flex-grow-1">

                                                <div class="fw-semibold">

                                                    {{ $usuario?->name
                                                        ?? 'Estudiante #' . $participante->estudiante_id }}

                                                </div>

                                                @if ($usuario?->email)

                                                    <div class="small text-muted text-break">

                                                        {{ $usuario->email }}

                                                    </div>

                                                @endif

                                            </div>

                                            <span class="badge
                                                         bg-success-subtle
                                                         text-success-emphasis">

                                                Confirmado

                                            </span>

                                        </div>

                                    </div>

                                @endforeach

                            </div>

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

    @endforeach

@endpush