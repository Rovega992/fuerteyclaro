@extends('layouts.admin')

@section('title', 'Editar producto')
@section('page_title', 'Editar producto')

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

                Editar producto

            </div>

            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">

                <h1 class="h2 mb-0">

                    {{ $producto->nombre_es }}

                </h1>

                @if ($producto->activo)

                    <span class="badge text-bg-success">
                        Activo
                    </span>

                @else

                    <span class="badge text-bg-secondary">
                        Inactivo
                    </span>

                @endif

                @if ($producto->visible_web)

                    <span class="badge text-bg-light border text-success">

                        <i class="bi bi-eye me-1"></i>
                        Visible

                    </span>

                @else

                    <span class="badge text-bg-light border text-muted">

                        <i class="bi bi-eye-slash me-1"></i>
                        Oculto

                    </span>

                @endif

            </div>

            <p class="text-muted mb-0">

                Modificá la información y las condiciones comerciales
                del producto.

            </p>

        </div>

        <a href="{{ route('admin.productos.index') }}"
           class="btn btn-outline-secondary">

            <i class="bi bi-arrow-left me-2"></i>

            Volver al catálogo

        </a>

    </div>

    {{-- RESUMEN DEL PRODUCTO --}}

    <div class="card mb-4">

        <div class="card-body">

            <div class="row g-3">

                <div class="col-6 col-lg-3">

                    <div class="small text-muted mb-1">

                        Precio actual

                    </div>

                    <div class="fs-4 fw-semibold"
                         style="color: var(--fc-cafe);">

                        {{ $producto->getPrecioFormateado('es') }}

                    </div>

                    <div class="small text-muted">

                        {{ $producto->isSuscripcion()
                            ? 'Por mes'
                            : 'Pago único' }}

                    </div>

                </div>

                <div class="col-6 col-lg-3">

                    <div class="small text-muted mb-1">

                        Encuentros incluidos

                    </div>

                    <div class="fs-4 fw-semibold">

                        {{ $producto->cantidad_encuentros }}

                    </div>

                    <div class="small text-muted">

                        {{ $producto->isGrupal()
                            ? 'Encuentros grupales'
                            : 'Clases individuales' }}

                    </div>

                </div>

                <div class="col-6 col-lg-3">

                    <div class="small text-muted mb-1">

                        Plazo para reservar

                    </div>

                    <div class="fs-4 fw-semibold">

                        {{ $producto->plazo_reserva_dias }} días

                    </div>

                    <div class="small text-muted">

                        Desde el pago confirmado

                    </div>

                </div>

                <div class="col-6 col-lg-3">

                    <div class="small text-muted mb-1">

                        Renovación automática

                    </div>

                    <div class="fs-4 fw-semibold">

                        {{ $producto->tieneRenovacionAutomatica()
                            ? 'Sí'
                            : 'No' }}

                    </div>

                    <div class="small text-muted">

                        {{ $producto->isSuscripcion()
                            ? 'Suscripción mensual'
                            : 'Sin cobros recurrentes' }}

                    </div>

                </div>

            </div>

        </div>

    </div>

    {{-- INFORMACIÓN SOBRE LA EDICIÓN --}}

    <div class="alert alert-info d-flex align-items-start gap-3 mb-4">

        <i class="bi bi-info-circle fs-5"></i>

        <div>

            <strong>Edición de un producto existente</strong>

            <div class="small mt-1">

                El código interno, el identificador de URL,
                la modalidad y el tipo de pago no pueden
                modificarse.

                Si necesitás ofrecer un servicio con una modalidad
                diferente, deberás registrar un nuevo producto.

            </div>

        </div>

    </div>

    {{-- FORMULARIO DE EDICIÓN --}}

    <form method="POST"
          action="{{ route('admin.productos.update', $producto) }}">

        @csrf

        @method('PUT')

        @include('admin.productos.partials.formulario')

    </form>

    {{-- INFORMACIÓN DEL REGISTRO --}}

    <div class="d-flex flex-wrap justify-content-between gap-2 mt-4 small text-muted">

        <div>

            <i class="bi bi-calendar-plus me-1"></i>

            Creado:

            {{ $producto->created_at?->format('d/m/Y') ?? '—' }}

        </div>

        <div>

            <i class="bi bi-clock-history me-1"></i>

            Última modificación:

            {{ $producto->updated_at?->format('d/m/Y') ?? '—' }}

        </div>

    </div>

@endsection