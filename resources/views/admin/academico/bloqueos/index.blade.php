@extends('layouts.admin')

@section('title', 'Bloqueos de agenda')

@section('topbar-title', 'Bloqueos de agenda')

@section('content')

    @php

        $zonaHoraria = $configuracion->zona_horaria;

        $resumen = [
            [
                'titulo' => 'Bloqueos vigentes',
                'cantidad' => $vigentes->count(),
                'icono' => 'bi-calendar-x',
                'color' => '#B85C50',
                'descripcion' => 'Períodos bloqueados actualmente',
            ],
            [
                'titulo' => 'Bloqueos futuros',
                'cantidad' => $futuros->count(),
                'icono' => 'bi-calendar-event',
                'color' => '#A66F50',
                'descripcion' => 'Períodos programados',
            ],
            [
                'titulo' => 'Bloqueos finalizados',
                'cantidad' => $finalizados->count(),
                'icono' => 'bi-calendar-check',
                'color' => '#65866B',
                'descripcion' => 'Períodos transcurridos',
            ],
            [
                'titulo' => 'Bloqueos inactivos',
                'cantidad' => $inactivos->count(),
                'icono' => 'bi-calendar-minus',
                'color' => '#92978E',
                'descripcion' => 'Bloqueos deshabilitados',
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
                Bloqueos de agenda
            </h1>

            <p class="admin-page-description">
                Administrá los períodos en los que no se podrán
                programar nuevos encuentros.
            </p>

        </div>

        <div class="admin-page-actions">

            <a href="{{ route('admin.academico.index') }}"
               class="btn btn-outline-secondary">

                <i class="bi bi-arrow-left me-2"></i>
                Volver

            </a>

            <button type="button"
                    class="btn btn-outline-primary"
                    data-bs-toggle="modal"
                    data-bs-target="#modalBloquearDias">

                <i class="bi bi-calendar-range me-2"></i>
                Bloquear días

            </button>

            <button type="button"
                    class="btn btn-primary"
                    data-bs-toggle="modal"
                    data-bs-target="#modalBloqueo"
                    data-modo="crear">

                <i class="bi bi-plus-lg me-2"></i>
                Nuevo bloqueo

            </button>

        </div>

    </div>


    {{-- TARJETAS DE RESUMEN --}}

    <div class="row g-3 mb-4">

        @foreach ($resumen as $item)

            <div class="col-6 col-xl-3">

                <div class="card h-100">

                    <div class="card-body">

                        <div class="d-flex justify-content-between
                                    align-items-center mb-2">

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

                        <div class="small text-muted">

                            {{ $item['descripcion'] }}

                        </div>

                    </div>

                </div>

            </div>

        @endforeach

    </div>


    {{-- LISTADO DE BLOQUEOS --}}

    <div class="card mb-4">

        <div class="card-header bg-transparent py-3">

            <div class="d-flex flex-wrap justify-content-between
                        align-items-center gap-3">

                <div>

                    <h2 class="h5 mb-1">
                        Bloqueos registrados
                    </h2>

                    <div class="small text-muted">

                        <i class="bi bi-globe me-1"></i>

                        {{ $zonaHoraria }}

                    </div>

                </div>

                <div class="d-flex flex-wrap gap-2">

                    <input type="search"
                           id="buscarBloqueo"
                           class="form-control form-control-sm"
                           style="width: 220px;"
                           placeholder="Buscar bloqueo..."
                           aria-label="Buscar bloqueo">

                    <select id="filtroEstado"
                            class="form-select form-select-sm"
                            style="width: auto;"
                            aria-label="Filtrar por estado">

                        <option value="todos">
                            Todos los estados
                        </option>

                        <option value="vigente">
                            Vigentes
                        </option>

                        <option value="futuro">
                            Futuros
                        </option>

                        <option value="finalizado">
                            Finalizados
                        </option>

                        <option value="inactivo">
                            Inactivos
                        </option>

                    </select>

                </div>

            </div>

        </div>

        <div class="table-responsive">

            <table class="table table-hover align-middle mb-0"
                   id="tablaBloqueos">

                <thead>

                    <tr>

                        <th class="ps-3">Inicio</th>
                        <th>Finalización</th>
                        <th>Motivo</th>
                        <th>Estado</th>
                        <th class="text-end pe-3">Acciones</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse ($bloqueos as $bloqueo)

                        @php

                            $inicio = $bloqueo->inicio_at
                                ->setTimezone($zonaHoraria);

                            $fin = $bloqueo->fin_at
                                ->setTimezone($zonaHoraria);

                            if (!$bloqueo->activo) {

                                $estado = 'inactivo';
                                $etiqueta = 'Inactivo';
                                $clase = 'bg-secondary-subtle text-secondary-emphasis';

                            } elseif ($bloqueo->fin_at->lessThanOrEqualTo($ahora)) {

                                $estado = 'finalizado';
                                $etiqueta = 'Finalizado';
                                $clase = 'bg-success-subtle text-success-emphasis';

                            } elseif ($bloqueo->inicio_at->greaterThan($ahora)) {

                                $estado = 'futuro';
                                $etiqueta = 'Futuro';
                                $clase = 'bg-warning-subtle text-warning-emphasis';

                            } else {

                                $estado = 'vigente';
                                $etiqueta = 'Vigente';
                                $clase = 'bg-danger-subtle text-danger-emphasis';

                            }

                        @endphp

                        <tr data-bloqueo
                            data-estado="{{ $estado }}">

                            <td class="ps-3 text-nowrap">

                                <div class="fw-semibold">

                                    {{ $inicio->format('d/m/Y') }}

                                </div>

                                <div class="small text-muted">

                                    <i class="bi bi-clock me-1"></i>

                                    {{ $inicio->format('H:i') }}

                                </div>

                            </td>

                            <td class="text-nowrap">

                                <div class="fw-semibold">

                                    {{ $fin->format('d/m/Y') }}

                                </div>

                                <div class="small text-muted">

                                    <i class="bi bi-clock me-1"></i>

                                    {{ $fin->format('H:i') }}

                                </div>

                            </td>

                            <td style="min-width: 180px;">

                                <div class="fw-medium">

                                    {{ $bloqueo->motivo ?: 'Sin motivo especificado' }}

                                </div>

                                @if ($bloqueo->observaciones)

                                    <div class="small text-muted"
                                         title="{{ $bloqueo->observaciones }}">

                                        {{ \Illuminate\Support\Str::limit($bloqueo->observaciones, 65) }}

                                    </div>

                                @endif

                            </td>

                            <td>

                                <span class="badge {{ $clase }}">

                                    {{ $etiqueta }}

                                </span>

                            </td>

                            <td class="pe-3">

                                <div class="d-flex justify-content-end
                                            flex-wrap gap-2">

                                    <button type="button"
                                            class="btn btn-sm btn-outline-secondary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalBloqueo"
                                            data-modo="editar"
                                            data-id="{{ $bloqueo->id }}"
                                            data-inicio="{{ $inicio->format('Y-m-d\TH:i:s') }}"
                                            data-fin="{{ $fin->format('Y-m-d\TH:i:s') }}"
                                            data-motivo="{{ $bloqueo->motivo }}"
                                            data-observaciones="{{ $bloqueo->observaciones }}"
                                            data-activo="{{ $bloqueo->activo ? 1 : 0 }}"
                                            data-url="{{ route('admin.academico.bloqueos.update', $bloqueo->id) }}">

                                        <i class="bi bi-pencil me-1"></i>
                                        Editar

                                    </button>

                                    @if ($bloqueo->activo)

                                        <a href="{{ route('admin.academico.bloqueos.afectados', $bloqueo->id) }}"
                                           class="btn btn-sm btn-outline-primary">

                                            <i class="bi bi-calendar-week me-1"></i>
                                            Encuentros

                                        </a>

                                        <form method="POST"
                                              action="{{ route('admin.academico.bloqueos.desactivar', $bloqueo->id) }}"
                                              data-confirmar
                                              data-titulo="¿Desactivar bloqueo?"
                                              data-mensaje="El período dejará de estar bloqueado."
                                              data-texto="Desactivar">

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
                                              action="{{ route('admin.academico.bloqueos.activar', $bloqueo->id) }}"
                                              data-confirmar
                                              data-titulo="¿Activar bloqueo?"
                                              data-mensaje="El período volverá a estar bloqueado."
                                              data-texto="Activar">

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

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="5"
                                class="text-center py-5 text-muted">

                                <i class="bi bi-calendar-check fs-1"></i>

                                <p class="mt-3 mb-1 fw-semibold">

                                    No hay bloqueos registrados

                                </p>

                                <p class="small mb-0">

                                    Los períodos bloqueados aparecerán aquí.

                                </p>

                            </td>

                        </tr>

                    @endforelse

                    <tr id="sinResultados" class="d-none">

                        <td colspan="5"
                            class="text-center py-4 text-muted">

                            No se encontraron bloqueos
                            con los filtros seleccionados.

                        </td>

                    </tr>

                </tbody>

            </table>

        </div>

        <div class="card-footer bg-transparent">

            <span class="small text-muted"
                  id="cantidadResultados">

                {{ $bloqueos->count() }} bloqueos registrados

            </span>

        </div>

    </div>


    {{-- INFORMACIÓN --}}

    <div class="alert alert-light border mb-4">

        <div class="d-flex align-items-start gap-3">

            <i class="bi bi-info-circle fs-5"></i>

            <div>

                <strong>
                    Funcionamiento de los bloqueos
                </strong>

                <p class="small mt-1 mb-0">

                    Los bloqueos tienen prioridad sobre las
                    disponibilidades semanales e impiden programar
                    nuevos encuentros durante el período seleccionado.

                    Los encuentros previamente programados no se
                    cancelan automáticamente. Podés consultarlos
                    mediante el botón Encuentros.

                </p>

            </div>

        </div>

    </div>

@endsection


{{-- MODALES --}}

@push('modals')

    {{-- CREAR Y EDITAR BLOQUEO --}}

    <div class="modal fade"
         id="modalBloqueo"
         tabindex="-1"
         aria-labelledby="tituloModalBloqueo"
         aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered modal-lg">

            <div class="modal-content">

                <form method="POST"
                      id="formBloqueo"
                      action="{{ route('admin.academico.bloqueos.store') }}">

                    @csrf

                    <input type="hidden"
                           name="_method"
                           id="metodoBloqueo"
                           value="PUT"
                           disabled>

                    <div class="modal-header">

                        <h2 class="modal-title fs-5"
                            id="tituloModalBloqueo">

                            Nuevo bloqueo

                        </h2>

                        <button type="button"
                                class="btn-close"
                                data-bs-dismiss="modal"
                                aria-label="Cerrar">
                        </button>

                    </div>

                    <div class="modal-body">

                        <div class="row g-3 mb-3">

                            <div class="col-12 col-md-6">

                                <label for="bloqueoInicio"
                                       class="form-label fw-semibold">

                                    Fecha y hora de inicio

                                </label>

                                <input type="datetime-local"
                                       name="inicio_at"
                                       id="bloqueoInicio"
                                       class="form-control"
                                       step="1"
                                       required>

                                <div class="invalid-feedback"
                                     data-error="inicio_at">
                                </div>

                            </div>

                            <div class="col-12 col-md-6">

                                <label for="bloqueoFin"
                                       class="form-label fw-semibold">

                                    Fecha y hora de finalización

                                </label>

                                <input type="datetime-local"
                                       name="fin_at"
                                       id="bloqueoFin"
                                       class="form-control"
                                       step="1"
                                       required>

                                <div class="invalid-feedback"
                                     data-error="fin_at">
                                </div>

                            </div>

                        </div>

                        <div class="mb-3">

                            <label for="bloqueoMotivo"
                                   class="form-label fw-semibold">

                                Motivo

                            </label>

                            <input type="text"
                                   name="motivo"
                                   id="bloqueoMotivo"
                                   class="form-control"
                                   maxlength="255"
                                   placeholder="Ej. Feriado, vacaciones, compromiso personal">

                            <div class="invalid-feedback"
                                 data-error="motivo">
                            </div>

                        </div>

                        <div class="mb-3">

                            <label for="bloqueoObservaciones"
                                   class="form-label fw-semibold">

                                Observaciones

                            </label>

                            <textarea name="observaciones"
                                      id="bloqueoObservaciones"
                                      class="form-control"
                                      rows="3"
                                      maxlength="10000"></textarea>

                            <div class="invalid-feedback"
                                 data-error="observaciones">
                            </div>

                        </div>

                        <div class="mb-3">

                            <label for="bloqueoActivo"
                                   class="form-label fw-semibold">

                                Estado

                            </label>

                            <select name="activo"
                                    id="bloqueoActivo"
                                    class="form-select"
                                    required>

                                <option value="1">Activo</option>
                                <option value="0">Inactivo</option>

                            </select>

                            <div class="invalid-feedback"
                                 data-error="activo">
                            </div>

                        </div>

                        <div class="small text-muted">

                            <i class="bi bi-globe me-1"></i>

                            Zona horaria: {{ $zonaHoraria }}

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
                            Guardar bloqueo

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>


    {{-- BLOQUEAR DÍAS COMPLETOS --}}

    <div class="modal fade"
         id="modalBloquearDias"
         tabindex="-1"
         aria-labelledby="tituloModalDias"
         aria-hidden="true">

        <div class="modal-dialog modal-dialog-centered">

            <div class="modal-content">

                <form method="POST"
                      id="formBloquearDias"
                      action="{{ route('admin.academico.bloqueos.bloquear-dias') }}">

                    @csrf

                    <div class="modal-header">

                        <h2 class="modal-title fs-5"
                            id="tituloModalDias">

                            Bloquear días completos

                        </h2>

                        <button type="button"
                                class="btn-close"
                                data-bs-dismiss="modal"
                                aria-label="Cerrar">
                        </button>

                    </div>

                    <div class="modal-body">

                        <div class="row g-3 mb-3">

                            <div class="col-6">

                                <label for="fechaDesde"
                                       class="form-label fw-semibold">

                                    Desde

                                </label>

                                <input type="date"
                                       name="fecha_desde"
                                       id="fechaDesde"
                                       class="form-control"
                                       value="{{ $ahora->setTimezone($zonaHoraria)->format('Y-m-d') }}"
                                       required>

                                <div class="invalid-feedback"
                                     data-error="fecha_desde">
                                </div>

                            </div>

                            <div class="col-6">

                                <label for="fechaHasta"
                                       class="form-label fw-semibold">

                                    Hasta

                                </label>

                                <input type="date"
                                       name="fecha_hasta"
                                       id="fechaHasta"
                                       class="form-control"
                                       value="{{ $ahora->setTimezone($zonaHoraria)->format('Y-m-d') }}"
                                       required>

                                <div class="invalid-feedback"
                                     data-error="fecha_hasta">
                                </div>

                            </div>

                        </div>

                        <div class="small text-muted mb-3">

                            <i class="bi bi-info-circle me-1"></i>

                            Ambas fechas están incluidas en el bloqueo.

                        </div>

                        <div class="mb-3">

                            <label for="diasMotivo"
                                   class="form-label fw-semibold">

                                Motivo

                            </label>

                            <input type="text"
                                   name="motivo"
                                   id="diasMotivo"
                                   class="form-control"
                                   maxlength="255"
                                   placeholder="Ej. Vacaciones">

                            <div class="invalid-feedback"
                                 data-error="motivo">
                            </div>

                        </div>

                        <div class="mb-3">

                            <label for="diasObservaciones"
                                   class="form-label fw-semibold">

                                Observaciones

                            </label>

                            <textarea name="observaciones"
                                      id="diasObservaciones"
                                      class="form-control"
                                      rows="3"
                                      maxlength="10000"></textarea>

                            <div class="invalid-feedback"
                                 data-error="observaciones">
                            </div>

                        </div>

                        <div class="small text-muted">

                            <i class="bi bi-globe me-1"></i>

                            Zona horaria: {{ $zonaHoraria }}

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

                            <i class="bi bi-calendar-x me-2"></i>
                            Bloquear período

                        </button>

                    </div>

                </form>

            </div>

        </div>

    </div>

@endpush


{{-- JAVASCRIPT --}}

@push('scripts')

    <script>

        document.addEventListener('DOMContentLoaded', function () {

            /*
            |--------------------------------------------------------------------------
            | REFERENCIAS
            |--------------------------------------------------------------------------
            */

            const modalBloqueo = document.getElementById('modalBloqueo');

            const modalDias = document.getElementById('modalBloquearDias');

            const formBloqueo = document.getElementById('formBloqueo');

            const formDias = document.getElementById('formBloquearDias');

            const metodo = document.getElementById('metodoBloqueo');

            const titulo = document.getElementById('tituloModalBloqueo');

            const rutaCrear = {{ \Illuminate\Support\Js::from(
                route('admin.academico.bloqueos.store')
            ) }};

            const rutaEditar = {{ \Illuminate\Support\Js::from(
                route('admin.academico.bloqueos.update', [
                    'bloqueo' => '__ID__',
                ])
            ) }};

            const modalAnterior = {{ \Illuminate\Support\Js::from(
                session('modal')
            ) }};

            const bloqueoAnterior = {{ \Illuminate\Support\Js::from(
                session('bloqueo_id')
            ) }};

            const datosAnteriores = {{ \Illuminate\Support\Js::from(
                session()->getOldInput()
            ) }};

            const errores = {{ \Illuminate\Support\Js::from(
                $errors->getMessages()
            ) }};

            const inicioPredeterminado = {{ \Illuminate\Support\Js::from(
                $ahora->setTimezone($zonaHoraria)->format('Y-m-d\TH:i')
            ) }};

            const finPredeterminado = {{ \Illuminate\Support\Js::from(
                $ahora->setTimezone($zonaHoraria)->addHour()->format('Y-m-d\TH:i')
            ) }};


            /*
            |--------------------------------------------------------------------------
            | FILTROS DEL LISTADO
            |--------------------------------------------------------------------------
            */

            const buscar = document.getElementById('buscarBloqueo');

            const filtro = document.getElementById('filtroEstado');

            const filas = document.querySelectorAll('tr[data-bloqueo]');

            const sinResultados = document.getElementById('sinResultados');

            const cantidadResultados = document.getElementById(
                'cantidadResultados'
            );

            function normalizar(texto) {

                return texto.toLowerCase()
                    .normalize('NFD')
                    .replace(/[\u0300-\u036f]/g, '');

            }

            function filtrarBloqueos() {

                const texto = normalizar(buscar.value.trim());

                const estado = filtro.value;

                let visibles = 0;

                filas.forEach(function (fila) {

                    const coincideTexto = normalizar(
                        fila.textContent
                    ).includes(texto);

                    const coincideEstado =
                        estado === 'todos'
                        || fila.dataset.estado === estado;

                    const mostrar = coincideTexto && coincideEstado;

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
                    visibles + ' de ' + filas.length + ' bloqueos';

            }

            buscar.addEventListener('input', filtrarBloqueos);

            filtro.addEventListener('change', filtrarBloqueos);


            /*
            |--------------------------------------------------------------------------
            | FUNCIONES DE FORMULARIOS
            |--------------------------------------------------------------------------
            */

            function limpiarErrores(formulario) {

                formulario.querySelectorAll('.is-invalid')
                    .forEach(function (campo) {

                        campo.classList.remove('is-invalid');

                    });

                formulario.querySelectorAll('[data-error]')
                    .forEach(function (elemento) {

                        elemento.textContent = '';

                    });

            }

            function cargarDatos(formulario, datos) {

                Object.entries(datos).forEach(function ([nombre, valor]) {

                    const campo = formulario.elements.namedItem(nombre);

                    if (!campo || nombre.startsWith('_')) {
                        return;
                    }

                    if (campo.type === 'datetime-local') {

                        campo.value = String(valor ?? '')
                            .replace(' ', 'T');

                    } else {

                        campo.value = valor ?? '';

                    }

                });

            }

            function mostrarErrores(formulario) {

                Object.entries(errores).forEach(function ([nombre, mensajes]) {

                    const campo = formulario.elements.namedItem(nombre);

                    if (!campo) {
                        return;
                    }

                    campo.classList.add('is-invalid');

                    const elemento = formulario.querySelector(
                        '[data-error="' + nombre + '"]'
                    );

                    if (elemento) {

                        elemento.textContent = mensajes.join(' ');

                    }

                });

            }


            /*
            |--------------------------------------------------------------------------
            | PREPARAR MODAL DE BLOQUEO
            |--------------------------------------------------------------------------
            */

            function prepararBloqueo(modo, datos = {}, url = null) {

                formBloqueo.reset();

                limpiarErrores(formBloqueo);

                if (modo === 'editar') {

                    titulo.textContent = 'Editar bloqueo';

                    formBloqueo.action = url;

                    metodo.disabled = false;

                } else {

                    titulo.textContent = 'Nuevo bloqueo';

                    formBloqueo.action = rutaCrear;

                    metodo.disabled = true;

                }

                cargarDatos(formBloqueo, {

                    inicio_at: inicioPredeterminado,

                    fin_at: finPredeterminado,

                    motivo: '',

                    observaciones: '',

                    activo: '1',

                    ...datos,

                });

            }


            /*
            |--------------------------------------------------------------------------
            | APERTURA DE MODALES
            |--------------------------------------------------------------------------
            */

            modalBloqueo.addEventListener('show.bs.modal', function (event) {

                const boton = event.relatedTarget;

                if (!boton) {
                    return;
                }

                if (boton.dataset.modo === 'editar') {

                    prepararBloqueo('editar', {

                        inicio_at: boton.dataset.inicio,

                        fin_at: boton.dataset.fin,

                        motivo: boton.dataset.motivo,

                        observaciones: boton.dataset.observaciones,

                        activo: boton.dataset.activo,

                    }, boton.dataset.url);

                } else {

                    prepararBloqueo('crear');

                }

            });

            modalDias.addEventListener('show.bs.modal', function (event) {

                if (!event.relatedTarget) {
                    return;
                }

                formDias.reset();

                limpiarErrores(formDias);

            });


            /*
            |--------------------------------------------------------------------------
            | REABRIR MODALES DESPUÉS DE ERRORES
            |--------------------------------------------------------------------------
            */

            if (modalAnterior === 'crear' || modalAnterior === 'editar') {

                const url = modalAnterior === 'editar'

                    ? rutaEditar.replace(
                        '__ID__',
                        String(bloqueoAnterior)
                    )

                    : rutaCrear;

                prepararBloqueo(
                    modalAnterior,
                    datosAnteriores,
                    url
                );

                mostrarErrores(formBloqueo);

                bootstrap.Modal
                    .getOrCreateInstance(modalBloqueo)
                    .show();

            }

            if (modalAnterior === 'dias') {

                formDias.reset();

                limpiarErrores(formDias);

                cargarDatos(formDias, datosAnteriores);

                mostrarErrores(formDias);

                bootstrap.Modal
                    .getOrCreateInstance(modalDias)
                    .show();

            }


            /*
            |--------------------------------------------------------------------------
            | CONFIRMACIONES SWEETALERT2
            |--------------------------------------------------------------------------
            */

            document.querySelectorAll('form[data-confirmar]')
                .forEach(function (formulario) {

                    formulario.addEventListener('submit', async function (event) {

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

                    });

                });

        });

    </script>

@endpush