@extends('layouts.admin')

@section('title', 'Nuevo grupo')

@section('topbar-title', 'Nuevo grupo')

@section('content')

    {{-- ENCABEZADO --}}

    <div class="admin-page-header">

        <div>

            <span class="admin-page-eyebrow">
                Gestión académica / Grupos
            </span>

            <h1 class="admin-page-title">
                Nuevo grupo
            </h1>

            <p class="admin-page-description">
                Configurá un nuevo grupo de conversación,
                su horario semanal y sus cupos.
            </p>

        </div>

        <div class="admin-page-actions">

            <a href="{{ route('admin.academico.grupos.index') }}"
               class="btn btn-outline-secondary">

                <i class="bi bi-arrow-left me-2"></i>
                Volver a grupos

            </a>

        </div>

    </div>


    {{-- INFORMACIÓN SOBRE LA CREACIÓN --}}

    <div class="alert alert-light border mb-4">

        <div class="d-flex align-items-start gap-3">

            <i class="bi bi-info-circle fs-5"
               style="color: var(--fc-terracota);">
            </i>

            <div>

                <strong>
                    Creación de un grupo
                </strong>

                <p class="small mt-1 mb-0">

                    El grupo se registrará inicialmente como borrador,
                    sin inscripciones abiertas. Una vez configurado,
                    podrás pasarlo a formación y posteriormente
                    activarlo desde su pantalla de administración.

                </p>

            </div>

        </div>

    </div>


    {{-- FORMULARIO --}}

    <form method="POST"
          action="{{ route('admin.academico.grupos.store') }}"
          id="formGrupo">

        @csrf

        @include('admin.academico.grupos.form')

    </form>

@endsection