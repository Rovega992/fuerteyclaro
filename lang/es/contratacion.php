<?php

return [

    /*
    |--------------------------------------------------------------------------
    | INFORMACIÓN GENERAL
    |--------------------------------------------------------------------------
    */

    'title' => 'Contratación',

    'subtitle' => 'Estás a un paso de formar parte de Fuerte y Claro.',

    'description' => 'Completá tus datos para contratar el servicio seleccionado.',

    /*
    |--------------------------------------------------------------------------
    | PASOS DE CONTRATACIÓN
    |--------------------------------------------------------------------------
    */

    'steps' => [

        'product' => 'Elegí tu servicio',

        'details' => 'Completá tus datos',

        'payment' => 'Realizá el pago',

        'activation' => 'Accedé a tu cuenta',

        'booking' => 'Reservá tus encuentros',

    ],

    /*
    |--------------------------------------------------------------------------
    | FORMULARIO
    |--------------------------------------------------------------------------
    */

    'form' => [

        'title' => 'Completá tus datos',

        'description' => 'Necesitamos algunos datos para registrar tu contratación.',

        'personal_information' => 'Información personal',

        'preferences' => 'Preferencias',

        'legal_information' => 'Términos y condiciones',

        'required_fields' => 'Los campos identificados con un asterisco (*) son obligatorios.',

        'optional' => 'Opcional',

        'existing_account' => '¿Ya tenés una cuenta?',

        'login' => 'Iniciá sesión',

        'authenticated' => 'Estás realizando esta contratación desde tu cuenta de estudiante.',

        'account_information' => 'No necesitás crear una cuenta antes de contratar. Una vez confirmado el pago, te enviaremos las instrucciones para acceder a Fuerte y Claro.',

    ],

    /*
    |--------------------------------------------------------------------------
    | CAMPOS DEL FORMULARIO
    |--------------------------------------------------------------------------
    */

    'fields' => [

        'name' => 'Nombre y apellido',

        'email' => 'Correo electrónico',

        'phone' => 'Teléfono',

        'country' => 'País',

        'language' => 'Idioma',

        'timezone' => 'Zona horaria',

        'terms' => 'Términos y condiciones',

        'privacy' => 'Política de privacidad',

    ],

    /*
    |--------------------------------------------------------------------------
    | PLACEHOLDERS
    |--------------------------------------------------------------------------
    */

    'placeholders' => [

        'name' => 'Ingresá tu nombre completo',

        'email' => 'nombre@correo.com',

        'phone' => 'Incluí el código internacional',

        'country' => 'Seleccioná tu país',

        'timezone' => 'Seleccioná tu zona horaria',

    ],

    /*
    |--------------------------------------------------------------------------
    | TEXTOS DE AYUDA
    |--------------------------------------------------------------------------
    */

    'help' => [

        'email' => 'Utilizaremos este correo para enviarte la información de tu contratación y las instrucciones de acceso a tu cuenta.',

        'phone' => 'Incluí el código de país si decidís proporcionar tu número de teléfono.',

        'country' => 'Seleccioná tu país de residencia.',

        'timezone' => 'Nos permitirá mostrarte los horarios de los encuentros según tu ubicación.',

        'language' => 'Idioma en el que recibirás las comunicaciones del servicio.',

        'account' => 'Si ya tenés una cuenta, podrás acceder a los servicios adquiridos una vez confirmada la contratación y validada tu identidad.',

    ],

    /*
    |--------------------------------------------------------------------------
    | INFORMACIÓN DEL PRODUCTO
    |--------------------------------------------------------------------------
    */

    'product' => [

        'selected' => 'Servicio seleccionado',

        'group' => 'Membresía grupal',

        'individual' => 'Clase individual',

        'package' => 'Paquete de clases individuales',

        'group_modality' => 'Modalidad grupal',

        'individual_modality' => 'Modalidad individual',

        'group_sessions' => '{1} :count encuentro grupal|[2,*] :count encuentros grupales',

        'individual_sessions' => '{1} :count clase individual|[2,*] :count clases individuales',

        'sessions_included' => 'Encuentros incluidos',

        'monthly' => 'Por mes',

        'annual' => 'Por año',

        'one_time' => 'Pago único',

        'subscription' => 'Suscripción',

        'automatic_renewal' => 'Renovación automática',

        'no_automatic_renewal' => 'Sin renovación automática',

        'monthly_renewal' => 'La membresía se renueva automáticamente cada mes hasta que solicites su cancelación.',

        'one_time_description' => 'Realizás un único pago por el servicio seleccionado.',

        'booking_deadline' => '{1} :count día para reservar|[2,*] :count días para reservar',

        'group_deadline' => 'Disponés de :days días desde la confirmación del pago para elegir un grupo disponible.',

        'individual_deadline' => 'Disponés de :days días desde la confirmación del pago para reservar tus clases individuales.',

        'booking_information' => 'Los encuentros podrán realizarse después de ese plazo, siempre que hayan sido reservados dentro del período habilitado.',

        'unavailable' => 'Este servicio no está disponible para nuevas contrataciones.',

    ],

    /*
    |--------------------------------------------------------------------------
    | RESUMEN DE LA ORDEN
    |--------------------------------------------------------------------------
    */

    'summary' => [

        'title' => 'Tu contratación',

        'description' => 'Revisá los datos de tu compra antes de continuar.',

        'order_number' => 'Número de orden',

        'product' => 'Servicio',

        'quantity' => 'Cantidad',

        'unit_price' => 'Precio unitario',

        'subtotal' => 'Subtotal',

        'discount' => 'Descuento',

        'total' => 'Total a pagar',

        'currency' => 'Moneda',

        'payment_type' => 'Tipo de pago',

        'billing_interval' => 'Frecuencia de facturación',

        'booking_deadline' => 'Plazo para reservar',

        'buyer' => 'Datos del comprador',

        'created_at' => 'Fecha de contratación',

        'expires_at' => 'Vencimiento de la orden',

        'paid_at' => 'Fecha de pago',

        'status' => 'Estado',

        'monthly_total' => 'Total mensual',

        'one_time_total' => 'Total del pago único',

        'currency_information' => 'Todos los importes se expresan en dólares estadounidenses (USD).',

    ],

    /*
    |--------------------------------------------------------------------------
    | TÉRMINOS Y PRIVACIDAD
    |--------------------------------------------------------------------------
    */

    'legal' => [

        'accept_terms' => 'Acepto los términos y condiciones del servicio.',

        'accept_privacy' => 'Acepto la política de privacidad.',

        'terms_link' => 'Leer términos y condiciones',

        'privacy_link' => 'Leer política de privacidad',

        'subscription_notice' => 'Al confirmar la suscripción, autorizás los cobros recurrentes correspondientes a la membresía contratada.',

        'one_time_notice' => 'Esta contratación corresponde a un pago único y no genera cobros recurrentes.',

    ],

    /*
    |--------------------------------------------------------------------------
    | ACCIONES
    |--------------------------------------------------------------------------
    */

    'actions' => [
        'back_to_checkout' => 'Volver a la contratación',


        'contract' => 'Contratar servicio',

        'subscribe' => 'Suscribirme',

        'buy_class' => 'Contratar clase',

        'buy_package' => 'Contratar paquete',

        'continue' => 'Continuar',

        'continue_to_payment' => 'Continuar al pago',

        'pay_with_paypal' => 'Pagar con PayPal',

        'subscribe_with_paypal' => 'Suscribirme con PayPal',

        'back' => 'Volver',

        'back_to_catalog' => 'Volver a los servicios',

        'back_to_home' => 'Volver al inicio',

        'cancel' => 'Cancelar contratación',

        'retry' => 'Volver a intentar',

        'login' => 'Iniciar sesión',

        'dashboard' => 'Ir a mi cuenta',

        'view_order' => 'Ver contratación',

        'contact' => 'Contactar con Fuerte y Claro',

        'processing' => 'Procesando...',
        'resend_activation' => 'Solicitar un nuevo enlace de activación',


        'confirm_payment' => 'Verificar pago',

        'check_subscription_payment' => 'Verificar pago',

        'refresh_order_status' => 'Actualizar estado',
    ],

    /*
    |--------------------------------------------------------------------------
    | ESTADOS DE LAS ÓRDENES
    |--------------------------------------------------------------------------
    */

    'status' => [

        'pendiente' => 'Pendiente de pago',

        'procesando' => 'Procesando pago',

        'pagada' => 'Pagada',

        'cancelada' => 'Cancelada',

        'vencida' => 'Vencida',

        'fallida' => 'Pago fallido',

        'reembolsada' => 'Reembolsada',

        'reembolsada_parcialmente' => 'Reembolsada parcialmente',

    ],

    /*
    |--------------------------------------------------------------------------
    | PAGO
    |--------------------------------------------------------------------------
    */

    'payment' => [
        'not_paid_title' => 'Pago no realizado',
        'not_paid_description' => 'Podés retomar tu contratación.',


        'title' => 'Realizá el pago',

        'description' => 'Completá el pago mediante PayPal para confirmar tu contratación.',

        'secure' => 'Pago seguro mediante PayPal',

        'secure_description' => 'Los datos de tu medio de pago se procesan directamente a través de PayPal.',

        'pending_title' => 'Pago pendiente',

        'pending_description' => 'Todavía no recibimos la confirmación del pago.',

        'processing_title' => 'Estamos confirmando tu pago',

        'processing_description' => 'Aguardá unos instantes. No realices otro pago.',

        'success_title' => '¡Pago confirmado!',

        'success_description' => 'Gracias por tu contratación.',

        'cancelled_title' => 'Pago interrumpido',

        'cancelled_description' => 'El proceso de pago fue interrumpido. Podés consultar el estado de tu contratación antes de volver a intentarlo.',

        'failed_title' => 'No pudimos confirmar el pago',

        'failed_description' => 'No fue posible confirmar esta operación. Verificá su estado antes de realizar un nuevo pago.',

        'expired_title' => 'La contratación venció',

        'expired_description' => 'Esta orden ya no admite nuevos pagos. Podés regresar al catálogo para iniciar otra contratación.',

        'unavailable' => 'El sistema de pagos no está disponible en este momento.',


        'approval_help' => 'Si ya aprobaste el pago en PayPal, utilizá esta opción para verificarlo.',
        'auto_refresh' => 'Esta página se actualizará automáticamente.',

        'auto_refresh_timeout' => 'La confirmación está demorando. Verificá tu pago antes de volver a pagar.',

        'auto_refresh_waiting' => 'Confirmando tu pago...',
    ],

    /*
    |--------------------------------------------------------------------------
    | ACTIVACIÓN DE LA CUENTA
    |--------------------------------------------------------------------------
    */

    'activation' => [

        'title' => '¡Te damos la bienvenida a Fuerte y Claro!',

        'description' => 'Tu contratación fue confirmada.',

        'email_sent' => 'Te enviamos un correo electrónico con las instrucciones para activar tu cuenta. Revisá también la carpeta de correo no deseado.',
        'resend_required' => 'Necesitás solicitar un nuevo enlace para activar tu cuenta. Tu contratación ya está confirmada y no necesitás realizar otro pago.',
        'check_email' => 'Revisá tu bandeja de entrada y, si no encontrás nuestro mensaje, consultá la carpeta de correo no deseado.',

        'create_password' => 'Creá tu contraseña para acceder a tu cuenta.',

        'existing_account' => 'Si ya tenés una cuenta, seguí las instrucciones enviadas a tu correo para acceder a los servicios contratados.',

        'pending' => 'Estamos preparando tu acceso a Fuerte y Claro.',

        'completed' => 'Tu cuenta está lista para acceder a los servicios contratados.',

        'group_booking' => 'Ingresá a tu cuenta para consultar los grupos disponibles y elegir el que mejor se adapte a tus horarios.',

        'individual_booking' => 'Ingresá a tu cuenta para consultar la agenda y reservar tus clases individuales.',

        'booking_deadline' => 'Recordá que tenés :days días desde la confirmación del pago para realizar tus reservas.',

        'ownership_verification_required' => 'Tu pago se ha confirmado correctamente. Para vincular esta contratación con tu cuenta, necesitamos verificar su titularidad. Comunicate con nosotros para completar el proceso. No es necesario realizar otro pago.',

        'manual_review_required' => 'Tu pago se ha confirmado correctamente, pero la contratación requiere una revisión administrativa. Comunicate con nosotros para completar el proceso. No es necesario realizar otro pago.',

    ],

    /*
    |--------------------------------------------------------------------------
    | MENSAJES GENERALES
    |--------------------------------------------------------------------------
    */

    'messages' => [

        'order_created' => 'Tu contratación fue registrada correctamente.',

        'order_not_found' => 'No encontramos la contratación solicitada.',

        'order_unavailable' => 'Esta contratación no está disponible.',

        'order_cancelled' => 'La contratación fue cancelada.',

        'order_expired' => 'El plazo para pagar esta contratación ha vencido.',

        'order_already_paid' => 'Esta contratación ya registra un pago confirmado.',

        'order_cannot_be_paid' => 'Esta contratación no se encuentra habilitada para recibir un nuevo pago.',

        'order_cannot_be_cancelled' => 'Esta contratación no puede cancelarse en su estado actual.',

        'product_unavailable' => 'El servicio seleccionado ya no está disponible para nuevas contrataciones.',

        'product_changed' => 'Las condiciones comerciales del servicio cambiaron. Revisá nuevamente la información antes de continuar.',

        'unauthorized' => 'No tenés autorización para acceder a esta contratación.',

        'error' => 'Ocurrió un error al procesar tu solicitud. Por favor, volvé a intentarlo.',

        'checkout_pending' => 'Próximamente estará disponible la contratación en línea.',

        'legal_unavailable' => 'La contratación no está disponible hasta que se publiquen las condiciones del servicio.',


        'paypal_unavailable' => 'No pudimos completar la consulta u operación con PayPal. Verificá el estado de tu contratación antes de realizar otro pago.',

        'paypal_confirmed' => 'Tu pago fue confirmado correctamente.',

        'paypal_pending' => 'Todavía no recibimos la confirmación del pago. Consultá el estado de tu contratación antes de realizar otro pago.',
    ],

    /*
    |--------------------------------------------------------------------------
    | VALIDACIONES
    |--------------------------------------------------------------------------
    */

    'validation' => [

        'name_required' => 'Ingresá tu nombre y apellido.',

        'name_min' => 'El nombre debe contener al menos 2 caracteres.',

        'name_max' => 'El nombre no puede superar los 255 caracteres.',

        'email_required' => 'Ingresá tu correo electrónico.',

        'email_invalid' => 'Ingresá una dirección de correo electrónico válida.',

        'email_max' => 'El correo electrónico no puede superar los 255 caracteres.',

        'existing_email' => 'Este correo electrónico ya está registrado. Iniciá sesión para continuar con la contratación. Si todavía no activaste tu cuenta, solicitá un nuevo correo de activación.',

        'phone_invalid' => 'Ingresá un número de teléfono válido.',

        'phone_max' => 'El teléfono no puede superar los 30 caracteres.',

        'country_invalid' => 'Seleccioná un país válido.',

        'timezone_invalid' => 'Seleccioná una zona horaria válida.',

        'terms_required' => 'Debés aceptar los términos y condiciones para continuar.',

        'privacy_required' => 'Debés aceptar la política de privacidad para continuar.',

        'protected_field' => 'La solicitud contiene información que no puede modificarse.',

        'product_not_found' => 'No encontramos el servicio seleccionado.',

        'product_unavailable' => 'El servicio seleccionado no está disponible para nuevas contrataciones.',

        'invalid_product' => 'La configuración comercial del servicio no es válida.',

        'invalid_interval' => 'La frecuencia de facturación del servicio no está habilitada.',

        'invalid_currency' => 'La moneda del servicio no está habilitada.',

    ],

];
