@php
    $esEdicion = $producto->exists;

    $tienePlanPayPal = filled($producto->paypal_plan_id);

    $modalidadActual = old('modalidad', $producto->modalidad);

    $tipoPagoActual = old('tipo_pago', $producto->tipo_pago);
@endphp

{{-- ERRORES DE VALIDACIÓN --}}

@if ($errors->any())

    <div class="alert alert-danger mb-4">

        <div class="fw-semibold mb-2">

            <i class="bi bi-exclamation-triangle me-2"></i>
            Revisá los datos ingresados.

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

            <i class="bi bi-box-seam me-2"></i>
            Información general

        </h2>

        <p class="small text-muted mb-0">
            Identificación interna y nombres comerciales del producto.
        </p>

    </div>

    <div class="card-body">

        <div class="row g-3">

            {{-- CÓDIGO --}}

            <div class="col-12 col-md-6">

                <label for="codigo" class="form-label">
                    Código interno *
                </label>

                <input type="text"
                       name="codigo"
                       id="codigo"
                       class="form-control @error('codigo') is-invalid @enderror"
                       value="{{ old('codigo', $producto->codigo) }}"
                       maxlength="50"
                       pattern="[a-z0-9_]+"
                       placeholder="Ej.: membresia_grupal"
                       required
                       @readonly($esEdicion)>

                <div class="form-text">

                    @if ($esEdicion)

                        El código interno no puede modificarse.

                    @else

                        Utilizá letras minúsculas, números y guiones bajos.

                    @endif

                </div>

                @error('codigo')

                    <div class="invalid-feedback">
                        {{ $message }}
                    </div>

                @enderror

            </div>

            {{-- SLUG --}}

            <div class="col-12 col-md-6">

                <label for="slug" class="form-label">
                    Identificador de URL
                </label>

                <input type="text"
                       name="slug"
                       id="slug"
                       class="form-control @error('slug') is-invalid @enderror"
                       value="{{ old('slug', $producto->slug) }}"
                       maxlength="100"
                       placeholder="Ej.: membresia-grupal"
                       @readonly($esEdicion)>

                <div class="form-text">

                    @if ($esEdicion)

                        La dirección del producto no puede modificarse.

                    @else

                        Si lo dejás vacío, se generará a partir del nombre en español.

                    @endif

                </div>

                @error('slug')

                    <div class="invalid-feedback">
                        {{ $message }}
                    </div>

                @enderror

            </div>

            {{-- NOMBRE EN ESPAÑOL --}}

            <div class="col-12 col-md-6">

                <label for="nombre_es" class="form-label">

                    <span class="badge text-bg-light border me-1">
                        ES
                    </span>

                    Nombre en español *

                </label>

                <input type="text"
                       name="nombre_es"
                       id="nombre_es"
                       class="form-control @error('nombre_es') is-invalid @enderror"
                       value="{{ old('nombre_es', $producto->nombre_es) }}"
                       maxlength="150"
                       required>

                @error('nombre_es')

                    <div class="invalid-feedback">
                        {{ $message }}
                    </div>

                @enderror

            </div>

            {{-- NOMBRE EN INGLÉS --}}

            <div class="col-12 col-md-6">

                <label for="nombre_en" class="form-label">

                    <span class="badge text-bg-light border me-1">
                        EN
                    </span>

                    Nombre en inglés *

                </label>

                <input type="text"
                       name="nombre_en"
                       id="nombre_en"
                       class="form-control @error('nombre_en') is-invalid @enderror"
                       value="{{ old('nombre_en', $producto->nombre_en) }}"
                       maxlength="150"
                       required>

                @error('nombre_en')

                    <div class="invalid-feedback">
                        {{ $message }}
                    </div>

                @enderror

            </div>

            {{-- DESCRIPCIÓN EN ESPAÑOL --}}

            <div class="col-12 col-md-6">

                <label for="descripcion_es" class="form-label">

                    <span class="badge text-bg-light border me-1">
                        ES
                    </span>

                    Descripción en español

                </label>

                <textarea name="descripcion_es"
                          id="descripcion_es"
                          class="form-control @error('descripcion_es') is-invalid @enderror"
                          rows="5"
                          maxlength="5000">{{ old('descripcion_es', $producto->descripcion_es) }}</textarea>

                @error('descripcion_es')

                    <div class="invalid-feedback">
                        {{ $message }}
                    </div>

                @enderror

            </div>

            {{-- DESCRIPCIÓN EN INGLÉS --}}

            <div class="col-12 col-md-6">

                <label for="descripcion_en" class="form-label">

                    <span class="badge text-bg-light border me-1">
                        EN
                    </span>

                    Descripción en inglés

                </label>

                <textarea name="descripcion_en"
                          id="descripcion_en"
                          class="form-control @error('descripcion_en') is-invalid @enderror"
                          rows="5"
                          maxlength="5000">{{ old('descripcion_en', $producto->descripcion_en) }}</textarea>

                @error('descripcion_en')

                    <div class="invalid-feedback">
                        {{ $message }}
                    </div>

                @enderror

            </div>

        </div>

    </div>

</div>

{{-- CONFIGURACIÓN COMERCIAL --}}

<div class="card mb-4">

    <div class="card-header bg-transparent py-3">

        <h2 class="h5 mb-1">

            <i class="bi bi-currency-dollar me-2"></i>
            Configuración comercial

        </h2>

        <p class="small text-muted mb-0">
            Modalidad, precio y condiciones de contratación.
        </p>

    </div>

    <div class="card-body">

        @if ($tienePlanPayPal)

            <div class="alert alert-warning d-flex align-items-start gap-3">

                <i class="bi bi-lock fs-5"></i>

                <div>

                    <strong>Producto vinculado a PayPal</strong>

                    <div class="small mt-1">

                        Las condiciones comerciales de este producto
                        están protegidas. Su modificación requerirá
                        un procedimiento de sincronización con PayPal.

                    </div>

                </div>

            </div>

        @endif

        <div class="row g-3">

            {{-- MODALIDAD --}}

            <div class="col-12 col-md-6">

                <label for="modalidad" class="form-label">
                    Modalidad *
                </label>

                @if ($esEdicion)

                    <input type="hidden"
                           name="modalidad"
                           value="{{ $producto->modalidad }}">

                @endif

                <select name="modalidad"
                        id="modalidad"
                        class="form-select @error('modalidad') is-invalid @enderror"
                        required
                        @disabled($esEdicion)>

                    <option value="grupal"
                        @selected($modalidadActual === 'grupal')>

                        Grupal

                    </option>

                    <option value="individual"
                        @selected($modalidadActual === 'individual')>

                        Individual

                    </option>

                </select>

                @error('modalidad')

                    <div class="invalid-feedback">
                        {{ $message }}
                    </div>

                @enderror

            </div>

            {{-- TIPO DE PAGO --}}

            <div class="col-12 col-md-6">

                <label for="tipo_pago" class="form-label">
                    Tipo de pago *
                </label>

                @if ($esEdicion)

                    <input type="hidden"
                           name="tipo_pago"
                           value="{{ $producto->tipo_pago }}">

                @endif

                <select name="tipo_pago"
                        id="tipo_pago"
                        class="form-select @error('tipo_pago') is-invalid @enderror"
                        required
                        @disabled($esEdicion)>

                    <option value="suscripcion"
                        @selected($tipoPagoActual === 'suscripcion')>

                        Suscripción automática

                    </option>

                    <option value="unico"
                        @selected($tipoPagoActual === 'unico')>

                        Pago único

                    </option>

                </select>

                @error('tipo_pago')

                    <div class="invalid-feedback">
                        {{ $message }}
                    </div>

                @enderror

            </div>

            {{-- PRECIO --}}

            <div class="col-12 col-md-6">

                <label for="precio" class="form-label">
                    Precio *
                </label>

                <div class="input-group">

                    <span class="input-group-text">
                        USD
                    </span>

                    <input type="number"
                           name="precio"
                           id="precio"
                           class="form-control @error('precio') is-invalid @enderror"
                           value="{{ old('precio', $producto->precio) }}"
                           min="0.01"
                           max="99999999.99"
                           step="0.01"
                           placeholder="0.00"
                           required
                           @readonly($tienePlanPayPal)>

                    @error('precio')

                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>

                    @enderror

                </div>

            </div>

            {{-- MONEDA --}}

            <div class="col-12 col-md-6">

                <label for="moneda" class="form-label">
                    Moneda *
                </label>

                <input type="hidden"
                       name="moneda"
                       value="USD">

                <input type="text"
                       id="moneda"
                       class="form-control"
                       value="USD — Dólar estadounidense"
                       readonly>

                <div class="form-text">
                    Actualmente todas las contrataciones se realizan en USD.
                </div>

            </div>

            {{-- CANTIDAD DE ENCUENTROS --}}

            <div class="col-12 col-md-4">

                <label for="cantidad_encuentros" class="form-label">
                    Encuentros incluidos *
                </label>

                <input type="number"
                       name="cantidad_encuentros"
                       id="cantidad_encuentros"
                       class="form-control @error('cantidad_encuentros') is-invalid @enderror"
                       value="{{ old('cantidad_encuentros', $producto->cantidad_encuentros ?? 1) }}"
                       min="1"
                       max="365"
                       step="1"
                       required
                       @readonly($tienePlanPayPal)>

                <div class="form-text">
                    Cantidad de clases o encuentros contratados.
                </div>

                @error('cantidad_encuentros')

                    <div class="invalid-feedback">
                        {{ $message }}
                    </div>

                @enderror

            </div>

            {{-- PLAZO PARA RESERVAR --}}

            <div class="col-12 col-md-4">

                <label for="plazo_reserva_dias" class="form-label">
                    Plazo para reservar *
                </label>

                <div class="input-group">

                    <input type="number"
                           name="plazo_reserva_dias"
                           id="plazo_reserva_dias"
                           class="form-control @error('plazo_reserva_dias') is-invalid @enderror"
                           value="{{ old('plazo_reserva_dias', $producto->plazo_reserva_dias ?? 14) }}"
                           min="1"
                           max="365"
                           step="1"
                           required
                           @readonly($tienePlanPayPal)>

                    <span class="input-group-text">
                        días
                    </span>

                    @error('plazo_reserva_dias')

                        <div class="invalid-feedback">
                            {{ $message }}
                        </div>

                    @enderror

                </div>

                <div class="form-text">
                    Desde la confirmación del pago.
                </div>

            </div>

            {{-- INTERVALO DE FACTURACIÓN --}}

            <div class="col-12 col-md-4">

                <label for="intervalo_facturacion" class="form-label">
                    Intervalo de facturación
                </label>

                @if ($esEdicion)

                    <input type="hidden"
                           name="intervalo_facturacion"
                           value="{{ $producto->intervalo_facturacion }}">

                @endif

                <select name="intervalo_facturacion"
                        id="intervalo_facturacion"
                        class="form-select @error('intervalo_facturacion') is-invalid @enderror"
                        @disabled($esEdicion)>

                    <option value="">
                        No corresponde
                    </option>

                    <option value="mensual"
                        @selected(old('intervalo_facturacion', $producto->intervalo_facturacion) === 'mensual')>

                        Mensual

                    </option>

                </select>

                <div class="form-text">
                    Aplicable únicamente a suscripciones.
                </div>

                @error('intervalo_facturacion')

                    <div class="invalid-feedback">
                        {{ $message }}
                    </div>

                @enderror

            </div>

        </div>

        <div class="alert alert-light border mt-4 mb-0">

            <div class="d-flex align-items-start gap-2">

                <i class="bi bi-info-circle"></i>

                <div class="small">

                    Los productos grupales se contratan mediante
                    suscripciones mensuales. Las clases individuales
                    y los paquetes se contratan mediante pagos únicos.

                    El plazo para reservar no limita la fecha de
                    realización de una clase previamente reservada.

                </div>

            </div>

        </div>

    </div>

</div>

{{-- ESTADO Y VISIBILIDAD --}}

<div class="card mb-4">

    <div class="card-header bg-transparent py-3">

        <h2 class="h5 mb-1">

            <i class="bi bi-sliders me-2"></i>
            Estado y visibilidad

        </h2>

        <p class="small text-muted mb-0">
            Controlá cómo se presenta y comercializa el producto.
        </p>

    </div>

    <div class="card-body">

        <div class="row g-3">

            {{-- PRODUCTO ACTIVO --}}

            <div class="col-12 col-lg-4">

                <div class="border rounded-3 p-3 h-100">

                    <input type="hidden"
                           name="activo"
                           value="0">

                    <div class="form-check form-switch">

                        <input type="checkbox"
                               name="activo"
                               id="activo"
                               class="form-check-input"
                               value="1"
                               @checked(old('activo', $producto->activo))>

                        <label for="activo"
                               class="form-check-label fw-semibold">

                            Producto activo

                        </label>

                    </div>

                    <p class="small text-muted mt-2 mb-0">

                        Habilita comercialmente el producto.
                        La contratación también dependerá
                        del sistema de pagos.

                    </p>

                </div>

            </div>

            {{-- VISIBILIDAD WEB --}}

            <div class="col-12 col-lg-4">

                <div class="border rounded-3 p-3 h-100">

                    <input type="hidden"
                           name="visible_web"
                           value="0">

                    <div class="form-check form-switch">

                        <input type="checkbox"
                               name="visible_web"
                               id="visible_web"
                               class="form-check-input"
                               value="1"
                               @checked(old('visible_web', $producto->visible_web))>

                        <label for="visible_web"
                               class="form-check-label fw-semibold">

                            Visible en la web

                        </label>

                    </div>

                    <p class="small text-muted mt-2 mb-0">

                        Permite mostrar el producto
                        en el catálogo del sitio público.

                    </p>

                </div>

            </div>

            {{-- PRODUCTO DESTACADO --}}

            <div class="col-12 col-lg-4">

                <div class="border rounded-3 p-3 h-100">

                    <input type="hidden"
                           name="destacado"
                           value="0">

                    <div class="form-check form-switch">

                        <input type="checkbox"
                               name="destacado"
                               id="destacado"
                               class="form-check-input"
                               value="1"
                               @checked(old('destacado', $producto->destacado))>

                        <label for="destacado"
                               class="form-check-label fw-semibold">

                            Producto destacado

                        </label>

                    </div>

                    <p class="small text-muted mt-2 mb-0">

                        Resalta visualmente el producto
                        dentro del catálogo público.

                    </p>

                </div>

            </div>

            {{-- ORDEN DE VISUALIZACIÓN --}}

            <div class="col-12 col-md-4">

                <label for="orden" class="form-label">
                    Orden de visualización *
                </label>

                <input type="number"
                       name="orden"
                       id="orden"
                       class="form-control @error('orden') is-invalid @enderror"
                       value="{{ old('orden', $producto->orden ?? 0) }}"
                       min="0"
                       max="65535"
                       step="1"
                       required>

                <div class="form-text">
                    Los números menores aparecen primero.
                </div>

                @error('orden')

                    <div class="invalid-feedback">
                        {{ $message }}
                    </div>

                @enderror

            </div>

        </div>

    </div>

</div>

{{-- INFORMACIÓN DE PAYPAL --}}

@if ($esEdicion)

    <div class="card mb-4">

        <div class="card-header bg-transparent py-3">

            <h2 class="h5 mb-1">

                <i class="bi bi-paypal me-2"></i>
                Integración con PayPal

            </h2>

            <p class="small text-muted mb-0">
                Información de la vinculación con la plataforma de pagos.
            </p>

        </div>

        <div class="card-body">

            @if ($producto->isSuscripcion())

                <div class="row g-3">

                    <div class="col-12 col-md-6">

                        <label class="form-label"
                               for="paypal_product_id">

                            Identificador del producto

                        </label>

                        <input type="text"
                               id="paypal_product_id"
                               class="form-control"
                               value="{{ $producto->paypal_product_id ?? 'Sin configurar' }}"
                               readonly>

                    </div>

                    <div class="col-12 col-md-6">

                        <label class="form-label"
                               for="paypal_plan_id">

                            Identificador del plan

                        </label>

                        <input type="text"
                               id="paypal_plan_id"
                               class="form-control"
                               value="{{ $producto->paypal_plan_id ?? 'Sin configurar' }}"
                               readonly>

                    </div>

                </div>

                <div class="mt-3">

                    @if ($producto->tienePlanPayPal())

                        <span class="badge text-bg-success">

                            <i class="bi bi-check-circle me-1"></i>
                            Plan vinculado

                        </span>

                    @else

                        <span class="badge text-bg-secondary">

                            <i class="bi bi-clock me-1"></i>
                            Vinculación pendiente

                        </span>

                    @endif

                </div>

            @else

                <div class="d-flex align-items-start gap-3">

                    <i class="bi bi-credit-card fs-4 text-muted"></i>

                    <div>

                        <strong>Producto de pago único</strong>

                        <p class="small text-muted mb-0 mt-1">

                            No requiere un plan de suscripción.
                            Las órdenes de pago se generarán
                            al iniciar cada contratación.

                        </p>

                    </div>

                </div>

            @endif

        </div>

    </div>

@endif

{{-- ACCIONES DEL FORMULARIO --}}

<div class="card">

    <div class="card-body">

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">

            <a href="{{ route('admin.productos.index') }}"
               class="btn btn-outline-secondary">

                <i class="bi bi-arrow-left me-2"></i>
                Cancelar

            </a>

            <button type="submit"
                    class="btn btn-primary">

                <i class="bi bi-check-lg me-2"></i>

                {{ $esEdicion ? 'Guardar cambios' : 'Crear producto' }}

            </button>

        </div>

    </div>

</div>

{{-- COMPORTAMIENTO DEL FORMULARIO --}}

@if (!$esEdicion)

    @push('scripts')

        <script>
            document.addEventListener('DOMContentLoaded', function () {

                const modalidad = document.getElementById('modalidad');

                const tipoPago = document.getElementById('tipo_pago');

                const intervalo = document.getElementById(
                    'intervalo_facturacion'
                );

                if (!modalidad || !tipoPago || !intervalo) {
                    return;
                }

                function actualizarConfiguracionComercial() {

                    const esGrupal = modalidad.value === 'grupal';

                    tipoPago.value = esGrupal
                        ? 'suscripcion'
                        : 'unico';

                    Array.from(tipoPago.options).forEach(function (opcion) {

                        opcion.disabled = opcion.value !== tipoPago.value;

                    });

                    intervalo.value = esGrupal
                        ? 'mensual'
                        : '';

                    intervalo.required = esGrupal;

                    Array.from(intervalo.options).forEach(function (opcion) {

                        opcion.disabled = esGrupal
                            ? opcion.value !== 'mensual'
                            : opcion.value !== '';

                    });

                }

                modalidad.addEventListener(
                    'change',
                    actualizarConfiguracionComercial
                );

                actualizarConfiguracionComercial();

            });
        </script>

    @endpush

@endif