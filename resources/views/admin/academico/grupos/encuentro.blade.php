@extends('layouts.admin')

@section('title', $encuentro->titulo)

@section('topbar-title', 'Detalle del encuentro')

@section('content')

    @php

        $zonaHoraria = $grupo->zona_horaria;

        $inicio = \Carbon\CarbonImmutable::parse(
            $encuentro->inicio_at,
            'UTC'
        )->setTimezone($zonaHoraria);

        $fin = \Carbon\CarbonImmutable::parse(
            $encuentro->fin_at,
            'UTC'
        )->setTimezone($zonaHoraria);

        $esRecuperatorio = $encuentro->esRecuperatorio();

        $esFuturo = $encuentro->inicio_at->greaterThan($ahora);

        $haFinalizado = $encuentro->fin_at->lessThanOrEqualTo($ahora);

        $puedeSincronizar =
            $grupo->estaActivo()
            && $encuentro->estado === 'programado'
            && $esFuturo
            && !$esRecuperatorio;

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

        $estado = $estados[$encuentro->estado] ?? [
            'nombre' => $encuentro->estado,
            'clase' => 'bg-light text-dark border',
        ];

        if ($encuentro->estado === 'programado') {

            if ($haFinalizado) {

                $estado = [
                    'nombre' => 'Pendiente de finalización',
                    'clase' => 'bg-warning-subtle text-warning-emphasis',
                ];

            } elseif (!$esFuturo) {

                $estado = [
                    'nombre' => 'En curso',
                    'clase' => 'bg-info-subtle text-info-emphasis',
                ];

            }

        }

        $asistencias = [
            'pendiente' => [
                'nombre' => 'Pendiente',
                'clase' => 'bg-secondary-subtle text-secondary-emphasis',
            ],
            'presente' => [
                'nombre' => 'Presente',
                'clase' => 'bg-success-subtle text-success-emphasis',
            ],
            'ausente' => [
                'nombre' => 'Ausente',
                'clase' => 'bg-danger-subtle text-danger-emphasis',
            ],
            'justificado' => [
                'nombre' => 'Justificado',
                'clase' => 'bg-warning-subtle text-warning-emphasis',
            ],
            'no_aplica' => [
                'nombre' => 'No aplica',
                'clase' => 'bg-light text-dark border',
            ],
        ];

        $motivosFinalizacion = [
            'realizado' => 'Encuentro realizado',
            'ausencia_total_estudiantes' => 'Ausencia total de estudiantes',
            'ausencia_profesora' => 'Ausencia de la profesora',
        ];

        $totalParticipantes = $participantes->count();

        $presentes = $participantes->where('asistencia', 'presente')->count();

        $ausentes = $participantes->where('asistencia', 'ausente')->count();

        $justificados = $participantes->where('asistencia', 'justificado')->count();

        $pendientes = $participantes->where('asistencia', 'pendiente')->count();

        $noAplica = $participantes->where('asistencia', 'no_aplica')->count();

        $tarjetas = [
            [
                'titulo' => 'Participantes confirmados',
                'cantidad' => $totalParticipantes,
                'icono' => 'bi-people',
                'color' => '#704735',
            ],
            [
                'titulo' => 'Presentes',
                'cantidad' => $presentes,
                'icono' => 'bi-person-check',
                'color' => '#65866B',
            ],
            [
                'titulo' => 'Ausentes',
                'cantidad' => $ausentes,
                'icono' => 'bi-person-x',
                'color' => '#B85C50',
            ],
            [
                'titulo' => 'Justificados',
                'cantidad' => $justificados,
                'icono' => 'bi-person-exclamation',
                'color' => '#C69B52',
            ],
        ];

        $formatearFecha = function ($fecha) use ($zonaHoraria) {

            return $fecha
                ? \Carbon\CarbonImmutable::parse($fecha, 'UTC')
                    ->setTimezone($zonaHoraria)
                    ->format('d/m/Y H:i')
                : '—';

        };

    @endphp


    {{-- ENCABEZADO --}}

    <div class="admin-page-header">

        <div>

            <span class="admin-page-eyebrow">
                Gestión académica / Grupos / Encuentros
            </span>

            <div class="d-flex flex-wrap align-items-center gap-3">

                <h1 class="admin-page-title mb-0">

                    {{ $encuentro->titulo }}

                </h1>

                <span class="badge {{ $estado['clase'] }}">

                    {{ $estado['nombre'] }}

                </span>

                @if ($esRecuperatorio)

                    <span class="badge bg-info-subtle text-info-emphasis">

                        Recuperatorio

                    </span>

                @endif

            </div>

            <p class="admin-page-description mt-2">

                {{ $grupo->nombre }}

                ·

                {{ $inicio->format('d/m/Y') }}

                ·

                {{ $inicio->format('H:i') }}
                –
                {{ $fin->format('H:i') }}

            </p>

        </div>

        <div class="admin-page-actions">

            <a href="{{ route(
                'admin.academico.grupos.encuentros.index',
                $grupo->id
            ) }}"
               class="btn btn-outline-secondary">

                <i class="bi bi-arrow-left me-2"></i>
                Volver a encuentros

            </a>

            @if ($puedeSincronizar)

                <form method="POST"
                      action="{{ route(
                          'admin.academico.grupos.encuentros.sincronizar',
                          [$grupo->id, $encuentro->id]
                      ) }}"
                      id="formSincronizar">

                    @csrf

                    <button type="submit"
                            class="btn btn-primary">

                        <i class="bi bi-arrow-repeat me-2"></i>
                        Sincronizar participantes

                    </button>

                </form>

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


    <div class="row g-4 mb-4">


        {{-- INFORMACIÓN GENERAL --}}

        <div class="col-12 col-xl-8">

            <div class="card h-100">

                <div class="card-header bg-transparent py-3">

                    <h2 class="h5 mb-0">

                        <i class="bi bi-info-circle me-2"></i>
                        Información del encuentro

                    </h2>

                </div>

                <div class="card-body p-4">

                    <div class="row g-4">

                        <div class="col-12 col-md-6">

                            <div class="small text-muted mb-1">
                                Título
                            </div>

                            <div class="fw-semibold">

                                {{ $encuentro->titulo }}

                            </div>

                        </div>

                        <div class="col-12 col-md-6">

                            <div class="small text-muted mb-1">
                                Grupo
                            </div>

                            <a href="{{ route(
                                'admin.academico.grupos.show',
                                $grupo->id
                            ) }}"
                               class="fw-semibold text-decoration-none"
                               style="color: var(--fc-cafe);">

                                {{ $grupo->nombre }}

                            </a>

                        </div>

                        <div class="col-6 col-md-4">

                            <div class="small text-muted mb-1">
                                Modalidad
                            </div>

                            <div class="fw-semibold">

                                Grupal

                            </div>

                        </div>

                        <div class="col-6 col-md-4">

                            <div class="small text-muted mb-1">
                                Tipo de encuentro
                            </div>

                            <div class="fw-semibold">

                                {{ $esRecuperatorio
                                    ? 'Recuperatorio'
                                    : 'Ordinario' }}

                            </div>

                        </div>

                        <div class="col-6 col-md-4">

                            <div class="small text-muted mb-1">
                                Origen
                            </div>

                            <div class="fw-semibold">

                                {{ $encuentro->origen === 'automatico'
                                    ? 'Automático'
                                    : 'Administración' }}

                            </div>

                        </div>

                        <div class="col-12 col-md-4">

                            <div class="small text-muted mb-1">
                                Fecha
                            </div>

                            <div class="fw-semibold">

                                {{ $inicio->format('d/m/Y') }}

                            </div>

                            <div class="small text-muted">

                                {{ ucfirst(
                                    $inicio->locale('es')->translatedFormat('l')
                                ) }}

                            </div>

                        </div>

                        <div class="col-6 col-md-4">

                            <div class="small text-muted mb-1">
                                Hora de inicio
                            </div>

                            <div class="fw-semibold">

                                {{ $inicio->format('H:i') }}

                            </div>

                        </div>

                        <div class="col-6 col-md-4">

                            <div class="small text-muted mb-1">
                                Hora de finalización
                            </div>

                            <div class="fw-semibold">

                                {{ $fin->format('H:i') }}

                                @if ($inicio->toDateString() !== $fin->toDateString())

                                    <span class="small text-muted">

                                        ({{ $fin->format('d/m/Y') }})

                                    </span>

                                @endif

                            </div>

                        </div>

                        <div class="col-6 col-md-4">

                            <div class="small text-muted mb-1">
                                Duración
                            </div>

                            <div class="fw-semibold">

                                {{ $encuentro->duracion_minutos }} minutos

                            </div>

                        </div>

                        <div class="col-6 col-md-4">

                            <div class="small text-muted mb-1">
                                Descanso posterior
                            </div>

                            <div class="fw-semibold">

                                {{ $encuentro->descanso_minutos }} minutos

                            </div>

                        </div>

                        <div class="col-12 col-md-4">

                            <div class="small text-muted mb-1">
                                Zona horaria
                            </div>

                            <div class="fw-semibold text-break">

                                {{ $zonaHoraria }}

                            </div>

                        </div>

                        @if ($esRecuperatorio)

                            <div class="col-12">

                                <div class="alert alert-info small mb-0">

                                    <i class="bi bi-calendar2-check me-2"></i>

                                    Este encuentro corresponde a la
                                    recuperación de una clase anterior.

                                    <a href="{{ route(
                                        'admin.academico.grupos.encuentros.show',
                                        [
                                            $grupo->id,
                                            $encuentro->encuentro_recuperado_id
                                        ]
                                    ) }}"
                                       class="alert-link">

                                        Consultar encuentro original.

                                    </a>

                                </div>

                            </div>

                        @endif

                        <div class="col-12">

                            <div class="small text-muted mb-2">
                                Descripción
                            </div>

                            <div class="text-break"
                                 style="white-space: pre-wrap;">{{ $encuentro->descripcion ?: 'Sin descripción.' }}</div>

                        </div>

                    </div>

                </div>

            </div>

        </div>


        {{-- ESTADO Y REUNIÓN --}}

        <div class="col-12 col-xl-4">

            <div class="card h-100">

                <div class="card-header bg-transparent py-3">

                    <h2 class="h5 mb-0">

                        <i class="bi bi-camera-video me-2"></i>
                        Estado y reunión

                    </h2>

                </div>

                <div class="card-body p-4">

                    <div class="small text-muted mb-2">
                        Estado actual
                    </div>

                    <span class="badge {{ $estado['clase'] }}">

                        {{ $estado['nombre'] }}

                    </span>

                    <hr>

                    <div class="small text-muted mb-2">
                        Enlace de reunión
                    </div>

                    @if ($encuentro->enlace_reunion)

                        <a href="{{ $encuentro->enlace_reunion }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="btn btn-primary w-100">

                            <i class="bi bi-camera-video me-2"></i>
                            Abrir reunión

                            <i class="bi bi-box-arrow-up-right ms-2"></i>

                        </a>

                    @else

                        <div class="small text-muted">

                            No hay un enlace de reunión configurado
                            para este encuentro.

                        </div>

                    @endif

                    <hr>

                    <div class="fw-semibold mb-3">
                        Registro de asistencia
                    </div>

                    <div class="d-flex justify-content-between mb-2">

                        <span class="small text-muted">
                            Pendientes
                        </span>

                        <strong>{{ $pendientes }}</strong>

                    </div>

                    <div class="d-flex justify-content-between mb-2">

                        <span class="small text-muted">
                            Presentes
                        </span>

                        <strong class="text-success">

                            {{ $presentes }}

                        </strong>

                    </div>

                    <div class="d-flex justify-content-between mb-2">

                        <span class="small text-muted">
                            Ausentes
                        </span>

                        <strong class="text-danger">

                            {{ $ausentes }}

                        </strong>

                    </div>

                    <div class="d-flex justify-content-between mb-2">

                        <span class="small text-muted">
                            Justificados
                        </span>

                        <strong style="color: #C69B52;">

                            {{ $justificados }}

                        </strong>

                    </div>

                    <div class="d-flex justify-content-between">

                        <span class="small text-muted">
                            No aplica
                        </span>

                        <strong>{{ $noAplica }}</strong>

                    </div>

                    @if ($encuentro->finalizado_at)

                        <hr>

                        <div class="small text-muted mb-1">
                            Finalización registrada
                        </div>

                        <div class="fw-semibold small mb-3">

                            {{ $formatearFecha($encuentro->finalizado_at) }}

                        </div>

                        <div class="small text-muted mb-1">
                            Resultado
                        </div>

                        <div class="fw-semibold small">

                            {{ $motivosFinalizacion[$encuentro->motivo_finalizacion]
                                ?? $encuentro->motivo_finalizacion
                                ?? '—' }}

                        </div>

                    @endif

                    @if (
                        $encuentro->estado === 'programado'
                        && $haFinalizado
                    )

                        <div class="alert alert-warning small mt-4 mb-0">

                            <i class="bi bi-hourglass-split me-1"></i>

                            El horario del encuentro ha finalizado.
                            Está pendiente el registro de su resultado
                            y asistencia.

                        </div>

                    @endif

                </div>

            </div>

        </div>

    </div>


    {{-- PARTICIPANTES --}}

    <div class="card mb-4">

        <div class="card-header bg-transparent py-3">

            <div class="d-flex flex-wrap justify-content-between
                        align-items-center gap-2">

                <div>

                    <h2 class="h5 mb-1">

                        <i class="bi bi-people me-2"></i>
                        Participantes confirmados

                    </h2>

                    <div class="small text-muted">

                        Estudiantes registrados en este encuentro.

                    </div>

                </div>

                <span class="small text-muted">

                    {{ $totalParticipantes }} participantes

                </span>

            </div>

        </div>

        <div class="table-responsive">

            <table class="table table-hover align-middle mb-0">

                <thead>

                    <tr>

                        <th class="ps-3">Estudiante</th>
                        <th>Fecha de incorporación</th>
                        <th>Origen</th>
                        <th>Asistencia</th>
                        <th class="text-end pe-3">Acciones</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse ($participantes as $participante)

                        @php

                            $usuario = $participante->estudiante?->user;

                            $asistencia = $asistencias[$participante->asistencia]
                                ?? [
                                    'nombre' => $participante->asistencia,
                                    'clase' => 'bg-light text-dark border',
                                ];

                            $origenes = [
                                'automatico' => 'Automático',
                                'administracion' => 'Administración',
                                'reserva_estudiante' => 'Estudiante',
                            ];

                        @endphp

                        <tr>

                            <td class="ps-3">

                                <div class="d-flex align-items-center gap-3">

                                    <div class="rounded-circle d-flex
                                                align-items-center
                                                justify-content-center"
                                         style="width: 40px;
                                                height: 40px;
                                                flex-shrink: 0;
                                                background: #F3EBDD;
                                                color: #704735;">

                                        <i class="bi bi-person fs-5"></i>

                                    </div>

                                    <div>

                                        <div class="fw-semibold">

                                            {{ $usuario?->name
                                                ?? 'Estudiante #' . $participante->estudiante_id }}

                                        </div>

                                        <div class="small text-muted">

                                            {{ $usuario?->email }}

                                        </div>

                                    </div>

                                </div>

                            </td>

                            <td class="small text-nowrap">

                                {{ $formatearFecha($participante->inscrito_at) }}

                            </td>

                            <td class="small">

                                {{ $origenes[$participante->origen]
                                    ?? $participante->origen }}

                            </td>

                            <td>

                                <span class="badge {{ $asistencia['clase'] }}">

                                    {{ $asistencia['nombre'] }}

                                </span>

                                @if ($participante->asistencia_registrada_at)

                                    <div class="small text-muted mt-1">

                                        {{ $formatearFecha(
                                            $participante->asistencia_registrada_at
                                        ) }}

                                    </div>

                                @endif

                            </td>

                            <td class="text-end pe-3">

                                <a href="{{ route(
                                    'admin.academico.estudiantes.historial-grupal',
                                    $participante->estudiante_id
                                ) }}"
                                   class="btn btn-sm btn-outline-secondary"
                                   title="Consultar historial grupal"
                                   aria-label="Consultar historial grupal">

                                    <i class="bi bi-clock-history"></i>

                                </a>

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="5"
                                class="text-center py-5">

                                <i class="bi bi-people fs-1"
                                   style="color: var(--fc-terracota);">
                                </i>

                                <p class="fw-semibold mt-3 mb-1">

                                    No hay participantes confirmados

                                </p>

                                <p class="small text-muted mb-0">

                                    Los estudiantes incorporados a este
                                    encuentro aparecerán en el listado.

                                </p>

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>


    {{-- OBSERVACIONES --}}

    <div class="card mb-4">

        <div class="card-header bg-transparent py-3">

            <h2 class="h5 mb-0">

                <i class="bi bi-journal-text me-2"></i>
                Observaciones administrativas

            </h2>

        </div>

        <div class="card-body p-4">

            @if ($encuentro->observaciones)

                <div class="small text-break"
                     style="white-space: pre-wrap;">{{ $encuentro->observaciones }}</div>

            @else

                <span class="small text-muted">

                    No hay observaciones registradas.

                </span>

            @endif

        </div>

    </div>

@endsection


{{-- CONFIRMAR SINCRONIZACIÓN --}}

@push('scripts')

    <script>

        document.addEventListener('DOMContentLoaded', function () {

            const formulario = document.getElementById('formSincronizar');

            if (!formulario) {

                return;

            }

            formulario.addEventListener('submit', async function (event) {

                event.preventDefault();

                const confirmado = await FCNotifications.confirmar({

                    titulo: '¿Sincronizar participantes?',

                    mensaje: 'Se incorporarán los estudiantes habilitados que todavía no estén registrados en este encuentro.',

                    icono: 'question',

                    textoConfirmar: 'Sincronizar',

                });

                if (confirmado) {

                    const boton = formulario.querySelector(
                        'button[type="submit"]'
                    );

                    boton.disabled = true;

                    boton.innerHTML =
                        '<span class="spinner-border spinner-border-sm me-2"></span>'
                        + 'Sincronizando...';

                    formulario.submit();

                }

            });

        });

    </script>

@endpush