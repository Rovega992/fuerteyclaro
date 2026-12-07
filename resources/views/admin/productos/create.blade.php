@extends('layouts.admin')

@section('title', 'Nuevo producto')
@section('page_title', 'Nuevo producto')

@section('content')

    {{-- ENCABEZADO --}}

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">

        <div>

            <div class="small text-muted mb-2">

                <a href="{{ route('admin.productos.index') }}"
                   class="text-decoration-none">

                    Productos

                </a>

                <i class="bi bi-chevron-right mx-1"></i>

                Nuevo producto

            </div>

            <h1 class="h2 mb-1">

                Nuevo producto

            </h1>

            <p class="text-muted mb-0">

                Incorporá un nuevo servicio al catálogo comercial
                de Fuerte y Claro.

            </p>

        </div>

        <a href="{{ route('admin.productos.index') }}"
           class="btn btn-outline-secondary">

            <i class="bi bi-arrow-left me-2"></i>

            Volver al catálogo

        </a>

    </div>

    {{-- INFORMACIÓN --}}

    <div class="alert alert-info d-flex align-items-start gap-3 mb-4">

        <i class="bi bi-info-circle fs-5"></i>

        <div>

            <strong>Registro de un nuevo producto</strong>

            <div class="small mt-1">

                Completá la información comercial en español e inglés.
                Podés registrar el producto sin habilitar su contratación
                ni mostrarlo en el sitio público.

                Los campos identificados con un asterisco (*)
                son obligatorios.

            </div>

        </div>

    </div>

    {{-- FORMULARIO DE CREACIÓN --}}

    <form method="POST"
          action="{{ route('admin.productos.store') }}">

        @csrf

        @include('admin.productos.partials.formulario')

    </form>

@endsection