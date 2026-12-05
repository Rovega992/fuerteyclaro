<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Idiomas habilitados en el sistema.
     */
    private const IDIOMAS_PERMITIDOS = ['es', 'en'];

    /**
     * Establecer el idioma de la aplicación.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Obtener el idioma almacenado en la sesión.

        $locale = $request->session()->get(
            'locale',
            config('app.locale', 'es')
        );

        // Verificar que el idioma esté habilitado.

        if (!in_array($locale, self::IDIOMAS_PERMITIDOS, true)) {
            $locale = 'es';
        }

        // Establecer el idioma para la solicitud actual.

        App::setLocale($locale);

        // Continuar con la solicitud.

        return $next($request);
    }
}
