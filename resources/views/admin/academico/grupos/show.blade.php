@extends('layouts.admin')

@section('title', $grupo->nombre)

@section('topbar-title', 'Detalle del grupo')

@section('content')

    @php

        $estados = [
            'borrador' => [
                'nombre' => 'Borrador',
                'clase' => 'bg-secondary-subtle text-secondary-emphasis',
            ],
            'en_formacion' => [
                'nombre' => 'En formación',
                'clase' => 'bg-warning-subtle text-warning-emphasis',
            ],
            'activo' => [
                'nombre' => 'Activo',
                'clase' => 'bg-success-subtle text-success-emphasis',
            ],
            'suspendido' => [
                'nombre' => 'Suspendido',
                'clase' => 'bg-danger-subtle text-danger-emphasis',
            ],
            'finalizado' => [
                'nombre' => 'Finalizado',
                'clase' => 'bg-light text-dark border',
            ],
        ];

        $estado = $estados[$grupo->estado];

        $ocupados = $resumen['cupos_ocupados'];

        $porcentaje = $grupo->cupo_maximo > 0 ? min(100, round(($ocupados * 100) / $grupo->cupo_maximo)) : 0;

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
                'titulo' => 'Cupos ocupados',
                'cantidad' => $ocupados . ' / ' . $grupo->cupo_maximo,
                'icono' => 'bi-people',
                'color' => '#A66F50',
            ],
            [
                'titulo' => 'Cupos disponibles',
                'cantidad' => $resumen['cupos_disponibles'],
                'icono' => 'bi-person-plus',
                'color' => '#704735',
            ],
        ];

    @endphp


    {{-- ENCABEZADO --}}

    <div class="admin-page-header">

        <div>

            <span class="admin-page-eyebrow">
                Gestión académica / Grupos
            </span>

            <div class="d-flex flex-wrap align-items-center gap-3">

                <h1 class="admin-page-title mb-0">

                    {{ $grupo->nombre }}

                </h1>

                <span class="badge {{ $estado['clase'] }}">

                    {{ $estado['nombre'] }}

                </span>

            </div>

            <p class="admin-page-description mt-2">

                Administración, configuración e integrantes del grupo.

            </p>

        </div>

        <div class="admin-page-actions">

            <a href="{{ route('admin.academico.grupos.index') }}" class="btn btn-outline-secondary">

                <i class="bi bi-arrow-left me-2"></i>
                Volver a grupos

            </a>

            @if (!$grupo->estaFinalizado())
                <a href="{{ route('admin.academico.grupos.edit', $grupo->id) }}" class="btn btn-primary">

                    <i class="bi bi-pencil me-2"></i>
                    Editar grupo

                </a>
            @endif

            <a href="{{ route('admin.academico.grupos.integrantes.index', $grupo->id) }}" class="btn btn-primary">

                <i class="bi bi-people me-2"></i>
                Administrar integrantes

            </a>
            <a href="{{ route('admin.academico.grupos.encuentros.index', $grupo->id) }}"
                class="btn btn-outline-primary">

                <i class="bi bi-calendar-week me-2"></i>
                Ver encuentros

            </a>

        </div>

    </div>


    {{-- TARJETAS DE RESUMEN --}}

    <div class="row g-3 mb-4">

        @foreach ($tarjetas as $tarjeta)
            <div class="col-6 col-xl-3">

                <div class="card h-100">

                    <div class="card-body">

                        <div
                            class="d-flex justify-content-between
                                    align-items-center gap-2 mb-2">

                            <span class="small text-muted">

                                {{ $tarjeta['titulo'] }}

                            </span>

                            <i class="bi {{ $tarjeta['icono'] }} fs-5" style="color: {{ $tarjeta['color'] }};">
                            </i>

                        </div>

                        <div class="fs-2 fw-semibold" style="color: var(--fc-cafe);">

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
                        Información del grupo

                    </h2>

                </div>

                <div class="card-body p-4">

                    <div class="row g-4">

                        <div class="col-12 col-md-4">

                            <div class="small text-muted mb-1">
                                Nombre
                            </div>

                            <div class="fw-semibold">

                                {{ $grupo->nombre }}

                            </div>

                        </div>

                        <div class="col-6 col-md-4">

                            <div class="small text-muted mb-1">
                                Nivel de español
                            </div>

                            <div class="fw-semibold">

                                {{ $grupo->nivel_espanol ? strtoupper($grupo->nivel_espanol) : 'Sin definir' }}

                            </div>

                        </div>

                        <div class="col-6 col-md-4">

                            <div class="small text-muted mb-1">
                                Origen
                            </div>

                            <div class="fw-semibold">

                                {{ $grupo->origen === 'automatico' ? 'Automático' : 'Manual' }}

                            </div>

                        </div>

                        <div class="col-12 col-md-4">

                            <div class="small text-muted mb-1">
                                Día de la semana
                            </div>

                            <div class="fw-semibold">

                                {{ ucfirst($grupo->nombreDia()) }}

                            </div>

                        </div>

                        <div class="col-12 col-md-4">

                            <div class="small text-muted mb-1">
                                Horario semanal
                            </div>

                            <div class="fw-semibold">

                                {{ $grupo->horarioFormateado() }}

                            </div>

                        </div>

                        <div class="col-12 col-md-4">

                            <div class="small text-muted mb-1">
                                Zona horaria
                            </div>

                            <div class="fw-semibold text-break">

                                {{ $grupo->zona_horaria }}

                            </div>

                        </div>

                        <div class="col-6 col-md-4">

                            <div class="small text-muted mb-1">
                                Fecha de inicio
                            </div>

                            <div class="fw-semibold">

                                {{ $grupo->fecha_inicio ? \Carbon\Carbon::parse($grupo->fecha_inicio)->format('d/m/Y') : 'Sin iniciar' }}

                            </div>

                        </div>

                        <div class="col-6 col-md-4">

                            <div class="small text-muted mb-1">
                                Fecha de finalización
                            </div>

                            <div class="fw-semibold">

                                {{ $grupo->fecha_finalizacion
                                    ? \Carbon\Carbon::parse($grupo->fecha_finalizacion)->format('d/m/Y')
                                    : 'Sin finalizar' }}

                            </div>

                        </div>

                        <div class="col-6 col-md-4">

                            <div class="small text-muted mb-1">
                                Cupo mínimo
                            </div>

                            <div class="fw-semibold">

                                {{ $grupo->cupo_minimo }} estudiantes

                            </div>

                        </div>

                        <div class="col-12">

                            <div class="small text-muted mb-1">
                                Descripción
                            </div>

                            <div style="white-space: pre-wrap;">{{ $grupo->descripcion ?: 'Sin descripción.' }}</div>

                        </div>

                        <div class="col-12">

                            <div class="small text-muted mb-2">
                                Enlace de reunión
                            </div>

                            @if ($grupo->enlace_reunion)
                                <a href="{{ $grupo->enlace_reunion }}" target="_blank" rel="noopener noreferrer"
                                    class="btn btn-sm btn-outline-primary">

                                    <i class="bi bi-camera-video me-2"></i>
                                    Abrir reunión

                                    <i class="bi bi-box-arrow-up-right ms-2"></i>

                                </a>
                            @else
                                <span class="small text-muted">

                                    Sin enlace configurado.

                                </span>
                            @endif

                        </div>

                    </div>

                </div>

            </div>

        </div>


        {{-- ESTADO Y OCUPACIÓN --}}

        <div class="col-12 col-xl-4">

            <div class="card h-100">

                <div class="card-header bg-transparent py-3">

                    <h2 class="h5 mb-0">

                        <i class="bi bi-gear me-2"></i>
                        Administración

                    </h2>

                </div>

                <div class="card-body p-4">

                    {{-- OCUPACIÓN --}}

                    <div class="d-flex justify-content-between
                                align-items-center mb-2">

                        <span class="small fw-semibold">
                            Ocupación del grupo
                        </span>

                        <span class="small text-muted">

                            {{ $porcentaje }}%

                        </span>

                    </div>

                    <div class="progress mb-2" style="height: 8px;" role="progressbar" aria-label="Ocupación del grupo"
                        aria-valuenow="{{ $porcentaje }}" aria-valuemin="0" aria-valuemax="100">

                        <div class="progress-bar"
                            style="width: {{ $porcentaje }}%;
                                    background-color: #65866B;">

                        </div>

                    </div>

                    <div class="small text-muted mb-3">

                        {{ $ocupados }} de {{ $grupo->cupo_maximo }}
                        lugares ocupados.

                    </div>

                    @if ($resumen['alcanzo_cupo_minimo'])
                        <div class="small mb-3" style="color: #65866B;">

                            <i class="bi bi-check-circle me-1"></i>
                            Cupo mínimo alcanzado

                        </div>
                    @else
                        <div class="small text-muted mb-3">

                            <i class="bi bi-info-circle me-1"></i>
                            Cupo mínimo todavía no alcanzado

                        </div>
                    @endif

                    <hr>


                    {{-- INSCRIPCIONES --}}

                    <div class="d-flex justify-content-between
                                align-items-center mb-3">

                        <span class="fw-semibold">
                            Inscripciones
                        </span>

                        @if (!$grupo->inscripciones_abiertas)
                            <span
                                class="badge bg-secondary-subtle
                                         text-secondary-emphasis">

                                Cerradas

                            </span>
                        @elseif ($resumen['cupos_disponibles'] === 0)
                            <span
                                class="badge bg-warning-subtle
                                         text-warning-emphasis">

                                Sin cupo

                            </span>
                        @else
                            <span
                                class="badge bg-success-subtle
                                         text-success-emphasis">

                                Abiertas

                            </span>
                        @endif

                    </div>

                    @if ($grupo->estaEnFormacion() || $grupo->estaActivo())

                        @if ($grupo->inscripciones_abiertas)
                            <form method="POST"
                                action="{{ route('admin.academico.grupos.cerrar-inscripciones', $grupo->id) }}"
                                data-confirmar data-titulo="¿Cerrar inscripciones?"
                                data-mensaje="El grupo dejará de recibir nuevas inscripciones."
                                data-texto="Cerrar inscripciones">

                                @csrf
                                @method('PATCH')

                                <button type="submit" class="btn btn-outline-secondary w-100">

                                    <i class="bi bi-lock me-2"></i>
                                    Cerrar inscripciones

                                </button>

                            </form>
                        @else
                            <form method="POST"
                                action="{{ route('admin.academico.grupos.abrir-inscripciones', $grupo->id) }}">

                                @csrf
                                @method('PATCH')

                                <button type="submit" class="btn btn-outline-success w-100" @disabled($resumen['cupos_disponibles'] === 0)>

                                    <i class="bi bi-unlock me-2"></i>
                                    Abrir inscripciones

                                </button>

                            </form>
                        @endif

                    @endif

                    <hr>


                    {{-- CAMBIOS DE ESTADO --}}

                    <div class="fw-semibold mb-3">
                        Estado del grupo
                    </div>

                    <div class="d-grid gap-2">

                        @if ($grupo->esBorrador())
                            <button type="button" class="btn btn-primary" data-bs-toggle="modal"
                                data-bs-target="#modalFormacion">

                                <i class="bi bi-people me-2"></i>
                                Pasar a formación

                            </button>
                        @endif

                        @if ($grupo->estaEnFormacion())
                            <button type="button" class="btn btn-success" data-bs-toggle="modal"
                                data-bs-target="#modalActivar">

                                <i class="bi bi-play-circle me-2"></i>
                                Activar grupo

                            </button>
                        @endif

                        @if ($grupo->estaActivo())
                            <button type="button" class="btn btn-outline-warning" data-bs-toggle="modal"
                                data-bs-target="#modalSuspender">

                                <i class="bi bi-pause-circle me-2"></i>
                                Suspender grupo

                            </button>
                        @endif

                        @if ($grupo->estaSuspendido())
                            <button type="button" class="btn btn-success" data-bs-toggle="modal"
                                data-bs-target="#modalReactivar">

                                <i class="bi bi-play-circle me-2"></i>
                                Reactivar grupo

                            </button>
                        @endif

                        @if (!$grupo->estaFinalizado())
                            <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal"
                                data-bs-target="#modalFinalizar">

                                <i class="bi bi-archive me-2"></i>
                                Finalizar grupo

                            </button>
                        @else
                            <div class="alert alert-light border small mb-0">

                                <i class="bi bi-lock me-1"></i>

                                El grupo se encuentra finalizado.

                            </div>
                        @endif

                    </div>

                </div>

            </div>

        </div>

    </div>


    {{-- INTEGRANTES DEL GRUPO --}}

    <div class="card mb-4">

        <div class="card-header bg-transparent py-3">

            <div class="d-flex flex-wrap justify-content-between
                        align-items-center gap-2">

                <div>

                    <h2 class="h5 mb-1">

                        <i class="bi bi-people me-2"></i>
                        Integrantes del grupo

                    </h2>

                    <div class="small text-muted">

                        Estudiantes activos y en período de gracia.

                    </div>

                </div>

                <span class="small text-muted">

                    {{ $grupo->integrantesVigentes->count() }}
                    integrantes vigentes

                </span>

            </div>

        </div>

        <div class="table-responsive">

            <table class="table table-hover align-middle mb-0">

                <thead>

                    <tr>

                        <th class="ps-3">Estudiante</th>
                        <th>Fecha de ingreso</th>
                        <th>Origen</th>
                        <th>Estado</th>
                        <th class="pe-3">Fin del período de gracia</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse ($grupo->integrantesVigentes as $integrante)
                        @php

                            $usuario = $integrante->estudiante?->user;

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

                                            {{ $usuario?->name ?? 'Estudiante #' . $integrante->estudiante_id }}

                                        </div>

                                        <div class="small text-muted">

                                            {{ $usuario?->email }}

                                        </div>

                                    </div>

                                </div>

                            </td>

                            <td class="text-nowrap">

                                {{ $integrante->fecha_ingreso
                                    ? \Carbon\CarbonImmutable::parse($integrante->fecha_ingreso)->setTimezone($grupo->zona_horaria)->format('d/m/Y H:i')
                                    : '—' }}

                            </td>

                            <td>

                                {{ $integrante->origen === 'estudiante' ? 'Estudiante' : 'Administración' }}

                            </td>

                            <td>

                                @if ($integrante->estado === 'activo')
                                    <span
                                        class="badge bg-success-subtle
                                                 text-success-emphasis">

                                        Activo

                                    </span>
                                @else
                                    <span
                                        class="badge bg-warning-subtle
                                                 text-warning-emphasis">

                                        En gracia

                                    </span>
                                @endif

                            </td>

                            <td class="pe-3 text-nowrap">

                                @if ($integrante->estado === 'en_gracia' && $integrante->gracia_fin_at)
                                    {{ \Carbon\CarbonImmutable::parse($integrante->gracia_fin_at)->setTimezone($grupo->zona_horaria)->format('d/m/Y H:i') }}
                                @else
                                    <span class="text-muted">—</span>
                                @endif

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="5" class="text-center py-5">

                                <i class="bi bi-people fs-1" style="color: var(--fc-terracota);">
                                </i>

                                <p class="fw-semibold mt-3 mb-1">

                                    No hay integrantes vigentes

                                </p>

                                <p class="small text-muted mb-0">

                                    Los estudiantes incorporados al grupo
                                    aparecerán en este listado.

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

            @if ($grupo->observaciones)
                <div class="small text-break" style="white-space: pre-wrap;">{{ $grupo->observaciones }}</div>
            @else
                <span class="small text-muted">

                    No hay observaciones registradas.

                </span>
            @endif

        </div>

    </div>

@endsection


{{-- MODALES DE ADMINISTRACIÓN --}}

@push('modals')

    @php

        $operaciones = [
            [
                'id' => 'modalFormacion',
                'titulo' => 'Pasar a formación',
                'ruta' => 'formacion',
                'mostrar' => $grupo->esBorrador(),
                'descripcion' => 'El grupo pasará a formación y su horario semanal quedará establecido.',
                'inscripciones' => true,
                'motivo' => false,
                'boton' => 'Pasar a formación',
                'clase' => 'btn-primary',
            ],
            [
                'id' => 'modalActivar',
                'titulo' => 'Activar grupo',
                'ruta' => 'activar',
                'mostrar' => $grupo->estaEnFormacion(),
                'descripcion' => 'El grupo quedará activo y se registrará la fecha actual como fecha de inicio.',
                'inscripciones' => true,
                'motivo' => false,
                'boton' => 'Activar grupo',
                'clase' => 'btn-success',
            ],
            [
                'id' => 'modalSuspender',
                'titulo' => 'Suspender grupo',
                'ruta' => 'suspender',
                'mostrar' => $grupo->estaActivo(),
                'descripcion' =>
                    'El grupo quedará suspendido y se cerrarán sus inscripciones. Esta operación no cancela automáticamente los encuentros existentes ni modifica las membresías.',
                'inscripciones' => false,
                'motivo' => true,
                'boton' => 'Suspender grupo',
                'clase' => 'btn-warning',
            ],
            [
                'id' => 'modalReactivar',
                'titulo' => 'Reactivar grupo',
                'ruta' => 'reactivar',
                'mostrar' => $grupo->estaSuspendido(),
                'descripcion' => 'El grupo volverá a estar activo y conservará su horario semanal.',
                'inscripciones' => true,
                'motivo' => true,
                'boton' => 'Reactivar grupo',
                'clase' => 'btn-success',
            ],
            [
                'id' => 'modalFinalizar',
                'titulo' => 'Finalizar grupo',
                'ruta' => 'finalizar',
                'mostrar' => !$grupo->estaFinalizado(),
                'descripcion' =>
                    'Se finalizará el grupo, se cerrarán sus inscripciones y se desvincularán todos sus integrantes vigentes, incluidos aquellos en período de gracia. Los encuentros existentes deberán revisarse por separado.',
                'inscripciones' => false,
                'motivo' => true,
                'boton' => 'Finalizar definitivamente',
                'clase' => 'btn-danger',
            ],
        ];

    @endphp

    @foreach ($operaciones as $operacion)
        @if ($operacion['mostrar'])
            <div class="modal fade" id="{{ $operacion['id'] }}" tabindex="-1"
                aria-labelledby="{{ $operacion['id'] }}Titulo" aria-hidden="true">

                <div class="modal-dialog modal-dialog-centered">

                    <div class="modal-content">

                        <form method="POST"
                            action="{{ route('admin.academico.grupos.' . $operacion['ruta'], $grupo->id) }}">

                            @csrf
                            @method('PATCH')

                            <div class="modal-header">

                                <h2 class="modal-title fs-5" id="{{ $operacion['id'] }}Titulo">

                                    {{ $operacion['titulo'] }}

                                </h2>

                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar">
                                </button>

                            </div>

                            <div class="modal-body">

                                <div class="fw-semibold mb-2">

                                    {{ $grupo->nombre }}

                                </div>

                                <p class="small text-muted">

                                    {{ $operacion['descripcion'] }}

                                </p>

                                @if ($operacion['ruta'] === 'activar' && !$resumen['alcanzo_cupo_minimo'])
                                    <div class="alert alert-warning small">

                                        <i class="bi bi-info-circle me-1"></i>

                                        El grupo todavía no alcanzó
                                        el cupo mínimo previsto.

                                    </div>
                                @endif

                                @if ($operacion['ruta'] === 'finalizar')
                                    <div class="alert alert-danger small">

                                        <i class="bi bi-exclamation-triangle me-1"></i>

                                        Esta operación no puede revertirse.

                                    </div>
                                @endif

                                @if ($operacion['inscripciones'])
                                    <div class="mb-3">

                                        <label class="form-label fw-semibold" for="{{ $operacion['id'] }}Inscripciones">

                                            Inscripciones

                                        </label>

                                        <select name="inscripciones_abiertas" id="{{ $operacion['id'] }}Inscripciones"
                                            class="form-select">

                                            <option value="1">

                                                Abrir inscripciones

                                            </option>

                                            <option value="0">

                                                Mantener cerradas

                                            </option>

                                        </select>

                                    </div>
                                @endif

                                @if ($operacion['motivo'])
                                    <div class="mb-3">

                                        <label class="form-label fw-semibold" for="{{ $operacion['id'] }}Motivo">

                                            Motivo

                                        </label>

                                        <textarea name="motivo" id="{{ $operacion['id'] }}Motivo" class="form-control" rows="3"
                                            placeholder="Motivo de la operación (opcional)"></textarea>

                                    </div>
                                @endif

                            </div>

                            <div class="modal-footer">

                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">

                                    Cancelar

                                </button>

                                <button type="submit" class="btn {{ $operacion['clase'] }}">

                                    {{ $operacion['boton'] }}

                                </button>

                            </div>

                        </form>

                    </div>

                </div>

            </div>
        @endif
    @endforeach

@endpush


{{-- CONFIRMACIONES --}}

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            document.querySelectorAll('form[data-confirmar]')
                .forEach(function(formulario) {

                    formulario.addEventListener(
                        'submit',
                        async function(event) {

                            event.preventDefault();

                            const confirmado = await FCNotifications.confirmar({

                                titulo: formulario.dataset.titulo,

                                mensaje: formulario.dataset.mensaje,

                                icono: 'warning',

                                textoConfirmar: formulario.dataset.texto,

                            });

                            if (confirmado) {

                                formulario.submit();

                            }

                        }
                    );

                });

        });
    </script>
@endpush
