@extends('layouts.admin')

@section('title', 'Editar grupo')

@section('topbar-title', 'Editar grupo')

@section('content')

    {{-- ENCABEZADO --}}

    <div class="admin-page-header">

        <div>

            <span class="admin-page-eyebrow">
                Gestión académica / Grupos
            </span>

            <h1 class="admin-page-title">
                Editar grupo
            </h1>

            <p class="admin-page-description">

                Modificá la configuración de
                <strong>{{ $grupo->nombre }}</strong>.

            </p>

        </div>

        <div class="admin-page-actions">

            <a href="{{ route('admin.academico.grupos.index') }}"
               class="btn btn-outline-secondary">

                <i class="bi bi-arrow-left me-2"></i>
                Volver a grupos

            </a>

            <a href="{{ route('admin.academico.grupos.show', $grupo->id) }}"
               class="btn btn-outline-primary">

                <i class="bi bi-eye me-2"></i>
                Ver grupo

            </a>

        </div>

    </div>


    {{-- INFORMACIÓN SOBRE LA EDICIÓN --}}

    <div class="alert alert-light border mb-4">

        <div class="d-flex align-items-start gap-3">

            <i class="bi bi-info-circle fs-5"
               style="color: var(--fc-terracota);">
            </i>

            <div>

                @if ($grupo->esBorrador())

                    <strong>
                        Edición de grupo en borrador
                    </strong>

                    <p class="small mt-1 mb-0">

                        El grupo todavía se encuentra en borrador.
                        Podés modificar su información general,
                        disponibilidad, horario semanal y cupos.

                    </p>

                @else

                    <strong>
                        Edición de grupo registrado
                    </strong>

                    <p class="small mt-1 mb-0">

                        Podés modificar la información general,
                        el nivel de español, los cupos,
                        el enlace de reunión y las observaciones.

                        El horario semanal permanecerá sin cambios.

                    </p>

                @endif

            </div>

        </div>

    </div>


    {{-- FORMULARIO --}}

    <form method="POST"
          action="{{ route('admin.academico.grupos.update', $grupo->id) }}"
          id="formGrupo">

        @csrf
        @method('PUT')

        @include('admin.academico.grupos.form')

    </form>

@endsection