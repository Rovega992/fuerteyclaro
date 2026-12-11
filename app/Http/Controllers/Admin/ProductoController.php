<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductoRequest;
use App\Http\Requests\Admin\UpdateProductoRequest;
use App\Models\Producto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductoController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | LISTADO DE PRODUCTOS
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): View
    {
        $this->autorizarAdministrador($request);

        /*
        |--------------------------------------------------------------------------
        | VALIDAR FILTROS
        |--------------------------------------------------------------------------
        */

        $filtros = $request->validate([
            'buscar' => [
                'nullable',
                'string',
                'max:150',
            ],

            'modalidad' => [
                'nullable',
                'in:grupal,individual',
            ],

            'tipo_pago' => [
                'nullable',
                'in:suscripcion,unico',
            ],

            'estado' => [
                'nullable',
                'in:activo,inactivo',
            ],

            'visibilidad' => [
                'nullable',
                'in:visible,oculto',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | CONSULTA PRINCIPAL
        |--------------------------------------------------------------------------
        */

        $query = Producto::query();

        /*
        |--------------------------------------------------------------------------
        | BÚSQUEDA
        |--------------------------------------------------------------------------
        */

        $buscar = trim($filtros['buscar'] ?? '');

        if ($buscar !== '') {

            $query->where(function ($consulta) use ($buscar) {

                $consulta
                    ->where('nombre_es', 'like', "%{$buscar}%")
                    ->orWhere('nombre_en', 'like', "%{$buscar}%")
                    ->orWhere('codigo', 'like', "%{$buscar}%")
                    ->orWhere('slug', 'like', "%{$buscar}%");

            });
        }

        /*
        |--------------------------------------------------------------------------
        | FILTRO POR MODALIDAD
        |--------------------------------------------------------------------------
        */

        if (!empty($filtros['modalidad'])) {

            $query->where(
                'modalidad',
                $filtros['modalidad']
            );
        }

        /*
        |--------------------------------------------------------------------------
        | FILTRO POR TIPO DE PAGO
        |--------------------------------------------------------------------------
        */

        if (!empty($filtros['tipo_pago'])) {

            $query->where(
                'tipo_pago',
                $filtros['tipo_pago']
            );
        }

        /*
        |--------------------------------------------------------------------------
        | FILTRO POR ESTADO
        |--------------------------------------------------------------------------
        */

        if (!empty($filtros['estado'])) {

            $query->where(
                'activo',
                $filtros['estado'] === 'activo'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | FILTRO POR VISIBILIDAD
        |--------------------------------------------------------------------------
        */

        if (!empty($filtros['visibilidad'])) {

            $query->where(
                'visible_web',
                $filtros['visibilidad'] === 'visible'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | RESULTADOS
        |--------------------------------------------------------------------------
        */

        $productos = $query
            ->ordenados()
            ->paginate(15)
            ->withQueryString();

        /*
        |--------------------------------------------------------------------------
        | ESTADÍSTICAS GENERALES
        |--------------------------------------------------------------------------
        */

        $estadisticas = [

            'total' => Producto::count(),

            'activos' => Producto::activos()->count(),

            'inactivos' => Producto::inactivos()->count(),

            'visibles' => Producto::visiblesWeb()->count(),

            'suscripciones' => Producto::query()->suscripciones()->count(),

            'pagos_unicos' => Producto::pagosUnicos()->count(),

        ];

        return view('admin.productos.index', compact(
            'productos',
            'estadisticas',
            'filtros'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | FORMULARIO DE CREACIÓN
    |--------------------------------------------------------------------------
    */

    public function create(Request $request): View
    {
        $this->autorizarAdministrador($request);

        $producto = new Producto();

        $producto->moneda = 'USD';

        $producto->cantidad_encuentros = 1;

        $producto->plazo_reserva_dias = 14;

        $producto->modalidad =
            Producto::MODALIDAD_INDIVIDUAL;

        $producto->tipo_pago =
            Producto::PAGO_UNICO;

        $producto->orden =
            ((int) Producto::max('orden')) + 1;

        return view('admin.productos.create', compact(
            'producto'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | REGISTRAR PRODUCTO
    |--------------------------------------------------------------------------
    */

    public function store(
        StoreProductoRequest $request
    ): RedirectResponse {

        $producto = Producto::create(
            $request->validated()
        );

        return redirect()
            ->route('admin.productos.index')
            ->with(
                'success',
                'El producto "' . $producto->nombre_es
                    . '" fue creado correctamente.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | FORMULARIO DE EDICIÓN
    |--------------------------------------------------------------------------
    */

    public function edit(
        Request $request,
        Producto $producto
    ): View {

        $this->autorizarAdministrador($request);

        $tienePlanPayPal = filled(
            $producto->paypal_plan_id
        );

        return view('admin.productos.edit', compact(
            'producto',
            'tienePlanPayPal'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | ACTUALIZAR PRODUCTO
    |--------------------------------------------------------------------------
    */

    public function update(
        UpdateProductoRequest $request,
        Producto $producto
    ): RedirectResponse {

        $producto->update(
            $request->validated()
        );

        return redirect()
            ->route('admin.productos.index')
            ->with(
                'success',
                'El producto "' . $producto->nombre_es
                    . '" fue actualizado correctamente.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | CAMBIAR ESTADO DEL PRODUCTO
    |--------------------------------------------------------------------------
    */

    public function cambiarEstado(
        Request $request,
        Producto $producto
    ): RedirectResponse {

        $this->autorizarAdministrador($request);

        $request->validate([
            'activo' => [
                'required',
                'boolean',
            ],
        ]);

        $activo = $request->boolean('activo');

        $producto->activo = $activo;

        $producto->save();

        $mensaje = $activo
            ? 'El producto fue habilitado comercialmente.'
            : 'El producto fue deshabilitado correctamente.';

        return redirect()
            ->back()
            ->with('success', $mensaje);
    }

    /*
    |--------------------------------------------------------------------------
    | CAMBIAR VISIBILIDAD WEB
    |--------------------------------------------------------------------------
    */

    public function cambiarVisibilidad(
        Request $request,
        Producto $producto
    ): RedirectResponse {

        $this->autorizarAdministrador($request);

        $request->validate([
            'visible_web' => [
                'required',
                'boolean',
            ],
        ]);

        $visible = $request->boolean('visible_web');

        $producto->visible_web = $visible;

        $producto->save();

        $mensaje = $visible
            ? 'El producto ahora está visible en el sitio público.'
            : 'El producto fue ocultado del sitio público.';

        return redirect()
            ->back()
            ->with('success', $mensaje);
    }

    /*
    |--------------------------------------------------------------------------
    | AUTORIZACIÓN ADMINISTRATIVA
    |--------------------------------------------------------------------------
    */

    private function autorizarAdministrador(
        Request $request
    ): void {

        $usuario = $request->user();

        abort_unless(
            $usuario
                && $usuario->isActivo()
                && $usuario->isAdmin(),
            403
        );
    }
}