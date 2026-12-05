<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\App;

class LanguageController extends Controller
{
    /**
     * Idiomas habilitados en el sistema.
     */
    private const IDIOMAS_PERMITIDOS = ['es', 'en'];

    /**
     * Cambiar el idioma de la aplicación.
     */
    public function switchLanguage(
        Request $request,
        string $locale
    ): RedirectResponse {

        // Verificar que el idioma esté habilitado.

        if (!in_array($locale, self::IDIOMAS_PERMITIDOS, true)) {
            abort(404);
        }

        // Guardar el idioma seleccionado en la sesión.

        $request->session()->put('locale', $locale);

        // Establecer el idioma para la solicitud actual.

        App::setLocale($locale);

        // Regresar a la página anterior si pertenece al sitio.

        $previous = url()->previous();

        $base = rtrim($request->getSchemeAndHttpHost(), '/');

        if ($previous === $base ||
            str_starts_with($previous, $base . '/')) {

            return redirect()->to($previous);
        }

        return redirect()->to('/');
    }
}
