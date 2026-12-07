<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Producto;
use Illuminate\View\View;

class HomeController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Página principal del sitio público
    |--------------------------------------------------------------------------
    |
    | Presenta la landing page de Fuerte y Claro.
    |
    | El contenido está disponible tanto para visitantes como para
    | usuarios autenticados.
    |
    */

    public function index(): View
    {
        /*
        |--------------------------------------------------------------------------
        | CATÁLOGO PÚBLICO DE PRODUCTOS
        |--------------------------------------------------------------------------
        |
        | Se recuperan todos los productos visibles en la web,
        | independientemente de su estado comercial.
        |
        | Los productos inactivos podrán mostrarse, pero no
        | estarán habilitados para nuevas contrataciones.
        |
        */

        $productos = Producto::query()
            ->visiblesWeb()
            ->ordenados()
            ->get();

        /*
        |--------------------------------------------------------------------------
        | RENDERIZAR PÁGINA PRINCIPAL
        |--------------------------------------------------------------------------
        */

        return view('public.home', compact(
            'productos'
        ));
    }
}