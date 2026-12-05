<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\App;

class LanguageController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Idiomas permitidos
    |--------------------------------------------------------------------------
    */

    private const IDIOMAS_PERMITIDOS = [

        'es',
        'en',

    ];


    /*
    |--------------------------------------------------------------------------
    | Cambiar idioma
    |--------------------------------------------------------------------------
    */

    public function switchLanguage(
        Request $request,
        string $locale
    ): RedirectResponse {

        /*
        |--------------------------------------------------------------------------
        | Validar idioma seleccionado
        |--------------------------------------------------------------------------
        */

        abort_unless(

            in_array(
                $locale,
                self::IDIOMAS_PERMITIDOS,
                true
            ),

            404

        );


        /*
        |--------------------------------------------------------------------------
        | Guardar idioma en la sesión
        |--------------------------------------------------------------------------
        */

        $request->session()->put(
            'locale',
            $locale
        );

        App::setLocale($locale);


        /*
        |--------------------------------------------------------------------------
        | Guardar preferencia del usuario autenticado
        |--------------------------------------------------------------------------
        */

        $usuario = $request->user();

        if ($usuario && $usuario->isActivo()) {

            if ($usuario->idioma !== $locale) {

                $usuario->idioma = $locale;

                $usuario->save();

            }

        }


        /*
        |--------------------------------------------------------------------------
        | Obtener página anterior
        |--------------------------------------------------------------------------
        */

        $previous = url()->previous();

        $base = rtrim(
            $request->getSchemeAndHttpHost(),
            '/'
        );


        /*
        |--------------------------------------------------------------------------
        | Evitar redirecciones externas
        |--------------------------------------------------------------------------
        */

        if (
            $previous === $base
            || str_starts_with($previous, $base.'/')
        ) {

            return redirect()->to($previous);

        }


        /*
        |--------------------------------------------------------------------------
        | Redirección alternativa
        |--------------------------------------------------------------------------
        */

        return redirect()->route('home');
    }
}