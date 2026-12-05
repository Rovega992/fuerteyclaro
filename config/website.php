<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Identidad del sitio
    |--------------------------------------------------------------------------
    */

    'name' => env('APP_NAME', 'Fuerte y Claro'),

    /*
    |--------------------------------------------------------------------------
    | Datos de contacto
    |--------------------------------------------------------------------------
    |
    | Los datos de contacto se configuran desde el archivo .env.
    | Si un canal no está configurado, no se habilitará su enlace
    | en el sitio público.
    |
    */

    'contact' => [

        'email' => env('WEBSITE_CONTACT_EMAIL'),

        'instagram' => env('WEBSITE_CONTACT_INSTAGRAM'),

        'whatsapp' => env('WEBSITE_CONTACT_WHATSAPP'),

    ],

];