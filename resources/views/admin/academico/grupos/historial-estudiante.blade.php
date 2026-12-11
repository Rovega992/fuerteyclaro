@extends('layouts.admin')

@section('title', 'Historial grupal del estudiante')

@section('topbar-title', 'Historial grupal')

@section('content')

    @php

        $usuario = $estudiante->user;

        $estados = [
            'activo' => [
                'nombre' => 'Activo',
                'clase' => 'bg-success-subtle text-success-emphasis',
            ],
            'en_gracia' => [
                'nombre' => 'En período de gracia',
                'clase' => 'bg-warning-subtle text-warning-emphasis',
            ],
            'finalizado' => [
                'nombre' => 'Finalizado',
                'clase' => 'bg-secondary-subtle text-secondary-emphasis',
            ],
        ];

        $motivosEgreso = [
            'cambio_grupo' => 'Cambio de grupo',
            'gracia_vencida' => 'Período de gracia vencido',
            'baja_administrativa' => 'Baja administrativa',
            'grupo_finalizado' => 'Grupo finalizado',
            'otro' => 'Otro motivo',
        ];

        $formatearFecha = function ($fecha, $zonaHoraria = null) {

            return $fecha
                ? \Carbon\CarbonImmutable::parse($fecha, 'UTC')
                    ->setTimezone(
                        $zonaHoraria ?: config('app.timezone', 'UTC')
                    )
                    ->format('d/m/Y H:i')
                : '—';

        };

    @endphp


    {{-- ENCABEZADO --}}

    <div class="admin-page-header">

        <div>

            <span class="admin-page-eyebrow">
                Gestión académica / Estudiantes
            </span>

            <h1 class="admin-page-title">
                Historial grupal
            </h1>

            <p class="admin-page-description">

                {{ $usuario?->name ?? 'Estudiante #' . $estudiante->id }}

            </p>

        </div>

        <div class="admin-page-actions">

            <a href="{{ route('admin.academico.grupos.index') }}"
               class="btn btn-outline-secondary">

                <i class="bi bi-arrow-left me-2"></i>
                Volver a grupos

            </a>

            @if ($resumen['tiene_grupo_asignado'])

                <a href="{{ route(
                    'admin.academico.grupos.integrantes.index',
                    $resumen['grupo_id']
                ) }}"
                   class="btn btn-outline-primary">

                    <i class="bi bi-people me-2"></i>
                    Ver grupo actual

                </a>

            @endif

        </div>

    </div>


    {{-- INFORMACIÓN DEL ESTUDIANTE --}}

    <div class="card mb-4">

        <div class="card-body p-4">

            <div class="d-flex flex-wrap align-items-center gap-3">

                <div class="rounded-circle d-flex
                            align-items-center
                            justify-content-center"
                     style="width: 72px;
                            height: 72px;
                            background: #F3EBDD;
                            color: #704735;">

                    <i class="bi bi-person fs-2"></i>

                </div>

                <div class="flex-grow-1">

                    <h2 class="h4 mb-1">

                        {{ $usuario?->name
                            ?? 'Estudiante #' . $estudiante->id }}

                    </h2>

                    <div class="small text-muted mb-2">

                        {{ $usuario?->email }}

                    </div>

                    <div class="d-flex flex-wrap gap-2">

                        @if ($resumen['tiene_acceso_academico'])

                            <span class="badge bg-success-subtle
                                         text-success-emphasis">

                                Acceso académico habilitado

                            </span>

                        @else

                            <span class="badge bg-secondary-subtle
                                         text-secondary-emphasis">

                                Acceso académico no habilitado

                            </span>

                        @endif

                        @if ($resumen['tiene_membresia_vigente'])

                            <span class="badge bg-success-subtle
                                         text-success-emphasis">

                                Membresía vigente

                            </span>

                        @else

                            <span class="badge bg-warning-subtle
                                         text-warning-emphasis">

                                Sin membresía vigente

                            </span>

                        @endif

                    </div>

                </div>

            </div>

        </div>

    </div>


    {{-- TARJETAS DE RESUMEN --}}

    <div class="row g-3 mb-4">

        <div class="col-12 col-md-4">

            <div class="card h-100">

                <div class="card-body">

                    <div class="d-flex justify-content-between mb-2">

                        <span class="small text-muted">
                            Grupo actual
                        </span>

                        <i class="bi bi-people fs-5"
                           style="color: #A66F50;">
                        </i>

                    </div>

                    <div class="fs-4 fw-semibold"
                         style="color: var(--fc-cafe);">

                        {{ $resumen['grupo_nombre'] ?? 'Sin grupo' }}

                    </div>

                </div>

            </div>

        </div>

        <div class="col-6 col-md-4">

            <div class="card h-100">

                <div class="card-body">

                    <div class="d-flex justify-content-between mb-2">

                        <span class="small text-muted">
                            Pertenencias registradas
                        </span>

                        <i class="bi bi-clock-history fs-5"
                           style="color: #704735;">
                        </i>

                    </div>

                    <div class="fs-2 fw-semibold"
                         style="color: var(--fc-cafe);">

                        {{ $historial->count() }}

                    </div>

                </div>

            </div>

        </div>

        <div class="col-6 col-md-4">

            <div class="card h-100">

                <div class="card-body">

                    <div class="d-flex justify-content-between mb-2">

                        <span class="small text-muted">
                            Pertenencias finalizadas
                        </span>

                        <i class="bi bi-archive fs-5"
                           style="color: #704735;">
                        </i>

                    </div>

                    <div class="fs-2 fw-semibold"
                         style="color: var(--fc-cafe);">

                        {{ $historial->where('estado', 'finalizado')->count() }}

                    </div>

                </div>

            </div>

        </div>

    </div>


    {{-- PERTENENCIA ACTUAL --}}

    <div class="card mb-4">

        <div class="card-header bg-transparent py-3">

            <h2 class="h5 mb-0">

                <i class="bi bi-person-check me-2"></i>
                Situación grupal actual

            </h2>

        </div>

        <div class="card-body p-4">

            @if ($resumen['tiene_grupo_asignado'])

                <div class="row g-4">

                    <div class="col-12 col-md-4">

                        <div class="small text-muted mb-1">
                            Grupo
                        </div>

                        <a href="{{ route(
                            'admin.academico.grupos.show',
                            $resumen['grupo_id']
                        ) }}"
                           class="fw-semibold text-decoration-none"
                           style="color: var(--fc-cafe);">

                            {{ $resumen['grupo_nombre'] }}

                        </a>

                    </div>

                    <div class="col-6 col-md-4">

                        <div class="small text-muted mb-1">
                            Estado de pertenencia
                        </div>

                        <span class="badge {{ $estados[$resumen['estado_pertenencia']]['clase'] }}">

                            {{ $estados[$resumen['estado_pertenencia']]['nombre'] }}

                        </span>

                    </div>

                    <div class="col-6 col-md-4">

                        <div class="small text-muted mb-1">
                            Nivel del grupo
                        </div>

                        <div class="fw-semibold">

                            {{ $resumen['grupo_nivel']
                                ? strtoupper($resumen['grupo_nivel'])
                                : 'Sin definir' }}

                        </div>

                    </div>

                    <div class="col-12 col-md-4">

                        <div class="small text-muted mb-1">
                            Horario semanal
                        </div>

                        <div class="fw-semibold">

                            {{ ucfirst($resumen['grupo_dia'] ?? '') }}

                            {{ $resumen['grupo_horario'] }}

                        </div>

                        <div class="small text-muted">

                            {{ $resumen['grupo_zona_horaria'] }}

                        </div>

                    </div>

                    <div class="col-6 col-md-4">

                        <div class="small text-muted mb-1">
                            Fecha de ingreso
                        </div>

                        <div class="fw-semibold">

                            {{ $formatearFecha(
                                $resumen['fecha_ingreso'],
                                $resumen['grupo_zona_horaria']
                            ) }}

                        </div>

                    </div>

                    <div class="col-6 col-md-4">

                        <div class="small text-muted mb-1">
                            Habilitado para participar
                        </div>

                        @if ($resumen['puede_participar'])

                            <span class="badge bg-success-subtle
                                         text-success-emphasis">

                                Sí

                            </span>

                        @else

                            <span class="badge bg-warning-subtle
                                         text-warning-emphasis">

                                No

                            </span>

                        @endif

                    </div>

                </div>

                @if ($resumen['estado_pertenencia'] === 'en_gracia')

                    <div class="alert alert-warning mt-4 mb-0">

                        <div class="fw-semibold mb-2">

                            <i class="bi bi-hourglass-split me-1"></i>
                            Período de gracia

                        </div>

                        <div class="row g-3 small">

                            <div class="col-12 col-md-6">

                                Inicio:

                                <strong>

                                    {{ $formatearFecha(
                                        $resumen['gracia_inicio_at'],
                                        $resumen['grupo_zona_horaria']
                                    ) }}

                                </strong>

                            </div>

                            <div class="col-12 col-md-6">

                                Vencimiento:

                                <strong>

                                    {{ $formatearFecha(
                                        $resumen['gracia_fin_at'],
                                        $resumen['grupo_zona_horaria']
                                    ) }}

                                </strong>

                            </div>

                        </div>

                        <p class="small mt-2 mb-0">

                            El estudiante conserva su lugar dentro
                            del grupo, pero no está habilitado para
                            participar mientras no regularice su membresía.

                        </p>

                    </div>

                @endif

            @else

                <div class="text-center py-3">

                    <i class="bi bi-person-dash fs-1"
                       style="color: var(--fc-terracota);">
                    </i>

                    <p class="fw-semibold mt-3 mb-1">

                        Sin grupo asignado

                    </p>

                    <p class="small text-muted mb-0">

                        El estudiante no posee una pertenencia
                        grupal vigente.

                    </p>

                </div>

            @endif

        </div>

    </div>


    {{-- HISTORIAL COMPLETO --}}

    <div class="card mb-4">

        <div class="card-header bg-transparent py-3">

            <h2 class="h5 mb-1">

                <i class="bi bi-clock-history me-2"></i>
                Historial de pertenencias

            </h2>

            <div class="small text-muted">

                Registro cronológico de asignaciones y desvinculaciones.

            </div>

        </div>

        <div class="table-responsive">

            <table class="table table-hover align-middle mb-0">

                <thead>

                    <tr>

                        <th class="ps-3">Grupo</th>
                        <th>Ingreso</th>
                        <th>Egreso</th>
                        <th>Estado</th>
                        <th>Motivo de egreso</th>
                        <th class="text-end pe-3">Detalle</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse ($historial as $pertenencia)

                        @php

                            $grupoHistorico = $pertenencia->grupo;

                            $zona = $grupoHistorico?->zona_horaria;

                            $estado = $estados[$pertenencia->estado]
                                ?? [
                                    'nombre' => $pertenencia->estado,
                                    'clase' => 'bg-light text-dark border',
                                ];

                        @endphp

                        <tr>

                            <td class="ps-3">

                                @if ($grupoHistorico)

                                    <a href="{{ route(
                                        'admin.academico.grupos.show',
                                        $grupoHistorico->id
                                    ) }}"
                                       class="fw-semibold text-decoration-none"
                                       style="color: var(--fc-cafe);">

                                        {{ $grupoHistorico->nombre }}

                                    </a>

                                    <div class="small text-muted">

                                        {{ ucfirst($grupoHistorico->nombreDia()) }}

                                        {{ $grupoHistorico->horarioFormateado() }}

                                    </div>

                                @else

                                    Grupo #{{ $pertenencia->grupo_id }}

                                @endif

                            </td>

                            <td class="small text-nowrap">

                                {{ $formatearFecha(
                                    $pertenencia->fecha_ingreso,
                                    $zona
                                ) }}

                            </td>

                            <td class="small text-nowrap">

                                {{ $formatearFecha(
                                    $pertenencia->fecha_egreso,
                                    $zona
                                ) }}

                            </td>

                            <td>

                                <span class="badge {{ $estado['clase'] }}">

                                    {{ $estado['nombre'] }}

                                </span>

                            </td>

                            <td class="small">

                                {{ $motivosEgreso[$pertenencia->motivo_egreso]
                                    ?? '—' }}

                            </td>

                            <td class="text-end pe-3">

                                <button type="button"
                                        class="btn btn-sm btn-outline-secondary"
                                        data-bs-toggle="modal"
                                        data-bs-target="#detallePertenencia{{ $pertenencia->id }}"
                                        title="Ver detalle"
                                        aria-label="Ver detalle">

                                    <i class="bi bi-eye"></i>

                                </button>

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="6"
                                class="text-center py-5">

                                <i class="bi bi-clock-history fs-1"
                                   style="color: var(--fc-terracota);">
                                </i>

                                <p class="fw-semibold mt-3 mb-1">

                                    Sin historial grupal

                                </p>

                                <p class="small text-muted mb-0">

                                    El estudiante todavía no registra
                                    pertenencias a grupos.

                                </p>

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

@endsection


{{-- MODALES DE DETALLE --}}

@push('modals')

    @foreach ($historial as $pertenencia)

        @php

            $zona = $pertenencia->grupo?->zona_horaria;

        @endphp

        <div class="modal fade"
             id="detallePertenencia{{ $pertenencia->id }}"
             tabindex="-1"
             aria-labelledby="tituloPertenencia{{ $pertenencia->id }}"
             aria-hidden="true">

            <div class="modal-dialog modal-dialog-centered modal-lg">

                <div class="modal-content">

                    <div class="modal-header">

                        <h2 class="modal-title fs-5"
                            id="tituloPertenencia{{ $pertenencia->id }}">

                            Detalle de pertenencia

                        </h2>

                        <button type="button"
                                class="btn-close"
                                data-bs-dismiss="modal"
                                aria-label="Cerrar">
                        </button>

                    </div>

                    <div class="modal-body p-4">

                        <div class="row g-4">

                            <div class="col-12">

                                <div class="small text-muted mb-1">
                                    Grupo
                                </div>

                                <div class="fw-semibold">

                                    {{ $pertenencia->grupo?->nombre
                                        ?? 'Grupo #' . $pertenencia->grupo_id }}

                                </div>

                            </div>

                            <div class="col-6">

                                <div class="small text-muted mb-1">
                                    Fecha de ingreso
                                </div>

                                <div class="fw-semibold">

                                    {{ $formatearFecha(
                                        $pertenencia->fecha_ingreso,
                                        $zona
                                    ) }}

                                </div>

                            </div>

                            <div class="col-6">

                                <div class="small text-muted mb-1">
                                    Fecha de egreso
                                </div>

                                <div class="fw-semibold">

                                    {{ $formatearFecha(
                                        $pertenencia->fecha_egreso,
                                        $zona
                                    ) }}

                                </div>

                            </div>

                            <div class="col-6">

                                <div class="small text-muted mb-1">
                                    Origen de la asignación
                                </div>

                                <div class="fw-semibold">

                                    {{ $pertenencia->origen === 'estudiante'
                                        ? 'Selección del estudiante'
                                        : 'Administración' }}

                                </div>

                            </div>

                            <div class="col-6">

                                <div class="small text-muted mb-1">
                                    Motivo de egreso
                                </div>

                                <div class="fw-semibold">

                                    {{ $motivosEgreso[$pertenencia->motivo_egreso]
                                        ?? '—' }}

                                </div>

                            </div>

                            <div class="col-6">

                                <div class="small text-muted mb-1">
                                    Asignado por
                                </div>

                                <div class="fw-semibold">

                                    {{ $pertenencia->usuarioAsignacion?->name
                                        ?? (
                                            $pertenencia->origen === 'estudiante'
                                                ? 'El propio estudiante'
                                                : 'Sin registro'
                                        ) }}

                                </div>

                            </div>

                            <div class="col-6">

                                <div class="small text-muted mb-1">
                                    Desvinculado por
                                </div>

                                <div class="fw-semibold">

                                    {{ $pertenencia->usuarioDesvinculacion?->name
                                        ?? '—' }}

                                </div>

                            </div>

                            @if ($pertenencia->gracia_inicio_at)

                                <div class="col-6">

                                    <div class="small text-muted mb-1">
                                        Inicio de gracia
                                    </div>

                                    <div class="fw-semibold">

                                        {{ $formatearFecha(
                                            $pertenencia->gracia_inicio_at,
                                            $zona
                                        ) }}

                                    </div>

                                </div>

                                <div class="col-6">

                                    <div class="small text-muted mb-1">
                                        Fin de gracia
                                    </div>

                                    <div class="fw-semibold">

                                        {{ $formatearFecha(
                                            $pertenencia->gracia_fin_at,
                                            $zona
                                        ) }}

                                    </div>

                                </div>

                            @endif

                            <div class="col-12">

                                <div class="small text-muted mb-2">
                                    Observaciones administrativas
                                </div>

                                <div class="border rounded p-3 small text-break"
                                     style="white-space: pre-wrap;">{{ $pertenencia->observaciones ?: 'Sin observaciones registradas.' }}</div>

                            </div>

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

    @endforeach

@endpush