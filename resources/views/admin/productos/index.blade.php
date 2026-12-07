@extends('layouts.admin')

@section('title', 'Productos')
@section('page_title', 'Productos')

@section('content')

    {{-- ENCABEZADO --}}

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">

        <div>
            <h1 class="h2 mb-1">
                Catálogo de productos
            </h1>

            <p class="text-muted mb-0">
                Administrá los servicios, precios y condiciones
                comerciales de Fuerte y Claro.
            </p>
        </div>

        <a href="{{ route('admin.productos.create') }}"
           class="btn btn-primary">

            <i class="bi bi-plus-lg me-2"></i>
            Nuevo producto

        </a>

    </div>

    {{-- ESTADÍSTICAS --}}

    <div class="row g-3 mb-4">

        @php
            $tarjetas = [
                [
                    'titulo' => 'Total de productos',
                    'valor' => $estadisticas['total'],
                    'icono' => 'bi-box-seam',
                    'color' => 'var(--fc-oliva)',
                ],
                [
                    'titulo' => 'Productos activos',
                    'valor' => $estadisticas['activos'],
                    'icono' => 'bi-check-circle',
                    'color' => '#52735B',
                ],
                [
                    'titulo' => 'Productos inactivos',
                    'valor' => $estadisticas['inactivos'],
                    'icono' => 'bi-pause-circle',
                    'color' => 'var(--fc-terracota)',
                ],
                [
                    'titulo' => 'Visibles en la web',
                    'valor' => $estadisticas['visibles'],
                    'icono' => 'bi-globe',
                    'color' => 'var(--fc-cafe)',
                ],
            ];
        @endphp

        @foreach ($tarjetas as $tarjeta)

            <div class="col-6 col-xl-3">

                <div class="card h-100">

                    <div class="card-body">

                        <div class="d-flex justify-content-between align-items-start gap-2">

                            <div>

                                <div class="small text-muted mb-2">
                                    {{ $tarjeta['titulo'] }}
                                </div>

                                <div class="fs-2 fw-semibold"
                                     style="color: {{ $tarjeta['color'] }}">

                                    {{ $tarjeta['valor'] }}

                                </div>

                            </div>

                            <div class="fs-3"
                                 style="color: {{ $tarjeta['color'] }}">

                                <i class="bi {{ $tarjeta['icono'] }}"></i>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        @endforeach

    </div>

    {{-- FILTROS --}}

    <div class="card mb-4">

        <div class="card-header bg-transparent py-3">

            <h2 class="h5 mb-0">

                <i class="bi bi-funnel me-2"></i>
                Filtros de búsqueda

            </h2>

        </div>

        <div class="card-body">

            <form method="GET"
                  action="{{ route('admin.productos.index') }}">

                <div class="row g-3 align-items-end">

                    {{-- BUSCAR --}}

                    <div class="col-12 col-lg-4">

                        <label for="buscar" class="form-label">
                            Buscar producto
                        </label>

                        <input type="search"
                               name="buscar"
                               id="buscar"
                               class="form-control"
                               maxlength="150"
                               placeholder="Nombre o código..."
                               value="{{ $filtros['buscar'] ?? '' }}">

                    </div>

                    {{-- MODALIDAD --}}

                    <div class="col-6 col-lg-2">

                        <label for="modalidad" class="form-label">
                            Modalidad
                        </label>

                        <select name="modalidad"
                                id="modalidad"
                                class="form-select">

                            <option value="">Todas</option>

                            <option value="grupal"
                                @selected(($filtros['modalidad'] ?? '') === 'grupal')>

                                Grupal

                            </option>

                            <option value="individual"
                                @selected(($filtros['modalidad'] ?? '') === 'individual')>

                                Individual

                            </option>

                        </select>

                    </div>

                    {{-- TIPO DE PAGO --}}

                    <div class="col-6 col-lg-2">

                        <label for="tipo_pago" class="form-label">
                            Tipo de pago
                        </label>

                        <select name="tipo_pago"
                                id="tipo_pago"
                                class="form-select">

                            <option value="">Todos</option>

                            <option value="suscripcion"
                                @selected(($filtros['tipo_pago'] ?? '') === 'suscripcion')>

                                Suscripción

                            </option>

                            <option value="unico"
                                @selected(($filtros['tipo_pago'] ?? '') === 'unico')>

                                Pago único

                            </option>

                        </select>

                    </div>

                    {{-- ESTADO --}}

                    <div class="col-6 col-lg-2">

                        <label for="estado" class="form-label">
                            Estado
                        </label>

                        <select name="estado"
                                id="estado"
                                class="form-select">

                            <option value="">Todos</option>

                            <option value="activo"
                                @selected(($filtros['estado'] ?? '') === 'activo')>

                                Activo

                            </option>

                            <option value="inactivo"
                                @selected(($filtros['estado'] ?? '') === 'inactivo')>

                                Inactivo

                            </option>

                        </select>

                    </div>

                    {{-- VISIBILIDAD --}}

                    <div class="col-6 col-lg-2">

                        <label for="visibilidad" class="form-label">
                            Visibilidad
                        </label>

                        <select name="visibilidad"
                                id="visibilidad"
                                class="form-select">

                            <option value="">Todas</option>

                            <option value="visible"
                                @selected(($filtros['visibilidad'] ?? '') === 'visible')>

                                Visible

                            </option>

                            <option value="oculto"
                                @selected(($filtros['visibilidad'] ?? '') === 'oculto')>

                                Oculto

                            </option>

                        </select>

                    </div>

                    {{-- ACCIONES DE FILTROS --}}

                    <div class="col-12">

                        <div class="d-flex flex-wrap gap-2">

                            <button type="submit"
                                    class="btn btn-primary">

                                <i class="bi bi-search me-1"></i>
                                Buscar

                            </button>

                            <a href="{{ route('admin.productos.index') }}"
                               class="btn btn-outline-secondary">

                                <i class="bi bi-arrow-counterclockwise me-1"></i>
                                Limpiar filtros

                            </a>

                        </div>

                    </div>

                </div>

            </form>

        </div>

    </div>

    {{-- INFORMACIÓN COMERCIAL --}}

    <div class="alert alert-info d-flex align-items-start gap-3 mb-4">

        <i class="bi bi-info-circle fs-5"></i>

        <div>

            <strong>Estado y visibilidad de los productos</strong>

            <div class="small mt-1">

                Un producto puede estar visible en el sitio público
                sin estar habilitado para nuevas contrataciones.
                La contratación efectiva también dependerá de la
                disponibilidad del sistema de pagos.

            </div>

        </div>

    </div>

    {{-- LISTADO DE PRODUCTOS --}}

    <div class="card">

        <div class="card-header bg-transparent py-3">

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">

                <h2 class="h5 mb-0">

                    <i class="bi bi-box-seam me-2"></i>
                    Productos registrados

                </h2>

                <span class="small text-muted">

                    {{ $productos->total() }}
                    {{ $productos->total() === 1 ? 'resultado' : 'resultados' }}

                </span>

            </div>

        </div>

        <div class="table-responsive">

            <table class="table table-hover align-middle mb-0"
                   style="font-size: 0.875rem;">

                <thead class="table-light">

                    <tr>

                        <th class="ps-3">Orden</th>

                        <th>Producto</th>

                        <th>Modalidad</th>

                        <th>Precio</th>

                        <th class="text-center">Encuentros</th>

                        <th class="text-center">Plazo</th>

                        <th class="text-center">Estado</th>

                        <th class="text-center">Visibilidad</th>

                        <th class="text-center">PayPal</th>

                        <th class="text-end pe-3">Acciones</th>

                    </tr>

                </thead>

                <tbody>

                    @forelse ($productos as $producto)

                        <tr>

                            {{-- ORDEN --}}

                            <td class="ps-3 text-muted">

                                {{ $producto->orden }}

                            </td>

                            {{-- PRODUCTO --}}

                            <td style="min-width: 200px;">

                                <div class="fw-semibold">

                                    {{ $producto->nombre_es }}

                                    @if ($producto->destacado)

                                        <i class="bi bi-star-fill text-warning ms-1"
                                           title="Producto destacado"
                                           aria-label="Producto destacado"></i>

                                    @endif

                                </div>

                                <div class="small text-muted">

                                    {{ $producto->nombre_en }}

                                </div>

                                <div class="small text-muted mt-1">

                                    {{ $producto->codigo }}

                                </div>

                            </td>

                            {{-- MODALIDAD --}}

                            <td class="text-nowrap">

                                @if ($producto->isGrupal())

                                    <span class="badge text-bg-secondary">

                                        <i class="bi bi-people me-1"></i>
                                        Grupal

                                    </span>

                                @else

                                    <span class="badge text-bg-light border">

                                        <i class="bi bi-person me-1"></i>
                                        Individual

                                    </span>

                                @endif

                                <div class="small text-muted mt-1">

                                    {{ $producto->isSuscripcion()
                                        ? 'Suscripción mensual'
                                        : 'Pago único' }}

                                </div>

                            </td>

                            {{-- PRECIO --}}

                            <td class="text-nowrap">

                                <div class="fw-semibold"
                                     style="color: var(--fc-cafe);">

                                    {{ $producto->getPrecioFormateado('es') }}

                                </div>

                                @if ($producto->isSuscripcion())

                                    <div class="small text-muted">
                                        Por mes
                                    </div>

                                @endif

                            </td>

                            {{-- ENCUENTROS --}}

                            <td class="text-center">

                                {{ $producto->cantidad_encuentros }}

                            </td>

                            {{-- PLAZO --}}

                            <td class="text-center text-nowrap">

                                {{ $producto->plazo_reserva_dias }} días

                            </td>

                            {{-- ESTADO --}}

                            <td class="text-center">

                                @if ($producto->activo)

                                    <span class="badge text-bg-success">
                                        Activo
                                    </span>

                                @else

                                    <span class="badge text-bg-secondary">
                                        Inactivo
                                    </span>

                                @endif

                            </td>

                            {{-- VISIBILIDAD --}}

                            <td class="text-center">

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

                            </td>

                            {{-- PAYPAL --}}

                            <td class="text-center text-nowrap">

                                @if ($producto->isSuscripcion())

                                    @if ($producto->tienePlanPayPal())

                                        <span class="text-success small">

                                            <i class="bi bi-check-circle me-1"></i>
                                            Plan vinculado

                                        </span>

                                    @else

                                        <span class="text-muted small">

                                            <i class="bi bi-clock me-1"></i>
                                            Sin configurar

                                        </span>

                                    @endif

                                @else

                                    <span class="small text-muted">
                                        Pago directo
                                    </span>

                                @endif

                            </td>

                            {{-- ACCIONES --}}

                            <td class="text-end pe-3">

                                <div class="d-flex justify-content-end gap-2">

                                    {{-- EDITAR --}}

                                    <a href="{{ route('admin.productos.edit', $producto) }}"
                                       class="btn btn-sm btn-outline-primary"
                                       title="Editar producto"
                                       aria-label="Editar {{ $producto->nombre_es }}">

                                        <i class="bi bi-pencil-square"></i>

                                    </a>

                                    {{-- CAMBIAR ESTADO --}}

                                    <form method="POST"
                                          action="{{ route('admin.productos.estado', $producto) }}"
                                          onsubmit="return confirm('¿Confirmás el cambio de estado del producto?');">

                                        @csrf
                                        @method('PATCH')

                                        <input type="hidden"
                                               name="activo"
                                               value="{{ $producto->activo ? 0 : 1 }}">

                                        <button type="submit"
                                                class="btn btn-sm {{ $producto->activo ? 'btn-outline-danger' : 'btn-outline-success' }}"
                                                title="{{ $producto->activo ? 'Desactivar producto' : 'Activar producto' }}"
                                                aria-label="{{ $producto->activo ? 'Desactivar producto' : 'Activar producto' }}">

                                            <i class="bi {{ $producto->activo ? 'bi-pause-circle' : 'bi-play-circle' }}"></i>

                                        </button>

                                    </form>

                                    {{-- CAMBIAR VISIBILIDAD --}}

                                    <form method="POST"
                                          action="{{ route('admin.productos.visibilidad', $producto) }}"
                                          onsubmit="return confirm('¿Confirmás el cambio de visibilidad del producto?');">

                                        @csrf
                                        @method('PATCH')

                                        <input type="hidden"
                                               name="visible_web"
                                               value="{{ $producto->visible_web ? 0 : 1 }}">

                                        <button type="submit"
                                                class="btn btn-sm btn-outline-secondary"
                                                title="{{ $producto->visible_web ? 'Ocultar producto' : 'Mostrar producto' }}"
                                                aria-label="{{ $producto->visible_web ? 'Ocultar producto' : 'Mostrar producto' }}">

                                            <i class="bi {{ $producto->visible_web ? 'bi-eye-slash' : 'bi-eye' }}"></i>

                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    @empty

                        <tr>

                            <td colspan="10"
                                class="text-center py-5">

                                <i class="bi bi-box-seam fs-1 text-muted"></i>

                                <h3 class="h5 mt-3">

                                    No se encontraron productos

                                </h3>

                                <p class="text-muted small">

                                    Probá modificando los filtros
                                    o registrá un nuevo producto.

                                </p>

                                <a href="{{ route('admin.productos.index') }}"
                                   class="btn btn-sm btn-outline-primary">

                                    Limpiar filtros

                                </a>

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

        {{-- PAGINACIÓN --}}

        @if ($productos->hasPages())

            <div class="card-footer bg-transparent py-3">

                {{ $productos->links('pagination::bootstrap-5') }}

            </div>

        @endif

    </div>

@endsection