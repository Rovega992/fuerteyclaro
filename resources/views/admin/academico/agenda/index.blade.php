@extends('layouts.admin')

@section('title', 'Agenda académica')
@section('topbar-title', 'Agenda académica')
@push('styles')
    <link rel="stylesheet" href="{{ asset('css/agenda.css') }}">
@endpush
@section('content')

    <div id="agenda-academica" data-eventos-url="{{ route('admin.schedule.eventos') }}"
        data-zona-horaria="{{ $zonaHoraria }}">

        {{-- ENCABEZADO --}}

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">

            <div>
                <h2 class="mb-1">Agenda académica</h2>

                <p class="text-muted mb-0">
                    Organización y seguimiento de los encuentros.
                </p>
            </div>

            <div class="d-flex flex-wrap gap-2">

                <a href="{{ route('admin.academico.index') }}" class="btn btn-outline-secondary">

                    <i class="bi bi-arrow-left me-1"></i>
                    Volver

                </a>

                <button type="button" id="agenda-actualizar" class="btn btn-primary">

                    <i class="bi bi-arrow-clockwise me-1"></i>
                    Actualizar

                </button>

            </div>

        </div>


        {{-- ACCESOS DIRECTOS --}}

        <div class="card mb-4">

            <div class="card-body">

                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">

                    <div class="d-flex flex-wrap gap-2">

                        <a href="{{ route('admin.academico.disponibilidades.index') }}"
                            class="btn btn-outline-primary btn-sm">

                            <i class="bi bi-clock me-1"></i>
                            Disponibilidades

                        </a>

                        <a href="{{ route('admin.academico.bloqueos.index') }}" class="btn btn-outline-primary btn-sm">

                            <i class="bi bi-calendar-x me-1"></i>
                            Bloqueos

                        </a>

                        <a href="{{ route('admin.academico.grupos.index') }}" class="btn btn-outline-primary btn-sm">

                            <i class="bi bi-people me-1"></i>
                            Grupos

                        </a>

                    </div>

                    <div class="small text-muted">

                        <i class="bi bi-globe-americas me-1"></i>

                        {{ $zonaHoraria }}

                    </div>

                </div>

            </div>

        </div>


        {{-- FILTROS --}}

        <div class="card mb-4">

            <div class="card-body">

                <div class="row g-3 align-items-end">

                    <div class="col-12 col-md-4">

                        <label for="agenda-modalidad" class="form-label">

                            Modalidad

                        </label>

                        <select id="agenda-modalidad" class="form-select">

                            <option value="">Todas las modalidades</option>

                            <option value="individual">Individual</option>

                            <option value="grupal">Grupal</option>

                            <option value="recuperatorio">Recuperatorios</option>

                        </select>

                    </div>

                    <div class="col-12 col-md-4">

                        <label for="agenda-estado" class="form-label">

                            Estado

                        </label>

                        <select id="agenda-estado" class="form-select">

                            <option value="">Todos los estados</option>

                            <option value="programado">Programado</option>

                            <option value="en_curso">En curso</option>

                            <option value="pendiente_finalizacion">
                                Pendiente de finalización
                            </option>

                            <option value="realizado">Realizado</option>

                            <option value="cancelado">Cancelado</option>

                            <option value="reprogramado">Reprogramado</option>

                            <option value="no_realizado">No realizado</option>

                        </select>

                    </div>

                    <div class="col-12 col-md-4">

                        <button type="button" id="agenda-limpiar-filtros" class="btn btn-outline-secondary w-100">

                            <i class="bi bi-funnel me-1"></i>

                            Limpiar filtros

                        </button>

                    </div>

                </div>

                <hr>

                <div class="d-flex flex-wrap gap-4">

                    <div class="form-check form-switch">

                        <input class="form-check-input" type="checkbox" role="switch" id="agenda-mostrar-disponibilidades"
                            checked>

                        <label class="form-check-label" for="agenda-mostrar-disponibilidades">

                            Mostrar disponibilidades

                        </label>

                    </div>

                    <div class="form-check form-switch">

                        <input class="form-check-input" type="checkbox" role="switch" id="agenda-mostrar-bloqueos" checked>

                        <label class="form-check-label" for="agenda-mostrar-bloqueos">

                            Mostrar bloqueos

                        </label>

                    </div>

                </div>

            </div>

        </div>


        {{-- CALENDARIO --}}

        <div class="card mb-4">

            <div class="card-body agenda-calendar-container">

                <div id="agenda-cargando" class="text-center text-muted py-5">

                    <div class="spinner-border spinner-border-sm me-2" role="status">

                        <span class="visually-hidden">
                            Cargando...
                        </span>

                    </div>

                    Cargando agenda...

                </div>

                <div id="agenda-error" class="alert alert-danger d-none" role="alert">

                    No fue posible cargar la agenda.
                    Intentá actualizar nuevamente.

                </div>

                <div id="agenda-calendario"></div>

            </div>

        </div>


        {{-- REFERENCIAS --}}

        <div class="card mb-4">

            <div class="card-body">

                <h6 class="mb-3">

                    <i class="bi bi-info-circle me-1"></i>

                    Referencias

                </h6>

                <div class="agenda-referencias">

                    <div class="agenda-referencia">

                        <span class="agenda-color" style="background-color: #A66F50;"></span>

                        Individual

                    </div>

                    <div class="agenda-referencia">

                        <span class="agenda-color" style="background-color: #65866B;"></span>

                        Grupal

                    </div>

                    <div class="agenda-referencia">

                        <span class="agenda-color" style="background-color: #64849A;"></span>

                        Recuperatorio

                    </div>

                    <div class="agenda-referencia">

                        <span class="agenda-color" style="background-color: #92978E;"></span>

                        Bloqueo

                    </div>

                    <div class="agenda-referencia">

                        <span class="agenda-color" style="background-color: #E1EBE0; border-color: #65866B;"></span>

                        Realizado

                    </div>

                    <div class="agenda-referencia">

                        <span class="agenda-color" style="background-color: #F3DFDA; border-color: #B85C50;"></span>

                        Cancelado

                    </div>

                    <div class="agenda-referencia">

                        <span class="agenda-color" style="background-color: #E2EAF0; border-color: #64849A;"></span>

                        Reprogramado

                    </div>

                    <div class="agenda-referencia">

                        <span class="agenda-color" style="background-color: #F3E7CE; border-color: #C69B52;"></span>

                        No realizado

                    </div>

                    <div class="agenda-referencia">

                        <span class="agenda-color" style="background-color: #FFFFFF; border: 2px solid #C69B52;"></span>

                        Pendiente de finalización

                    </div>

                </div>

                <hr>

                <div class="agenda-referencias">

                    <div class="agenda-referencia">

                        <span class="agenda-color" style="background-color: #D5BFA5;"></span>

                        Franja individual

                    </div>

                    <div class="agenda-referencia">

                        <span class="agenda-color" style="background-color: #A8BBA6;"></span>

                        Franja grupal

                    </div>

                </div>

                <p class="small text-muted mt-3 mb-0">

                    Las franjas de disponibilidad representan los horarios
                    semanales configurados y no necesariamente horarios
                    libres para realizar reservas.

                </p>

            </div>

        </div>

    </div>

@endsection


{{-- MODAL DE DETALLE --}}

@push('modals')
    <div class="modal fade" id="agenda-detalle-modal" tabindex="-1" aria-labelledby="agenda-detalle-titulo"
        aria-hidden="true">

        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">

            <div class="modal-content">

                <div class="modal-header">

                    <div>

                        <h5 class="modal-title" id="agenda-detalle-titulo">

                            Detalle del encuentro

                        </h5>

                        <div id="agenda-detalle-subtitulo" class="small text-muted"></div>

                    </div>

                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>

                </div>

                <div class="modal-body">

                    <div class="d-flex flex-wrap gap-2 mb-4">

                        <span id="agenda-detalle-tipo" class="badge text-bg-secondary"></span>

                        <span id="agenda-detalle-estado" class="badge text-bg-secondary"></span>

                    </div>

                    <div class="row g-3 mb-4">

                        <div class="col-md-6">

                            <div class="agenda-detalle-item">

                                <div class="agenda-detalle-label">
                                    <i class="bi bi-calendar-event me-1"></i>
                                    Fecha
                                </div>

                                <div id="agenda-detalle-fecha"></div>

                            </div>

                        </div>

                        <div class="col-md-6">

                            <div class="agenda-detalle-item">

                                <div class="agenda-detalle-label">
                                    <i class="bi bi-clock me-1"></i>
                                    Horario
                                </div>

                                <div id="agenda-detalle-horario"></div>

                            </div>

                        </div>

                        <div class="col-md-6" id="agenda-detalle-duracion-contenedor">

                            <div class="agenda-detalle-item">

                                <div class="agenda-detalle-label">
                                    Duración
                                </div>

                                <div id="agenda-detalle-duracion"></div>

                            </div>

                        </div>

                        <div class="col-md-6" id="agenda-detalle-descanso-contenedor">

                            <div class="agenda-detalle-item">

                                <div class="agenda-detalle-label">
                                    Descanso posterior
                                </div>

                                <div id="agenda-detalle-descanso"></div>

                            </div>

                        </div>

                        <div class="col-md-6" id="agenda-detalle-grupo-contenedor">

                            <div class="agenda-detalle-item">

                                <div class="agenda-detalle-label">
                                    Grupo
                                </div>

                                <div id="agenda-detalle-grupo"></div>

                            </div>

                        </div>

                        <div class="col-md-6" id="agenda-detalle-participantes-contenedor">

                            <div class="agenda-detalle-item">

                                <div class="agenda-detalle-label">
                                    Participantes confirmados
                                </div>

                                <div id="agenda-detalle-participantes"></div>

                            </div>

                        </div>

                    </div>

                    <div id="agenda-detalle-descripcion-contenedor" class="mb-3 d-none">

                        <h6>Descripción</h6>

                        <div id="agenda-detalle-descripcion" class="agenda-texto-largo"></div>

                    </div>

                    <div id="agenda-detalle-observaciones-contenedor" class="mb-3 d-none">

                        <h6>Observaciones</h6>

                        <div id="agenda-detalle-observaciones" class="agenda-texto-largo"></div>

                    </div>

                    <div class="small text-muted">

                        <i class="bi bi-globe-americas me-1"></i>

                        Zona horaria:

                        <span id="agenda-detalle-zona"></span>

                    </div>

                </div>

                <div class="modal-footer">

                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">

                        Cerrar

                    </button>

                    <a id="agenda-detalle-reunion" class="btn btn-outline-primary d-none" target="_blank"
                        rel="noopener noreferrer">

                        <i class="bi bi-camera-video me-1"></i>

                        Ingresar a la reunión

                    </a>

                    <a id="agenda-detalle-enlace" class="btn btn-primary d-none">

                        <i class="bi bi-eye me-1"></i>

                        Ver detalle

                    </a>

                </div>

            </div>

        </div>

    </div>
@endpush


{{-- RECURSOS JAVASCRIPT --}}

@push('scripts')
    <script src="{{ asset('vendor/fullcalendar/index.global.min.js') }}"></script>

    <script src="{{ asset('vendor/fullcalendar/es.global.min.js') }}"></script>

    <script src="{{ asset('js/agenda.js') }}"></script>
@endpush
