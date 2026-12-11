<?php

return [

    /*
    |--------------------------------------------------------------------------
    | HABILITACIÓN DEL SISTEMA DE CONTRATACIÓN
    |--------------------------------------------------------------------------
    |
    | Permite habilitar o deshabilitar las nuevas contrataciones
    | sin afectar las compras realizadas anteriormente.
    |
    */

    'habilitado' => env('CONTRATACION_HABILITADA', false),

    /*
    |--------------------------------------------------------------------------
    | CONFIGURACIÓN COMERCIAL
    |--------------------------------------------------------------------------
    */

    'comercial' => [

        'moneda' => 'USD',

        'monedas_permitidas' => [
            'USD',
        ],

        'modalidades_permitidas' => [
            'grupal',
            'individual',
        ],

        'tipos_pago_permitidos' => [
            'unico',
            'suscripcion',
        ],

        'intervalos_permitidos' => [
            'mensual',
        ],

        'cantidad_maxima_productos' => 1,

        'descuentos_habilitados' => false,

    ],

    /*
    |--------------------------------------------------------------------------
    | CONFIGURACIÓN DE LAS ÓRDENES
    |--------------------------------------------------------------------------
    |
    | El vencimiento de una orden impaga es independiente
    | del plazo disponible para reservar los encuentros.
    |
    | Un valor nulo indica que todavía no se ha establecido
    | un vencimiento automático para las órdenes impagas.
    |
    */

    'ordenes' => [

        'vencimiento_minutos' => env(
            'CONTRATACION_ORDEN_VENCIMIENTO_MINUTOS',
            null
        ),

        'cancelacion_pendiente_habilitada' => true,

        'reintentos_pago_habilitados' => false,

    ],

    /*
    |--------------------------------------------------------------------------
    | CONFIGURACIÓN DE LOS COMPRADORES
    |--------------------------------------------------------------------------
    */

    'compradores' => [

        'visitantes_habilitados' => true,

        'estudiantes_habilitados' => true,

        'requiere_email_verificado' => true,

        'telefono_obligatorio' => false,

        'pais_obligatorio' => false,

        'zona_horaria_obligatoria' => true,

        'zona_horaria_predeterminada' => 'UTC',

        'idiomas_permitidos' => [
            'es',
            'en',
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | CONFIGURACIÓN LEGAL
    |--------------------------------------------------------------------------
    |
    | Las contrataciones no podrán completarse mientras
    | los documentos legales no estén publicados y sus
    | versiones correspondientes no estén configuradas.
    |
    */

    'legal' => [

        'publicados' => env(
            'CONTRATACION_LEGAL_PUBLICADOS',
            false
        ),

        'terminos_version' => env(
            'CONTRATACION_TERMINOS_VERSION',
            null
        ),

        'privacidad_version' => env(
            'CONTRATACION_PRIVACIDAD_VERSION',
            null
        ),

    ],

    /*
    |--------------------------------------------------------------------------
    | CONFIGURACIÓN DE LOS PAGOS
    |--------------------------------------------------------------------------
    */

    'pagos' => [

        'habilitados' => env(
            'CONTRATACION_PAGOS_HABILITADOS',
            false
        ),

        'proveedor' => 'paypal',

    ],

    /*
    |--------------------------------------------------------------------------
    | CONFIGURACIÓN DE LA ACTIVACIÓN DE CUENTAS
    |--------------------------------------------------------------------------
    |
    | La creación automática de cuentas se realizará
    | únicamente después de confirmar el pago.
    |
    | El vencimiento de los enlaces de activación es
    | independiente de los plazos comerciales.
    |
    */

    'activacion' => [

        /*
        |--------------------------------------------------------------------------
        | Habilitación
        |--------------------------------------------------------------------------
        */

        'automatica' => env(
            'CONTRATACION_ACTIVACION_AUTOMATICA',
            false
        ),

        'requiere_pago_confirmado' => true,

        'requiere_validacion_email' => true,

        /*
        |--------------------------------------------------------------------------
        | Vigencia de los enlaces
        |--------------------------------------------------------------------------
        */

        'vencimiento_horas' => (int) env(
            'CONTRATACION_ACTIVACION_VENCIMIENTO_HORAS',
            48
        ),

        'revocar_enlaces_anteriores' => true,

        /*
        |--------------------------------------------------------------------------
        | Reenvío de enlaces
        |--------------------------------------------------------------------------
        */

        'reenvio' => [

            'habilitado' => true,

            'espera_minutos' => (int) env(
                'CONTRATACION_ACTIVACION_REENVIO_ESPERA_MINUTOS',
                5
            ),

            'maximo_envios_diarios' => (int) env(
                'CONTRATACION_ACTIVACION_MAXIMO_ENVIOS_DIARIOS',
                5
            ),

        ],

        /*
        |--------------------------------------------------------------------------
        | Contraseña de la cuenta
        |--------------------------------------------------------------------------
        */

        'password' => [

            'longitud_minima' => 12,

            'longitud_maxima' => 72,

        ],

        /*
        |--------------------------------------------------------------------------
        | Acceso a la cuenta
        |--------------------------------------------------------------------------
        */

        'inicio_sesion_automatico' => false,

    ],

];