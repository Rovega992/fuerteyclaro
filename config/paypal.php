<?php

return [

    /*
    |--------------------------------------------------------------------------
    | HABILITACIÓN DE PAYPAL
    |--------------------------------------------------------------------------
    */

    'habilitado' => env('PAYPAL_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | ENTORNO DE EJECUCIÓN
    |--------------------------------------------------------------------------
    |
    | sandbox: entorno de pruebas.
    | live: entorno de producción.
    |
    */

    'mode' => env('PAYPAL_MODE', 'sandbox'),

    /*
    |--------------------------------------------------------------------------
    | URLS DE LA API
    |--------------------------------------------------------------------------
    */

    'urls' => [

        'sandbox' => 'https://api-m.sandbox.paypal.com',

        'live' => 'https://api-m.paypal.com',

    ],

    /*
    |--------------------------------------------------------------------------
    | CREDENCIALES
    |--------------------------------------------------------------------------
    */

    'client_id' => env('PAYPAL_CLIENT_ID'),

    'client_secret' => env('PAYPAL_CLIENT_SECRET'),

    'merchant_id' => env('PAYPAL_MERCHANT_ID'),

    /*
    |--------------------------------------------------------------------------
    | CONFIGURACIÓN COMERCIAL
    |--------------------------------------------------------------------------
    */

    'business' => [

        'name' => env('APP_NAME', 'Fuerte y Claro'),

        'email' => env(
            'WEBSITE_CONTACT_EMAIL',
            'fuerteyclaro.ele@gmail.com'
        ),

        'currency' => env('PAYPAL_CURRENCY', 'USD'),

    ],

    /*
    |--------------------------------------------------------------------------
    | AUTENTICACIÓN OAUTH 2.0
    |--------------------------------------------------------------------------
    */

    'oauth' => [

        'endpoint' => '/v1/oauth2/token',

        'cache_prefix' => 'paypal.oauth',

        'expiration_margin' => 120,

    ],

    /*
    |--------------------------------------------------------------------------
    | PAGOS ÚNICOS
    |--------------------------------------------------------------------------
    |
    | Clase individual y paquete de clases individuales.
    |
    */

    'orders' => [

        'endpoint' => '/v2/checkout/orders',

        'intent' => 'CAPTURE',

    ],

    /*
    |--------------------------------------------------------------------------
    | PRODUCTOS Y SUSCRIPCIONES
    |--------------------------------------------------------------------------
    |
    | Membresía grupal con renovación automática mensual.
    |
    */

    'subscriptions' => [

        'products_endpoint' => '/v1/catalogs/products',

        'plans_endpoint' => '/v1/billing/plans',

        'subscriptions_endpoint' => '/v1/billing/subscriptions',

        'interval_unit' => 'MONTH',

        'interval_count' => 1,

    ],

    /*
    |--------------------------------------------------------------------------
    | WEBHOOKS
    |--------------------------------------------------------------------------
    */

    'webhooks' => [

        'id' => env('PAYPAL_WEBHOOK_ID'),

        'verification_endpoint' =>
            '/v1/notifications/verify-webhook-signature',

        'signature_required' => true,

    ],

    /*
    |--------------------------------------------------------------------------
    | CONFIGURACIÓN HTTP
    |--------------------------------------------------------------------------
    */

    'http' => [

        'connect_timeout' => 10,

        'timeout' => 30,

    ],

];
