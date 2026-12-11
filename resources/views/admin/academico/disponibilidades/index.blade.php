@extends('layouts.admin')

@section('title', 'Disponibilidades semanales')

@section('topbar-title', 'Disponibilidades semanales')

@section('content')

    @php

        $activas = $disponibilidades->where('activo', true);

        $totalIndividuales = $activas
            ->where('modalidad', 'individual')
            ->count();

        $totalGrupales = $activas
            ->where('modalidad', 'grupal')
            ->count();

        $diasActivos = $activas
            ->pluck('dia_semana')
            ->unique()
            ->count();

        $porDia = $disponibilidades->groupBy('dia_semana');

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
                Disponibilidades semanales
            </h1>

            <p class="admin-page-description">
                Administrá los días y horarios disponibles para
                los encuentros individuales y grupales.
            </p>

        </div>

        <div class="admin-page-actions">

            <a href="{{ route('admin.academico.index') }}"
               class="btn btn-outline-secondary">

                <i class="bi bi-arrow-left me-2"></i>
                Volver

            </a>

            <button type="button"
                    class="btn btn-primary"
                    data-bs-toggle="modal"
                    data-bs-target="#modalDisponibilidad"
                    data-modo="crear">

                <i class="bi bi-plus-lg me-2"></i>
                Nueva disponibilidad

            </button>

        </div>

    </div>


    {{-- ======================================================
         RESUMEN
         ====================================================== --}}

    <div class="row g-3 mb-4">

        <div class="col-6 col-xl-3">

            <div class="card h-100">

                <div class="card-body">

                    <div class="small text-muted mb-2">
                        Días habilitados
                    </div>

                    <div class="fs-2 fw-semibold"
                         style="color: var(--fc-cafe);">

                        {{ $diasActivos }} / 7

                    </div>

                    <div class="small text-muted">
                        Días con horarios activos
                    </div>

                </div>

            </div>

        </div>

        <div class="col-6 col-xl-3">

            <div class="card h-100">

                <div class="card-body">

                    <div class="small text-muted mb-2">
                        Franjas individuales
                    </div>

                    <div class="fs-2 fw-semibold"
                         style="color: var(--fc-cafe);">

                        {{ $totalIndividuales }}

                    </div>

                    <div class="small text-muted">
                        Disponibilidades activas
                    </div>

                </div>

            </div>

        </div>

        <div class="col-6 col-xl-3">

            <div class="card h-100">

                <div class="card-body">

                    <div class="small text-muted mb-2">
                        Franjas grupales
                    </div>

                    <div class="fs-2 fw-semibold"
                         style="color: var(--fc-cafe);">

                        {{ $totalGrupales }}

                    </div>

                    <div class="small text-muted">
                        Disponibilidades activas
                    </div>

                </div>

            </div>

        </div>

        <div class="col-6 col-xl-3">

            <div class="card h-100">

                <div class="card-body">

                    <div class="small text-muted mb-2">
                        Franjas inactivas
                    </div>

                    <div class="fs-2 fw-semibold"
                         style="color: var(--fc-cafe);">

                        {{ $disponibilidades->where('activo', false)->count() }}

                    </div>

                    <div class="small text-muted">
                        Horarios deshabilitados
                    </div>

                </div>

            </div>

        </div>

    </div>


    {{-- ======================================================
         CONFIGURACIÓN VIGENTE
         ====================================================== --}}

    <div class="card mb-4">

        <div class="card-body">

            <div class="d-flex flex-wrap align-items-center
                        justify-content-between gap-3">

                <div class="d-flex flex-wrap gap-4">

                    <div>

                        <div class="small text-muted">
                            Encuentro individual
                        </div>

                        <strong>
                            {{ $configuracion->duracion_individual_minutos }} min
                        </strong>

                    </div>

                    <div>

                        <div class="small text-muted">
                            Encuentro grupal
                        </div>

                        <strong>
                            {{ $configuracion->duracion_grupal_minutos }} min
                        </strong>

                    </div>

                    <div>

                        <div class="small text-muted">
                            Descanso
                        </div>

                        <strong>
                            {{ $configuracion->descanso_minutos }} min
                        </strong>

                    </div>

                    <div>

                        <div class="small text-muted">
                            Zona horaria
                        </div>

                        <strong>
                            {{ $configuracion->zona_horaria }}
                        </strong>

                    </div>

                </div>

                <a href="{{ route('admin.academico.configuracion.index') }}"
                   class="btn btn-sm btn-outline-secondary">

                    <i class="bi bi-gear me-2"></i>
                    Configuración

                </a>

            </div>

        </div>

    </div>


    {{-- ======================================================
         DISTRIBUCIÓN SEMANAL
         ====================================================== --}}

    <div class="row g-3 mb-4">

        @foreach ($diasSemana as $dia => $nombre)

            @php

                $franjas = $porDia->get($dia, collect());

                $franjasActivas = $franjas
                    ->where('activo', true)
                    ->count();

            @endphp

            <div class="col-12 col-md-6 col-xl-4">

                <section class="card h-100">

                    {{-- ENCABEZADO DEL DÍA --}}

                    <div class="card-header bg-transparent py-3">

                        <div class="d-flex justify-content-between
                                    align-items-center gap-2">

                            <div>

                                <h2 class="h5 mb-1">

                                    {{ ucfirst($nombre) }}

                                </h2>

                                @if ($franjasActivas > 0)

                                    <span class="small text-success">

                                        <i class="bi bi-circle-fill me-1"
                                           style="font-size: 7px;"></i>

                                        {{ $franjasActivas }}
                                        {{ $franjasActivas === 1 ? 'franja activa' : 'franjas activas' }}

                                    </span>

                                @else

                                    <span class="small text-muted">

                                        <i class="bi bi-circle me-1"
                                           style="font-size: 7px;"></i>

                                        No disponible

                                    </span>

                                @endif

                            </div>

                            <button type="button"
                                    class="btn btn-sm btn-outline-primary"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalDisponibilidad"
                                    data-modo="crear"
                                    data-dia="{{ $dia }}"
                                    title="Agregar franja horaria">

                                <i class="bi bi-plus-lg"></i>

                            </button>

                        </div>

                    </div>


                    {{-- FRANJAS HORARIAS --}}

                    <div class="card-body">

                        @forelse ($franjas as $franja)

                            <div class="border rounded-3 p-3 mb-2
                                        {{ !$franja->activo ? 'opacity-75' : '' }}"

                                 style="border-left: 4px solid
                                    {{ !$franja->activo
                                        ? '#A7A7A7'
                                        : ($franja->modalidad === 'individual'
                                            ? '#A66F50'
                                            : '#65866B') }} !important;">

                                <div class="d-flex flex-wrap
                                            justify-content-between
                                            align-items-center gap-2">

                                    <div>

                                        <div class="fw-semibold">

                                            {{ substr($franja->hora_inicio, 0, 5) }}

                                            —

                                            {{ substr($franja->hora_fin, 0, 5) }}

                                        </div>

                                        <div class="small text-muted mt-1">

                                            @if ($franja->modalidad === 'individual')

                                                <i class="bi bi-person me-1"></i>
                                                Individual

                                            @else

                                                <i class="bi bi-people me-1"></i>
                                                Grupal

                                            @endif

                                        </div>

                                    </div>

                                    @if ($franja->activo)

                                        <span class="badge bg-success-subtle
                                                     text-success-emphasis">

                                            Activa

                                        </span>

                                    @else

                                        <span class="badge bg-secondary-subtle
                                                     text-secondary-emphasis">

                                            Inactiva

                                        </span>

                                    @endif

                                </div>


                                {{-- ACCIONES --}}

                                <div class="d-flex flex-wrap gap-2 mt-3">

                                    <button type="button"
                                            class="btn btn-sm btn-outline-secondary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalDisponibilidad"
                                            data-modo="editar"
                                            data-id="{{ $franja->id }}"
                                            data-dia="{{ $franja->dia_semana }}"
                                            data-inicio="{{ $franja->hora_inicio }}"
                                            data-fin="{{ $franja->hora_fin }}"
                                            data-modalidad="{{ $franja->modalidad }}"
                                            data-activo="{{ $franja->activo ? 1 : 0 }}"
                                            data-url="{{ route('admin.academico.disponibilidades.update', $franja->id) }}">

                                        <i class="bi bi-pencil me-1"></i>
                                        Editar

                                    </button>

                                    @if ($franja->activo)

                                        <form method="POST"
                                              action="{{ route('admin.academico.disponibilidades.desactivar', $franja->id) }}"
                                              data-confirmar
                                              data-titulo="¿Desactivar disponibilidad?"
                                              data-mensaje="La franja dejará de ofrecerse para nuevos encuentros.">

                                            @csrf
                                            @method('PATCH')

                                            <button type="submit"
                                                    class="btn btn-sm btn-outline-secondary">

                                                <i class="bi bi-pause-circle me-1"></i>
                                                Desactivar

                                            </button>

                                        </form>

                                    @else

                                        <form method="POST"
                                              action="{{ route('admin.academico.disponibilidades.activar', $franja->id) }}">

                                            @csrf
                                            @method('PATCH')

                                            <button type="submit"
                                                    class="btn btn-sm btn-outline-success">

                                                <i class="bi bi-play-circle me-1"></i>
                                                Activar

                                            </button>

                                        </form>

                                    @endif

                                </div>

                            </div>

                        @empty

                            <div class="text-center text-muted py-4">

                                <i class="bi bi-calendar-x fs-2"></i>

                                <p class="small mt-2 mb-0">
                                    No hay horarios registrados.
                                </p>

                            </div>

                        @endforelse

                    </div>


                    {{-- DESACTIVAR DÍA COMPLETO --}}

                    @if ($franjasActivas > 0)

                        <div class="card-footer bg-transparent py-3">

                            <form method="POST"
                                  action="{{ route('admin.academico.disponibilidades.desactivar-dia', $dia) }}"
                                  data-confirmar
                                  data-titulo="¿Desactivar el día completo?"
                                  data-mensaje="Todas las franjas activas de este día quedarán deshabilitadas.">

                                @csrf
                                @method('PATCH')

                                <button type="submit"
                                        class="btn btn-sm btn-outline-secondary w-100">

                                    <i class="bi bi-calendar-x me-2"></i>
                                    Desactivar día completo

                                </button>

                            </form>

                        </div>

                    @endif

                </section>

            </div>

        @endforeach

    </div>


    {{-- ======================================================
         INFORMACIÓN
         ====================================================== --}}

    <div class="alert alert-light border mb-4">

        <div class="d-flex align-items-start gap-3">

            <i class="bi bi-info-circle fs-5"></i>

            <div>

                <strong>Funcionamiento de las disponibilidades</strong>

                <p class="small mb-0 mt-1">

                    Las franjas horarias se repiten semanalmente.
                    No pueden superponerse entre sí, independientemente
                    de su modalidad.

                    Desactivar una disponibilidad no cancela
                    automáticamente los encuentros ya programados.

                    Para impedir reservas en fechas específicas,
                    se utilizarán los bloqueos de agenda.

                </p>

            </div>

        </div>

    </div>

@endsection


{{-- ==========================================================
     MODAL DE CREACIÓN Y EDICIÓN
     ========================================================== --}}

@push('modals')

    <div class="modal fade"
         id="modalDisponibilidad"
         tabindex="-1"
         aria-labelledby="modalDisponibilidadTitulo"
         aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content">

                <form method="POST"
                      id="formDisponibilidad"
                      action="{{ route('admin.academico.disponibilidades.store') }}">

                    @csrf

                    <input type="hidden"
                           name="_method"
                           id="disponibilidadMetodo"
                           value="PUT"
                           disabled>

                    <div class="modal-header">

                        <h2 class="modal-title fs-5"
                            id="modalDisponibilidadTitulo">

                            Nueva disponibilidad

                        </h2>

                        <button type="button"
                                class="btn-close"
                                data-bs-dismiss="modal"
                                aria-label="Cerrar">
                        </button>

                    </div>

                    <div class="modal-body">

                        <div class="mb-3">

                            <label for="disponibilidadDia"
                                   class="form-label fw-semibold">

                                Día de la semana

                            </label>

                            <select name="dia_semana"
                                    id="disponibilidadDia"
                                    class="form-select"
                                    required>

                                @foreach ($diasSemana as $dia => $nombre)

                                    <option value="{{ $dia }}">
                                        {{ ucfirst($nombre) }}
                                    </option>

                                @endforeach

                            </select>

                            <div class="invalid-feedback"
                                 data-error="dia_semana">
                            </div>

                        </div>


                        <div class="row g-3 mb-3">

                            <div class="col-6">

                                <label for="disponibilidadInicio"
                                       class="form-label fw-semibold">

                                    Hora de inicio

                                </label>

                                <input type="time"
                                       name="hora_inicio"
                                       id="disponibilidadInicio"
                                       class="form-control"
                                       required>

                                <div class="invalid-feedback"
                                     data-error="hora_inicio">
                                </div>

                            </div>

                            <div class="col-6">

                                <label for="disponibilidadFin"
                                       class="form-label fw-semibold">

                                    Hora de finalización

                                </label>

                                <input type="time"
                                       name="hora_fin"
                                       id="disponibilidadFin"
                                       class="form-control"
                                       required>

                                <div class="invalid-feedback"
                                     data-error="hora_fin">
                                </div>

                            </div>

                        </div>


                        <div class="mb-3">

                            <label for="disponibilidadModalidad"
                                   class="form-label fw-semibold">

                                Modalidad

                            </label>

                            <select name="modalidad"
                                    id="disponibilidadModalidad"
                                    class="form-select"
                                    required>

                                <option value="individual">
                                    Encuentros individuales
                                </option>

                                <option value="grupal">
                                    Encuentros grupales
                                </option>

                            </select>

                            <div class="invalid-feedback"
                                 data-error="modalidad">
                            </div>

                        </div>


                        <div class="mb-3">

                            <label for="disponibilidadActivo"
                                   class="form-label fw-semibold">

                                Estado

                            </label>

                            <select name="activo"
                                    id="disponibilidadActivo"
                                    class="form-select"
                                    required>

                                <option value="1">Activa</option>

                                <option value="0">Inactiva</option>

                            </select>

                            <div class="invalid-feedback"
                                 data-error="activo">
                            </div>

                        </div>


                        <div class="small text-muted">

                            <i class="bi bi-globe me-1"></i>

                            Zona horaria:

                            {{ $configuracion->zona_horaria }}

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

                            <i class="bi bi-check-lg me-2"></i>
                            Guardar disponibilidad

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

@endpush


{{-- ==========================================================
     JAVASCRIPT
     ========================================================== --}}

@push('scripts')

    <script>

        document.addEventListener('DOMContentLoaded', function () {

            const modal = document.getElementById(
                'modalDisponibilidad'
            );

            const formulario = document.getElementById(
                'formDisponibilidad'
            );

            const titulo = document.getElementById(
                'modalDisponibilidadTitulo'
            );

            const metodo = document.getElementById(
                'disponibilidadMetodo'
            );

            const campos = {
                dia_semana: document.getElementById('disponibilidadDia'),
                hora_inicio: document.getElementById('disponibilidadInicio'),
                hora_fin: document.getElementById('disponibilidadFin'),
                modalidad: document.getElementById('disponibilidadModalidad'),
                activo: document.getElementById('disponibilidadActivo'),
            };

            const rutaCrear = {{ \Illuminate\Support\Js::from(
                route('admin.academico.disponibilidades.store')
            ) }};

            const rutaEditar = {{ \Illuminate\Support\Js::from(
                route('admin.academico.disponibilidades.update', [
                    'disponibilidad' => '__ID__',
                ])
            ) }};


            /*
            |--------------------------------------------------------------------------
            | DATOS DE LA SOLICITUD ANTERIOR
            |--------------------------------------------------------------------------
            */

            const modalAnterior = {{ \Illuminate\Support\Js::from(
                session('modal')
            ) }};

            const disponibilidadAnterior = {{ \Illuminate\Support\Js::from(
                session('disponibilidad_id')
            ) }};

            const datosAnteriores = {{ \Illuminate\Support\Js::from(
                session()->getOldInput()
            ) }};

            const errores = {{ \Illuminate\Support\Js::from(
                $errors->getMessages()
            ) }};


            /*
            |--------------------------------------------------------------------------
            | LIMPIAR ERRORES
            |--------------------------------------------------------------------------
            */

            function limpiarErrores() {

                Object.values(campos).forEach(function (campo) {

                    campo.classList.remove('is-invalid');

                });

                modal.querySelectorAll('[data-error]')
                    .forEach(function (elemento) {

                        elemento.textContent = '';

                    });

            }


            /*
            |--------------------------------------------------------------------------
            | CARGAR DATOS
            |--------------------------------------------------------------------------
            */

            function cargarDatos(datos = {}) {

                campos.dia_semana.value =
                    datos.dia_semana ?? '1';

                campos.hora_inicio.value =
                    String(datos.hora_inicio ?? '09:00').substring(0, 5);

                campos.hora_fin.value =
                    String(datos.hora_fin ?? '12:00').substring(0, 5);

                campos.modalidad.value =
                    datos.modalidad ?? 'individual';

                campos.activo.value =
                    String(datos.activo ?? '1');

            }


            /*
            |--------------------------------------------------------------------------
            | PREPARAR MODAL
            |--------------------------------------------------------------------------
            */

            function prepararModal(modo, datos = {}, url = null) {

                formulario.reset();

                limpiarErrores();

                if (modo === 'editar') {

                    titulo.textContent = 'Editar disponibilidad';

                    formulario.action = url;

                    metodo.disabled = false;

                } else {

                    titulo.textContent = 'Nueva disponibilidad';

                    formulario.action = rutaCrear;

                    metodo.disabled = true;

                }

                cargarDatos(datos);

            }


            /*
            |--------------------------------------------------------------------------
            | APERTURA DESDE LOS BOTONES
            |--------------------------------------------------------------------------
            */

            modal.addEventListener('show.bs.modal', function (event) {

                const boton = event.relatedTarget;

                if (!boton) {
                    return;
                }

                prepararModal(

                    boton.dataset.modo || 'crear',

                    {
                        dia_semana: boton.dataset.dia,
                        hora_inicio: boton.dataset.inicio,
                        hora_fin: boton.dataset.fin,
                        modalidad: boton.dataset.modalidad,
                        activo: boton.dataset.activo,
                    },

                    boton.dataset.url

                );

            });


            /*
            |--------------------------------------------------------------------------
            | REABRIR MODAL DESPUÉS DE UN ERROR
            |--------------------------------------------------------------------------
            */

            if (modalAnterior === 'crear' || modalAnterior === 'editar') {

                const url = modalAnterior === 'editar'

                    ? rutaEditar.replace(
                        '__ID__',
                        String(disponibilidadAnterior)
                    )

                    : rutaCrear;

                prepararModal(
                    modalAnterior,
                    datosAnteriores,
                    url
                );

                Object.entries(errores).forEach(function ([nombre, mensajes]) {

                    if (!campos[nombre]) {
                        return;
                    }

                    campos[nombre].classList.add('is-invalid');

                    const elemento = modal.querySelector(
                        '[data-error="' + nombre + '"]'
                    );

                    if (elemento) {

                        elemento.textContent = mensajes.join(' ');

                    }

                });

                bootstrap.Modal.getOrCreateInstance(modal).show();

            }


            /*
            |--------------------------------------------------------------------------
            | CONFIRMACIONES SWEETALERT2
            |--------------------------------------------------------------------------
            */

            document.querySelectorAll('form[data-confirmar]')
                .forEach(function (form) {

                    form.addEventListener('submit', async function (event) {

                        event.preventDefault();

                        const confirmado = await FCNotifications.confirmar({

                            titulo: form.dataset.titulo,

                            mensaje: form.dataset.mensaje,

                            icono: 'warning',

                            textoConfirmar: 'Desactivar',

                        });

                        if (confirmado) {

                            form.submit();

                        }

                    });

                });

        });

    </script>

@endpush