@extends('layouts.admin')

@section('title', 'Incorporar estudiante')

@section('topbar-title', 'Incorporar estudiante')

@section('content')

    {{-- ENCABEZADO --}}

    <div class="admin-page-header">

        <div>

            <span class="admin-page-eyebrow">
                Gestión académica / Grupos / Integrantes
            </span>

            <h1 class="admin-page-title">
                Incorporar estudiante
            </h1>

            <p class="admin-page-description">

                Asignación administrativa de estudiantes
                al grupo {{ $grupo->nombre }}.

            </p>

        </div>

        <div class="admin-page-actions">

            <a href="{{ route(
                'admin.academico.grupos.integrantes.index',
                $grupo->id
            ) }}"
               class="btn btn-outline-secondary">

                <i class="bi bi-arrow-left me-2"></i>
                Volver a integrantes

            </a>

        </div>

    </div>


    {{-- RESUMEN DEL GRUPO --}}

    <div class="card mb-4">

        <div class="card-header bg-transparent py-3">

            <h2 class="h5 mb-0">

                <i class="bi bi-people me-2"></i>
                Grupo de destino

            </h2>

        </div>

        <div class="card-body p-4">

            <div class="row g-3">

                <div class="col-12 col-md-4">

                    <div class="small text-muted mb-1">
                        Grupo
                    </div>

                    <div class="fw-semibold">

                        {{ $grupo->nombre }}

                    </div>

                </div>

                <div class="col-6 col-md-4">

                    <div class="small text-muted mb-1">
                        Horario semanal
                    </div>

                    <div class="fw-semibold">

                        {{ ucfirst($grupo->nombreDia()) }}

                        {{ $grupo->horarioFormateado() }}

                    </div>

                    <div class="small text-muted">

                        {{ $grupo->zona_horaria }}

                    </div>

                </div>

                <div class="col-6 col-md-4">

                    <div class="small text-muted mb-1">
                        Estado
                    </div>

                    @if ($grupo->estaActivo())

                        <span class="badge bg-success-subtle
                                     text-success-emphasis">

                            Activo

                        </span>

                    @else

                        <span class="badge bg-warning-subtle
                                     text-warning-emphasis">

                            En formación

                        </span>

                    @endif

                </div>

                <div class="col-6 col-md-4">

                    <div class="border rounded p-3 h-100">

                        <div class="small text-muted mb-1">
                            Cupos ocupados
                        </div>

                        <div class="fs-3 fw-semibold"
                             style="color: var(--fc-cafe);">

                            {{ $resumen['cupos_ocupados'] }}
                            / {{ $grupo->cupo_maximo }}

                        </div>

                    </div>

                </div>

                <div class="col-6 col-md-4">

                    <div class="border rounded p-3 h-100">

                        <div class="small text-muted mb-1">
                            Cupos disponibles
                        </div>

                        <div class="fs-3 fw-semibold"
                             style="color: #65866B;">

                            {{ $resumen['cupos_disponibles'] }}

                        </div>

                    </div>

                </div>

                <div class="col-12 col-md-4">

                    <div class="border rounded p-3 h-100">

                        <div class="small text-muted mb-1">
                            Estudiantes disponibles
                        </div>

                        <div class="fs-3 fw-semibold"
                             style="color: var(--fc-terracota);">

                            {{ $estudiantes->count() }}

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>


    {{-- INFORMACIÓN ADMINISTRATIVA --}}

    <div class="alert alert-light border mb-4">

        <div class="d-flex align-items-start gap-3">

            <i class="bi bi-info-circle fs-5"
               style="color: var(--fc-terracota);">
            </i>

            <div>

                <strong>
                    Asignación administrativa
                </strong>

                <p class="small mt-1 mb-0">

                    Se muestran los estudiantes habilitados
                    que poseen una membresía vigente y no
                    tienen actualmente un grupo asignado.

                    La incorporación no modifica las condiciones
                    ni el vencimiento de la membresía contratada.

                </p>

                @if (!$grupo->inscripciones_abiertas)

                    <p class="small mt-2 mb-0">

                        Las inscripciones de este grupo están cerradas.
                        Sin embargo, la administración puede incorporar
                        estudiantes manualmente.

                    </p>

                @endif

            </div>

        </div>

    </div>


    {{-- ERRORES --}}

    @if ($errors->any())

        <div class="alert alert-danger mb-4">

            <ul class="small mb-0">

                @foreach ($errors->all() as $error)

                    <li>{{ $error }}</li>

                @endforeach

            </ul>

        </div>

    @endif


    {{-- FORMULARIO --}}

    <form method="POST"
          action="{{ route(
              'admin.academico.grupos.integrantes.store',
              $grupo->id
          ) }}"
          id="formIncorporarEstudiante">

        @csrf

        <div class="card mb-4">

            <div class="card-header bg-transparent py-3">

                <h2 class="h5 mb-1">

                    <i class="bi bi-person-plus me-2"></i>
                    Seleccionar estudiante

                </h2>

                <div class="small text-muted">

                    Buscá por nombre o correo electrónico.

                </div>

            </div>

            @if ($estudiantes->isNotEmpty())

                <div class="card-body border-bottom">

                    <div class="input-group">

                        <span class="input-group-text bg-transparent">

                            <i class="bi bi-search"></i>

                        </span>

                        <input type="search"
                               id="buscarEstudiante"
                               class="form-control"
                               placeholder="Buscar estudiante..."
                               autocomplete="off">

                    </div>

                    <div class="small text-muted mt-2"
                         id="cantidadEstudiantes">

                        {{ $estudiantes->count() }}
                        estudiantes disponibles

                    </div>

                </div>

                <div class="table-responsive"
                     style="max-height: 420px; overflow-y: auto;">

                    <table class="table table-hover align-middle mb-0">

                        <thead class="sticky-top">

                            <tr>

                                <th class="ps-3"
                                    style="width: 55px;">

                                    <span class="visually-hidden">
                                        Seleccionar
                                    </span>

                                </th>

                                <th>Estudiante</th>
                                <th>Membresía</th>

                            </tr>

                        </thead>

                        <tbody id="tablaEstudiantes">

                            @foreach ($estudiantes as $estudiante)

                                <tr class="fila-estudiante"
                                    data-busqueda="{{ $estudiante->user?->name }} {{ $estudiante->user?->email }}">

                                    <td class="ps-3">

                                        <input type="radio"
                                               name="estudiante_id"
                                               id="estudiante_{{ $estudiante->id }}"
                                               value="{{ $estudiante->id }}"
                                               class="form-check-input selector-estudiante"
                                               data-nombre="{{ $estudiante->user?->name }}"
                                               @checked(
                                                   (string) old('estudiante_id')
                                                   === (string) $estudiante->id
                                               )
                                               required>

                                    </td>

                                    <td>

                                        <label for="estudiante_{{ $estudiante->id }}"
                                               class="d-flex align-items-center gap-3 w-100"
                                               style="cursor: pointer;">

                                            <span class="rounded-circle d-flex
                                                         align-items-center
                                                         justify-content-center"
                                                  style="width: 40px;
                                                         height: 40px;
                                                         flex-shrink: 0;
                                                         background: #F3EBDD;
                                                         color: #704735;">

                                                <i class="bi bi-person fs-5"></i>

                                            </span>

                                            <span>

                                                <span class="fw-semibold d-block">

                                                    {{ $estudiante->user?->name }}

                                                </span>

                                                <span class="small text-muted">

                                                    {{ $estudiante->user?->email }}

                                                </span>

                                            </span>

                                        </label>

                                    </td>

                                    <td>

                                        <span class="badge bg-success-subtle
                                                     text-success-emphasis">

                                            <i class="bi bi-check-circle me-1"></i>
                                            Vigente

                                        </span>

                                    </td>

                                </tr>

                            @endforeach

                            <tr id="sinResultados"
                                class="d-none">

                                <td colspan="3"
                                    class="text-center py-4 text-muted">

                                    No se encontraron estudiantes
                                    con los datos ingresados.

                                </td>

                            </tr>

                        </tbody>

                    </table>

                </div>

                <div class="card-footer bg-transparent py-3">

                    <div class="small text-muted"
                         id="estudianteSeleccionado">

                        Ningún estudiante seleccionado.

                    </div>

                </div>

            @else

                <div class="card-body text-center py-5">

                    <i class="bi bi-person-x fs-1"
                       style="color: var(--fc-terracota);">
                    </i>

                    <p class="fw-semibold mt-3 mb-1">

                        No hay estudiantes disponibles

                    </p>

                    <p class="small text-muted mb-0">

                        Actualmente no hay estudiantes habilitados,
                        con membresía vigente y sin grupo asignado.

                    </p>

                </div>

            @endif

        </div>


        {{-- OBSERVACIONES --}}

        @if ($estudiantes->isNotEmpty())

            <div class="card mb-4">

                <div class="card-header bg-transparent py-3">

                    <h2 class="h5 mb-0">

                        <i class="bi bi-journal-text me-2"></i>
                        Observaciones

                    </h2>

                </div>

                <div class="card-body p-4">

                    <label for="observaciones"
                           class="form-label fw-semibold">

                        Observaciones administrativas

                    </label>

                    <textarea name="observaciones"
                              id="observaciones"
                              class="form-control"
                              rows="4"
                              placeholder="Motivo de la incorporación u otra información relevante (opcional).">{{ old('observaciones') }}</textarea>

                </div>

            </div>

        @endif


        {{-- ACCIONES --}}

        <div class="d-flex flex-wrap justify-content-end gap-2 mb-4">

            <a href="{{ route(
                'admin.academico.grupos.integrantes.index',
                $grupo->id
            ) }}"
               class="btn btn-outline-secondary">

                Cancelar

            </a>

            @if ($estudiantes->isNotEmpty())

                <button type="submit"
                        id="btnIncorporar"
                        class="btn btn-primary"
                        disabled>

                    <i class="bi bi-person-plus me-2"></i>
                    Incorporar estudiante

                </button>

            @endif

        </div>

    </form>

@endsection


@push('scripts')

    <script>

        document.addEventListener('DOMContentLoaded', function () {

            const buscador = document.getElementById(
                'buscarEstudiante'
            );

            if (!buscador) {
                return;
            }

            const filas = Array.from(
                document.querySelectorAll('.fila-estudiante')
            );

            const selectores = Array.from(
                document.querySelectorAll('.selector-estudiante')
            );

            const cantidad = document.getElementById(
                'cantidadEstudiantes'
            );

            const sinResultados = document.getElementById(
                'sinResultados'
            );

            const seleccionado = document.getElementById(
                'estudianteSeleccionado'
            );

            const boton = document.getElementById(
                'btnIncorporar'
            );

            const formulario = document.getElementById(
                'formIncorporarEstudiante'
            );


            /*
            |--------------------------------------------------------------------------
            | NORMALIZAR TEXTO
            |--------------------------------------------------------------------------
            */

            function normalizar(texto) {

                return (texto || '')
                    .normalize('NFD')
                    .replace(/[\u0300-\u036f]/g, '')
                    .toLowerCase()
                    .trim();

            }


            /*
            |--------------------------------------------------------------------------
            | BUSCAR ESTUDIANTES
            |--------------------------------------------------------------------------
            */

            function filtrarEstudiantes() {

                const termino = normalizar(buscador.value);

                let visibles = 0;

                filas.forEach(function (fila) {

                    const coincide = normalizar(
                        fila.dataset.busqueda
                    ).includes(termino);

                    fila.classList.toggle(
                        'd-none',
                        !coincide
                    );

                    if (coincide) {
                        visibles++;
                    }

                });

                cantidad.textContent =
                    visibles + ' de ' + filas.length
                    + ' estudiantes disponibles';

                sinResultados.classList.toggle(
                    'd-none',
                    visibles !== 0
                );

            }


            /*
            |--------------------------------------------------------------------------
            | SELECCIONAR ESTUDIANTE
            |--------------------------------------------------------------------------
            */

            function actualizarSeleccion() {

                const actual = selectores.find(
                    selector => selector.checked
                );

                filas.forEach(function (fila) {

                    const radio = fila.querySelector(
                        '.selector-estudiante'
                    );

                    fila.classList.toggle(
                        'table-active',
                        radio.checked
                    );

                });

                boton.disabled = !actual;

                seleccionado.textContent = actual
                    ? 'Estudiante seleccionado: '
                        + actual.dataset.nombre
                    : 'Ningún estudiante seleccionado.';

            }


            /*
            |--------------------------------------------------------------------------
            | EVENTOS
            |--------------------------------------------------------------------------
            */

            buscador.addEventListener(
                'input',
                filtrarEstudiantes
            );

            selectores.forEach(function (selector) {

                selector.addEventListener(
                    'change',
                    actualizarSeleccion
                );

            });

            formulario.addEventListener(
                'submit',
                async function (event) {

                    event.preventDefault();

                    const actual = selectores.find(
                        selector => selector.checked
                    );

                    if (!actual) {
                        return;
                    }

                    const confirmado = await FCNotifications.confirmar({

                        titulo: '¿Incorporar estudiante?',

                        mensaje: 'Se incorporará a '
                            + actual.dataset.nombre
                            + ' al grupo seleccionado.',

                        icono: 'question',

                        textoConfirmar: 'Incorporar estudiante',

                        textoCancelar: 'Cancelar',

                    });

                    if (confirmado) {

                        boton.disabled = true;

                        formulario.submit();

                    }

                }
            );


            /*
            |--------------------------------------------------------------------------
            | INICIALIZACIÓN
            |--------------------------------------------------------------------------
            */

            actualizarSeleccion();

            filtrarEstudiantes();

        });

    </script>

@endpush