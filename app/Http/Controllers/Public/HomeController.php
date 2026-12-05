<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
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
        return view('public.home');
    }
}