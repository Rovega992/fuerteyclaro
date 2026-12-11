@php

    $esEdicion = isset($grupo);

    $horarioEditable = !$esEdicion || $grupo->esBorrador();

    $disponibilidadSeleccionada = old(
        'disponibilidad_id',
        $grupo->disponibilidad_id ?? ''
    );

    $diaSeleccionado = old(
        'dia_semana',
        $grupo->dia_semana ?? ''
    );

    $nivelSeleccionado = old(
        'nivel_espanol',
        $grupo->nivel_espanol ?? ''
    );

@endphp


{{-- ERRORES DE VALIDACIÓN --}}

@if ($errors->any())

    <div class="alert alert-danger mb-4">

        <div class="fw-semibold mb-2">

            <i class="bi bi-exclamation-circle me-2"></i>
            Revisá los siguientes campos:

        </div>

        <ul class="mb-0 small">

            @foreach ($errors->all() as $error)

                <li>{{ $error }}</li>

            @endforeach

        </ul>

    </div>

@endif


{{-- INFORMACIÓN GENERAL --}}

<div class="card mb-4">

    <div class="card-header bg-transparent py-3">

        <h2 class="h5 mb-1">

            <i class="bi bi-people me-2"></i>
            Información general

        </h2>

        <div class="small text-muted">

            Identificación y características del grupo.

        </div>

    </div>

    <div class="card-body p-4">

        <div class="row g-3">

            {{-- NOMBRE --}}

            <div class="col-12 col-md-8">

                <label for="nombre"
                       class="form-label fw-semibold">

                    Nombre del grupo

                </label>

                <input type="text"
                       name="nombre"
                       id="nombre"
                       class="form-control @error('nombre') is-invalid @enderror"
                       value="{{ old('nombre', $grupo->nombre ?? '') }}"
                       maxlength="100"
                       placeholder="Ej. Conversación intermedia"
                       required>

                @error('nombre')

                    <div class="invalid-feedback">
                        {{ $message }}
                    </div>

                @enderror

            </div>


            {{-- NIVEL DE ESPAÑOL --}}

            <div class="col-12 col-md-4">

                <label for="nivel_espanol"
                       class="form-label fw-semibold">

                    Nivel de español

                </label>

                <select name="nivel_espanol"
                        id="nivel_espanol"
                        class="form-select @error('nivel_espanol') is-invalid @enderror">

                    <option value="">
                        Sin definir
                    </option>

                    @foreach ($nivelesEspanol as $nivel)

                        <option value="{{ $nivel }}"
                            @selected($nivelSeleccionado === $nivel)>

                            {{ strtoupper($nivel) }}

                        </option>

                    @endforeach

                </select>

                @error('nivel_espanol')

                    <div class="invalid-feedback">
                        {{ $message }}
                    </div>

                @enderror

            </div>


            {{-- DESCRIPCIÓN --}}

            <div class="col-12">

                <label for="descripcion"
                       class="form-label fw-semibold">

                    Descripción

                </label>

                <textarea name="descripcion"
                          id="descripcion"
                          class="form-control @error('descripcion') is-invalid @enderror"
                          rows="4"
                          maxlength="10000"
                          placeholder="Descripción y características de los encuentros...">{{ old('descripcion', $grupo->descripcion ?? '') }}</textarea>

                @error('descripcion')

                    <div class="invalid-feedback">
                        {{ $message }}
                    </div>

                @enderror

            </div>

        </div>

    </div>

</div>


{{-- HORARIO SEMANAL --}}

<div class="card mb-4">

    <div class="card-header bg-transparent py-3">

        <h2 class="h5 mb-1">

            <i class="bi bi-calendar-week me-2"></i>
            Horario semanal

        </h2>

        <div class="small text-muted">

            Día y horario habitual de los encuentros.

        </div>

    </div>

    <div class="card-body p-4">

        @if ($horarioEditable)

            @if ($disponibilidades->isEmpty())

                <div class="alert alert-warning">

                    <p class="mb-2">

                        No hay disponibilidades grupales activas.

                        Para configurar el horario de un grupo,
                        primero deberás registrar una disponibilidad.

                    </p>

                    <a href="{{ route('admin.academico.disponibilidades.index') }}"
                       class="btn btn-sm btn-outline-secondary">

                        <i class="bi bi-clock me-1"></i>
                        Administrar disponibilidades

                    </a>

                </div>

            @endif

            <div class="row g-3">

                {{-- DISPONIBILIDAD --}}

                <div class="col-12">

                    <label for="disponibilidad_id"
                           class="form-label fw-semibold">

                        Disponibilidad grupal

                    </label>

                    <select name="disponibilidad_id"
                            id="disponibilidad_id"
                            class="form-select @error('disponibilidad_id') is-invalid @enderror"
                            required>

                        <option value="">
                            Seleccionar disponibilidad
                        </option>

                        @foreach ($disponibilidades as $disponibilidad)

                            <option value="{{ $disponibilidad->id }}"
                                    data-dia="{{ $disponibilidad->dia_semana }}"
                                    data-inicio="{{ substr($disponibilidad->hora_inicio, 0, 5) }}"
                                    data-fin="{{ substr($disponibilidad->hora_fin, 0, 5) }}"
                                    @selected(
                                        (string) $disponibilidadSeleccionada
                                        === (string) $disponibilidad->id
                                    )>

                                {{ $diasSemana[$disponibilidad->dia_semana] }}

                                —

                                {{ substr($disponibilidad->hora_inicio, 0, 5) }}

                                a

                                {{ substr($disponibilidad->hora_fin, 0, 5) }}

                            </option>

                        @endforeach

                    </select>

                    @error('disponibilidad_id')

                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>

                    @enderror

                </div>


                {{-- DÍA DE LA SEMANA --}}

                <div class="col-12 col-md-4">

                    <label for="dia_semana"
                           class="form-label fw-semibold">

                        Día de la semana

                    </label>

                    <input type="hidden"
                           name="dia_semana"
                           id="dia_semana"
                           value="{{ $diaSeleccionado }}">

                    <input type="text"
                           id="diaSemanaTexto"
                           class="form-control @error('dia_semana') is-invalid @enderror"
                           value="{{ $diasSemana[$diaSeleccionado] ?? '' }}"
                           placeholder="Según disponibilidad"
                           readonly>

                    @error('dia_semana')

                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>

                    @enderror

                </div>


                {{-- HORA DE INICIO --}}

                <div class="col-6 col-md-4">

                    <label for="hora_inicio"
                           class="form-label fw-semibold">

                        Hora de inicio

                    </label>

                    <input type="time"
                           name="hora_inicio"
                           id="hora_inicio"
                           class="form-control @error('hora_inicio') is-invalid @enderror"
                           value="{{ substr(old('hora_inicio', $grupo->hora_inicio ?? ''), 0, 5) }}"
                           required>

                    @error('hora_inicio')

                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>

                    @enderror

                </div>


                {{-- HORA DE FINALIZACIÓN --}}

                <div class="col-6 col-md-4">

                    <label for="hora_fin"
                           class="form-label fw-semibold">

                        Hora de finalización

                    </label>

                    <input type="time"
                           name="hora_fin"
                           id="hora_fin"
                           class="form-control @error('hora_fin') is-invalid @enderror"
                           value="{{ substr(old('hora_fin', $grupo->hora_fin ?? ''), 0, 5) }}"
                           readonly>

                    @error('hora_fin')

                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>

                    @enderror

                </div>

            </div>

            <div class="row g-3 mt-2">

                <div class="col-12 col-md-4">

                    <div class="border rounded p-3 h-100">

                        <div class="small text-muted mb-1">
                            Duración del encuentro
                        </div>

                        <div class="fw-semibold">

                            {{ $configuracion->duracion_grupal_minutos }}
                            minutos

                        </div>

                    </div>

                </div>

                <div class="col-12 col-md-4">

                    <div class="border rounded p-3 h-100">

                        <div class="small text-muted mb-1">
                            Descanso entre encuentros
                        </div>

                        <div class="fw-semibold">

                            {{ $configuracion->descanso_minutos }}
                            minutos

                        </div>

                    </div>

                </div>

                <div class="col-12 col-md-4">

                    <div class="border rounded p-3 h-100">

                        <div class="small text-muted mb-1">
                            Zona horaria
                        </div>

                        <div class="fw-semibold text-break">

                            {{ $configuracion->zona_horaria }}

                        </div>

                    </div>

                </div>

            </div>

        @else

            {{-- HORARIO NO EDITABLE --}}

            <div class="row g-3">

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

                    <div class="fw-semibold">

                        {{ $grupo->zona_horaria }}

                    </div>

                </div>

            </div>

            <div class="alert alert-light border mt-3 mb-0">

                <i class="bi bi-lock me-2"></i>

                <span class="small">

                    El horario semanal solamente puede modificarse
                    mientras el grupo se encuentra en borrador.

                </span>

            </div>

        @endif

    </div>

</div>


{{-- CUPOS --}}

<div class="card mb-4">

    <div class="card-header bg-transparent py-3">

        <h2 class="h5 mb-1">

            <i class="bi bi-person-check me-2"></i>
            Cupos del grupo

        </h2>

        <div class="small text-muted">

            Cantidad mínima y máxima de estudiantes.

        </div>

    </div>

    <div class="card-body p-4">

        <div class="row g-3">

            <div class="col-12 col-md-6">

                <label for="cupo_minimo"
                       class="form-label fw-semibold">

                    Cupo mínimo

                </label>

                <input type="number"
                       name="cupo_minimo"
                       id="cupo_minimo"
                       class="form-control @error('cupo_minimo') is-invalid @enderror"
                       value="{{ old(
                           'cupo_minimo',
                           $grupo->cupo_minimo
                               ?? $configuracion->cupo_minimo_grupal
                       ) }}"
                       min="1"
                       max="100"
                       step="1"
                       required>

                <div class="form-text">

                    Cantidad mínima prevista para el grupo.

                </div>

                @error('cupo_minimo')

                    <div class="invalid-feedback">
                        {{ $message }}
                    </div>

                @enderror

            </div>

            <div class="col-12 col-md-6">

                <label for="cupo_maximo"
                       class="form-label fw-semibold">

                    Cupo máximo

                </label>

                <input type="number"
                       name="cupo_maximo"
                       id="cupo_maximo"
                       class="form-control @error('cupo_maximo') is-invalid @enderror"
                       value="{{ old(
                           'cupo_maximo',
                           $grupo->cupo_maximo
                               ?? $configuracion->cupo_maximo_grupal
                       ) }}"
                       min="1"
                       max="100"
                       step="1"
                       required>

                <div class="form-text">

                    Cantidad máxima de lugares disponibles.

                </div>

                @error('cupo_maximo')

                    <div class="invalid-feedback">
                        {{ $message }}
                    </div>

                @enderror

            </div>

        </div>

        @if ($esEdicion)

            <div class="border rounded p-3 mt-3">

                <div class="row g-3">

                    <div class="col-4">

                        <div class="small text-muted">
                            Activos
                        </div>

                        <div class="fs-4 fw-semibold"
                             style="color: #65866B;">

                            {{ $grupo->integrantes_activos_count }}

                        </div>

                    </div>

                    <div class="col-4">

                        <div class="small text-muted">
                            En gracia
                        </div>

                        <div class="fs-4 fw-semibold"
                             style="color: #C69B52;">

                            {{ $grupo->integrantes_en_gracia_count }}

                        </div>

                    </div>

                    <div class="col-4">

                        <div class="small text-muted">
                            Lugares ocupados
                        </div>

                        <div class="fs-4 fw-semibold"
                             style="color: var(--fc-cafe);">

                            {{ $grupo->integrantes_vigentes_count }}

                        </div>

                    </div>

                </div>

            </div>

        @endif

    </div>

</div>


{{-- ENLACE Y OBSERVACIONES --}}

<div class="card mb-4">

    <div class="card-header bg-transparent py-3">

        <h2 class="h5 mb-1">

            <i class="bi bi-camera-video me-2"></i>
            Información complementaria

        </h2>

        <div class="small text-muted">

            Acceso a los encuentros y observaciones administrativas.

        </div>

    </div>

    <div class="card-body p-4">

        <div class="row g-3">

            <div class="col-12">

                <label for="enlace_reunion"
                       class="form-label fw-semibold">

                    Enlace de reunión

                </label>

                <input type="url"
                       name="enlace_reunion"
                       id="enlace_reunion"
                       class="form-control @error('enlace_reunion') is-invalid @enderror"
                       value="{{ old('enlace_reunion', $grupo->enlace_reunion ?? '') }}"
                       maxlength="2048"
                       placeholder="https://...">

                <div class="form-text">

                    Enlace habitual de Google Meet, Zoom u otra
                    plataforma utilizada para los encuentros.

                </div>

                @error('enlace_reunion')

                    <div class="invalid-feedback">
                        {{ $message }}
                    </div>

                @enderror

            </div>

            <div class="col-12">

                <label for="observaciones"
                       class="form-label fw-semibold">

                    Observaciones internas

                </label>

                <textarea name="observaciones"
                          id="observaciones"
                          class="form-control @error('observaciones') is-invalid @enderror"
                          rows="4"
                          maxlength="10000"
                          placeholder="Información administrativa del grupo...">{{ old('observaciones', $grupo->observaciones ?? '') }}</textarea>

                @error('observaciones')

                    <div class="invalid-feedback">
                        {{ $message }}
                    </div>

                @enderror

            </div>

        </div>

    </div>

</div>


{{-- BOTONES DEL FORMULARIO --}}

<div class="d-flex flex-wrap justify-content-end gap-2 mb-4">

    <a href="{{ $esEdicion
                    ? route('admin.academico.grupos.show', $grupo->id)
                    : route('admin.academico.grupos.index') }}"
       class="btn btn-outline-secondary">

        Cancelar

    </a>

    <button type="submit"
            class="btn btn-primary"
            @disabled($horarioEditable && $disponibilidades->isEmpty())>

        <i class="bi bi-check-lg me-2"></i>

        {{ $esEdicion ? 'Guardar cambios' : 'Crear grupo' }}

    </button>

</div>


{{-- JAVASCRIPT DEL HORARIO --}}

@if ($horarioEditable)

    @push('scripts')

        <script>

            document.addEventListener('DOMContentLoaded', function () {

                const disponibilidad = document.getElementById(
                    'disponibilidad_id'
                );

                const dia = document.getElementById('dia_semana');

                const diaTexto = document.getElementById(
                    'diaSemanaTexto'
                );

                const horaInicio = document.getElementById(
                    'hora_inicio'
                );

                const horaFin = document.getElementById(
                    'hora_fin'
                );

                const duracion = {{ (int) $configuracion->duracion_grupal_minutos }};

                const diasSemana = {{ \Illuminate\Support\Js::from(
                    $diasSemana
                ) }};


                /*
                |--------------------------------------------------------------------------
                | CONVERTIR HORAS A MINUTOS
                |--------------------------------------------------------------------------
                */

                function horaAMinutos(hora) {

                    if (!hora) {
                        return null;
                    }

                    const partes = hora.split(':');

                    return Number(partes[0]) * 60
                        + Number(partes[1]);

                }


                /*
                |--------------------------------------------------------------------------
                | CONVERTIR MINUTOS A HORARIO
                |--------------------------------------------------------------------------
                */

                function minutosAHora(minutos) {

                    if (minutos < 0 || minutos >= 1440) {
                        return '';
                    }

                    const horas = Math.floor(minutos / 60);

                    const resto = minutos % 60;

                    return String(horas).padStart(2, '0')
                        + ':'
                        + String(resto).padStart(2, '0');

                }


                /*
                |--------------------------------------------------------------------------
                | CALCULAR FINALIZACIÓN
                |--------------------------------------------------------------------------
                */

                function calcularHoraFin() {

                    const inicio = horaAMinutos(horaInicio.value);

                    if (inicio === null) {

                        horaFin.value = '';

                        return;

                    }

                    horaFin.value = minutosAHora(
                        inicio + duracion
                    );

                }


                /*
                |--------------------------------------------------------------------------
                | CARGAR DISPONIBILIDAD
                |--------------------------------------------------------------------------
                */

                function cargarDisponibilidad(
                    reiniciarHorario = true
                ) {

                    const opcion = disponibilidad.selectedOptions[0];

                    if (!opcion || !opcion.value) {

                        dia.value = '';

                        diaTexto.value = '';

                        horaInicio.value = '';

                        horaFin.value = '';

                        horaInicio.removeAttribute('min');

                        horaInicio.removeAttribute('max');

                        return;

                    }

                    dia.value = opcion.dataset.dia;

                    diaTexto.value =
                        diasSemana[opcion.dataset.dia] ?? '';

                    const inicioDisponible = opcion.dataset.inicio;

                    const finDisponible = opcion.dataset.fin;

                    const ultimoInicio = minutosAHora(
                        horaAMinutos(finDisponible) - duracion
                    );

                    horaInicio.min = inicioDisponible;

                    horaInicio.max = ultimoInicio;

                    if (reiniciarHorario || !horaInicio.value) {

                        horaInicio.value = inicioDisponible;

                    }

                    if (reiniciarHorario || !horaFin.value) {

                        calcularHoraFin();

                    }

                }


                /*
                |--------------------------------------------------------------------------
                | EVENTOS
                |--------------------------------------------------------------------------
                */

                disponibilidad.addEventListener(
                    'change',
                    function () {

                        cargarDisponibilidad(true);

                    }
                );

                horaInicio.addEventListener(
                    'input',
                    calcularHoraFin
                );


                /*
                |--------------------------------------------------------------------------
                | INICIALIZACIÓN
                |--------------------------------------------------------------------------
                */

                if (disponibilidad.value) {

                    cargarDisponibilidad(false);

                }

            });

        </script>

    @endpush

@endif