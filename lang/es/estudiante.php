
<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Identidad del panel
    |--------------------------------------------------------------------------
    */

    'brand_name' => 'fuerte y claro.',
    'brand_short' => 'fc.',
    'student_panel' => 'Mi espacio',
    'student' => 'Estudiante',
    'dashboard' => 'Inicio',

    /*
    |--------------------------------------------------------------------------
    | Grupos de navegación
    |--------------------------------------------------------------------------
    */

    'menu_groups' => [

        'general' => 'Mi espacio',
        'learning' => 'Mi aprendizaje',
        'commercial' => 'Compras y créditos',
        'account' => 'Mi cuenta',

    ],

    /*
    |--------------------------------------------------------------------------
    | Menú lateral
    |--------------------------------------------------------------------------
    */

    'menu' => [

        'dashboard' => 'Inicio',
        'bookings' => 'Mis reservas',
        'classes' => 'Mis clases',
        'schedule' => 'Agenda de encuentros',
        'catalog' => 'Contratar clases',
        'credits' => 'Mis créditos',
        'payments' => 'Mis pagos',
        'profile' => 'Mi perfil',
        'settings' => 'Configuración',
        'website' => 'Volver al sitio web',
        'logout' => 'Cerrar sesión',

    ],

    /*
    |--------------------------------------------------------------------------
    | Navegación y accesibilidad
    |--------------------------------------------------------------------------
    */

    'navigation' => [

        'main' => 'Navegación principal',
        'open_sidebar' => 'Abrir menú lateral',
        'close_sidebar' => 'Cerrar menú lateral',
        'close_mobile_menu' => 'Cerrar menú de navegación',
        'select_language' => 'Seleccionar idioma',
        'user_menu' => 'Menú de usuario',
        'skip_to_content' => 'Ir al contenido principal',
        'coming_soon' => 'Próximamente',
        'back_to_website' => 'Volver al sitio web',

    ],

    /*
    |--------------------------------------------------------------------------
    | Menú de usuario
    |--------------------------------------------------------------------------
    */

    'account' => [

        'my_account' => 'Mi cuenta',
        'my_profile' => 'Mi perfil',
        'change_password' => 'Cambiar contraseña',
        'notifications' => 'Notificaciones',
        'logout' => 'Cerrar sesión',

    ],

    /*
    |--------------------------------------------------------------------------
    | Dashboard
    |--------------------------------------------------------------------------
    */

    'home' => [

        'title' => 'Inicio',
        'eyebrow' => 'Tu espacio de aprendizaje',

        'welcome' => '¡Hola, :name!',
        'description' => 'Cada conversación es una oportunidad para seguir aprendiendo.',

        'overview' => 'Tu actividad',
        'today' => 'Hoy',

        'next_class' => 'Tu próximo encuentro',
        'next_class_description' => 'Consultá los detalles de tu próxima clase.',

        'upcoming_classes' => 'Próximas clases',
        'upcoming_classes_description' => 'Organizá tus próximos encuentros.',

        'recent_activity' => 'Actividad reciente',
        'recent_activity_description' => 'Consultá tus últimos movimientos y reservas.',

        'quick_actions' => 'Accesos rápidos',

        'view_schedule' => 'Ver agenda',
        'view_bookings' => 'Ver mis reservas',
        'view_classes' => 'Ver mis clases',
        'view_all' => 'Ver todo',

    ],

    /*
    |--------------------------------------------------------------------------
    | Indicadores del dashboard
    |--------------------------------------------------------------------------
    */

    'stats' => [

        'available_credits' => 'Créditos disponibles',
        'available_credits_description' => 'Tu saldo para reservar clases.',

        'upcoming_classes' => 'Próximas clases',
        'upcoming_classes_description' => 'Tus encuentros reservados.',

        'completed_classes' => 'Clases realizadas',
        'completed_classes_description' => 'Tu recorrido de aprendizaje.',

        'completed_purchases' => 'Compras realizadas',
        'completed_purchases_description' => 'Tus compras confirmadas.',

        'not_available' => 'Próximamente',

    ],

    /*
    |--------------------------------------------------------------------------
    | Verificación de correo electrónico
    |--------------------------------------------------------------------------
    */

    'verification' => [

        'title' => 'Verificá tu correo electrónico',

        'description' => 'Para contratar clases y realizar pagos, primero necesitamos que verifiques tu dirección de correo electrónico.',

        'action' => 'Verificar correo',
        'resend' => 'Reenviar correo',
        'pending' => 'Verificación pendiente',
        'verified' => 'Correo verificado',

        'purchase_required' => 'Verificá tu correo electrónico para continuar con la compra.',

        'success' => 'Tu correo electrónico está verificado.',

    ],

    /*
    |--------------------------------------------------------------------------
    | Contratación de clases
    |--------------------------------------------------------------------------
    */

    'purchase' => [

        'eyebrow' => 'Seguí aprendiendo',
        'title' => 'Empezá a conversar.',

        'description' => 'Elegí la modalidad que mejor se adapte a vos y disfrutá de una nueva experiencia de aprendizaje.',

        'action' => 'Explorar clases',
        'catalog' => 'Ver catálogo',
        'secure_payment' => 'Pago seguro mediante PayPal',

        'verification_required' => 'Necesitás verificar tu correo electrónico antes de realizar una compra.',

        'profile_inactive' => 'Tu perfil no está habilitado para realizar compras. Contactanos para obtener más información.',

        'coming_soon' => 'La contratación de clases estará disponible próximamente.',

    ],

    /*
    |--------------------------------------------------------------------------
    | Accesos rápidos
    |--------------------------------------------------------------------------
    */

    'quick_actions' => [

        'catalog' => [

            'title' => 'Contratar clases',
            'description' => 'Explorá las modalidades y paquetes disponibles.',

        ],

        'bookings' => [

            'title' => 'Mis reservas',
            'description' => 'Consultá y organizá tus encuentros.',

        ],

        'credits' => [

            'title' => 'Mis créditos',
            'description' => 'Consultá tu saldo y tus movimientos.',

        ],

        'payments' => [

            'title' => 'Mis pagos',
            'description' => 'Revisá el historial de tus compras.',

        ],

        'profile' => [

            'title' => 'Mi perfil',
            'description' => 'Completá o actualizá tus datos personales.',

        ],

        'schedule' => [

            'title' => 'Agenda de encuentros',
            'description' => 'Consultá los horarios disponibles.',

        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Catálogo de servicios
    |--------------------------------------------------------------------------
    */

    'catalog' => [

        'title' => 'Contratar clases',
        'eyebrow' => 'Elegí cómo aprender',

        'description' => 'Encontrá la modalidad que mejor se adapte a tus objetivos, intereses y disponibilidad.',

        'individual' => 'Clases individuales',
        'group' => 'Clases grupales',
        'packages' => 'Paquetes de clases',

        'individual_description' => 'Encuentros personalizados para trabajar a tu ritmo y según tus intereses.',

        'group_description' => 'Compartí conversaciones y experiencias con otros estudiantes.',

        'packages_description' => 'Contratá varios encuentros y organizá tu aprendizaje.',

        'duration' => 'Duración',
        'minutes' => ':minutes minutos',

        'class' => 'Clase',
        'classes' => 'Clases',
        'credits' => 'Créditos',

        'price' => 'Precio',
        'total' => 'Total',
        'currency' => 'Moneda',

        'details' => 'Ver detalles',
        'select' => 'Seleccionar',
        'buy' => 'Contratar',
        'continue' => 'Continuar con la compra',

        'unavailable' => 'No disponible',

        'no_products' => 'Todavía no hay servicios disponibles.',

        'no_products_description' => 'Próximamente podrás contratar tus clases desde este espacio.',

    ],

    /*
    |--------------------------------------------------------------------------
    | Proceso de compra
    |--------------------------------------------------------------------------
    */

    'checkout' => [

        'title' => 'Finalizar compra',
        'eyebrow' => 'Un paso más',

        'description' => 'Revisá los detalles de tu compra antes de realizar el pago.',

        'order_summary' => 'Resumen de compra',
        'order_number' => 'Número de orden',

        'product' => 'Servicio',
        'quantity' => 'Cantidad',
        'unit_price' => 'Precio unitario',
        'subtotal' => 'Subtotal',
        'discount' => 'Descuento',
        'total' => 'Total a pagar',
        'currency' => 'Moneda',

        'payment_method' => 'Método de pago',
        'paypal' => 'PayPal',
        'pay_with_paypal' => 'Pagar con PayPal',

        'secure_payment' => 'Tu pago se procesa de forma segura a través de PayPal.',

        'payment_processing' => 'Estamos procesando tu pago.',

        'payment_confirmed' => 'Tu pago fue confirmado correctamente.',

        'payment_pending' => 'Tu pago está pendiente de confirmación.',

        'payment_cancelled' => 'Cancelaste el proceso de pago.',

        'payment_failed' => 'No pudimos completar el pago.',

        'payment_error' => 'Ocurrió un inconveniente al procesar tu pago. Intentá nuevamente.',

        'credits_added' => 'Los créditos de tu compra fueron acreditados.',

        'credits_pending' => 'Tus créditos estarán disponibles cuando se confirme el pago.',

        'back_to_catalog' => 'Volver al catálogo',
        'back_to_dashboard' => 'Volver al inicio',
        'view_payments' => 'Ver mis pagos',
        'try_again' => 'Intentar nuevamente',

    ],

    /*
    |--------------------------------------------------------------------------
    | Créditos
    |--------------------------------------------------------------------------
    */

    'credits' => [

        'title' => 'Mis créditos',
        'eyebrow' => 'Tu saldo de aprendizaje',

        'description' => 'Consultá tus créditos disponibles y el historial de movimientos.',

        'available' => 'Créditos disponibles',
        'purchased' => 'Créditos adquiridos',
        'used' => 'Créditos utilizados',
        'expired' => 'Créditos vencidos',
        'reserved' => 'Créditos reservados',

        'balance' => 'Saldo',
        'movements' => 'Historial de movimientos',

        'individual' => 'Créditos para clases individuales',
        'group' => 'Créditos para clases grupales',

        'purchase' => 'Compra de créditos',
        'booking' => 'Reserva de clase',
        'refund' => 'Reintegro de créditos',
        'expiration' => 'Vencimiento',
        'adjustment' => 'Ajuste',

        'insufficient' => 'No tenés suficientes créditos para realizar esta reserva.',

        'buy_credits' => 'Adquirir créditos',

        'no_credits' => 'Todavía no tenés créditos disponibles.',

        'no_movements' => 'Todavía no registrás movimientos de créditos.',

    ],

    /*
    |--------------------------------------------------------------------------
    | Pagos
    |--------------------------------------------------------------------------
    */

    'payments' => [

        'title' => 'Mis pagos',
        'eyebrow' => 'Historial de compras',

        'description' => 'Consultá tus compras, comprobantes y estados de pago.',

        'history' => 'Historial de pagos',

        'payment_number' => 'Número de pago',
        'order_number' => 'Número de orden',
        'transaction_id' => 'Identificador de transacción',

        'date' => 'Fecha',
        'product' => 'Servicio',
        'amount' => 'Importe',
        'currency' => 'Moneda',
        'method' => 'Método de pago',
        'status' => 'Estado',

        'details' => 'Detalles del pago',
        'receipt' => 'Comprobante',
        'download_receipt' => 'Descargar comprobante',

        'no_payments' => 'Todavía no realizaste ninguna compra.',

        'no_payments_description' => 'Cuando contrates una clase o un paquete, podrás consultar los detalles de tu pago desde acá.',

    ],

    /*
    |--------------------------------------------------------------------------
    | Reservas
    |--------------------------------------------------------------------------
    */

    'bookings' => [

        'title' => 'Mis reservas',
        'eyebrow' => 'Organizá tus encuentros',

        'description' => 'Consultá y administrá las reservas de tus clases.',

        'upcoming' => 'Próximas reservas',
        'history' => 'Historial de reservas',

        'new' => 'Reservar una clase',
        'date' => 'Fecha',
        'time' => 'Horario',
        'duration' => 'Duración',
        'modality' => 'Modalidad',
        'teacher' => 'Profesora',
        'status' => 'Estado',

        'confirm' => 'Confirmar reserva',
        'cancel' => 'Cancelar reserva',
        'reschedule' => 'Reprogramar reserva',
        'details' => 'Ver reserva',

        'credits_required' => 'Créditos necesarios',

        'confirmed' => 'Tu reserva fue confirmada.',
        'cancelled' => 'Tu reserva fue cancelada.',

        'no_bookings' => 'Todavía no tenés clases reservadas.',

        'no_bookings_description' => 'Cuando reserves tu primer encuentro, podrás consultar todos sus detalles desde este espacio.',

        'confirm_cancellation' => '¿Querés cancelar esta reserva?',

    ],

    /*
    |--------------------------------------------------------------------------
    | Clases
    |--------------------------------------------------------------------------
    */

    'classes' => [

        'title' => 'Mis clases',
        'eyebrow' => 'Tu recorrido de aprendizaje',

        'description' => 'Consultá tus próximos encuentros y las clases que ya realizaste.',

        'upcoming' => 'Próximas clases',
        'completed' => 'Clases realizadas',
        'history' => 'Historial de clases',

        'individual' => 'Individual',
        'group' => 'Grupal',

        'date' => 'Fecha',
        'time' => 'Horario',
        'duration' => 'Duración',
        'topic' => 'Tema',
        'teacher' => 'Profesora',
        'modality' => 'Modalidad',

        'join' => 'Ingresar a la clase',
        'meeting_link' => 'Enlace del encuentro',
        'details' => 'Ver detalles',

        'no_classes' => 'Todavía no tenés clases realizadas.',

        'no_classes_description' => 'Tu recorrido de aprendizaje se irá construyendo con cada encuentro.',

        'meeting_link_pending' => 'El enlace del encuentro todavía no está disponible.',

    ],

    /*
    |--------------------------------------------------------------------------
    | Agenda
    |--------------------------------------------------------------------------
    */

    'schedule' => [

        'title' => 'Agenda de encuentros',
        'eyebrow' => 'Encontrá tu momento',

        'description' => 'Consultá los horarios disponibles y elegí cuándo querés conversar.',

        'available' => 'Disponible',
        'unavailable' => 'No disponible',
        'full' => 'Sin lugares disponibles',

        'select_date' => 'Seleccionar fecha',
        'select_time' => 'Seleccionar horario',

        'timezone' => 'Zona horaria',
        'local_time' => 'Tu horario local',

        'book' => 'Reservar',
        'previous' => 'Anterior',
        'next' => 'Siguiente',
        'today' => 'Hoy',

        'no_availability' => 'No hay horarios disponibles para la fecha seleccionada.',

    ],

    /*
    |--------------------------------------------------------------------------
    | Perfil del estudiante
    |--------------------------------------------------------------------------
    */

    'profile' => [

        'title' => 'Mi perfil',
        'eyebrow' => 'Conozcámonos mejor',

        'description' => 'Completá tus datos para que podamos acompañarte mejor en tu aprendizaje.',

        'personal_information' => 'Información personal',
        'learning_information' => 'Información de aprendizaje',
        'preferences' => 'Preferencias',
        'security' => 'Seguridad de la cuenta',

        'name' => 'Nombre completo',
        'email' => 'Correo electrónico',
        'phone' => 'Teléfono',
        'country' => 'País',
        'timezone' => 'Zona horaria',
        'language' => 'Idioma de la plataforma',

        'native_language' => 'Idioma nativo',
        'spanish_level' => 'Nivel de español',
        'goals' => 'Objetivos de aprendizaje',
        'interests' => 'Intereses personales',

        'goals_placeholder' => 'Contanos qué te gustaría lograr aprendiendo español.',

        'interests_placeholder' => '¿Sobre qué temas te gustaría conversar?',

        'photo' => 'Foto de perfil',
        'change_photo' => 'Cambiar foto',
        'remove_photo' => 'Eliminar foto',

        'edit' => 'Editar perfil',
        'save' => 'Guardar cambios',

        'updated' => 'Tu perfil se actualizó correctamente.',

        'level_not_assigned' => 'Sin nivel asignado',

        'levels' => [

            'A1' => 'A1 - Inicial',
            'A2' => 'A2 - Básico',
            'B1' => 'B1 - Intermedio',
            'B2' => 'B2 - Intermedio avanzado',
            'C1' => 'C1 - Avanzado',
            'C2' => 'C2 - Dominio',

        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Estados vacíos y módulos pendientes
    |--------------------------------------------------------------------------
    */

    'empty' => [

        'no_results' => 'No encontramos resultados.',
        'no_records' => 'No hay registros disponibles.',

        'no_activity' => 'Todavía no hay actividad.',

        'no_activity_description' => 'Tus compras, reservas y encuentros aparecerán acá.',

        'module_pending' => 'Próximamente',

        'module_pending_description' => 'Estamos preparando este espacio para vos.',

    ],

    /*
    |--------------------------------------------------------------------------
    | Estados generales
    |--------------------------------------------------------------------------
    */

    'status' => [

        'active' => 'Activo',
        'inactive' => 'Inactivo',
        'enabled' => 'Habilitado',
        'disabled' => 'Deshabilitado',

        'available' => 'Disponible',
        'unavailable' => 'No disponible',

        'pending' => 'Pendiente',
        'processing' => 'En proceso',
        'confirmed' => 'Confirmado',
        'completed' => 'Completado',
        'cancelled' => 'Cancelado',

        'paid' => 'Pagado',
        'failed' => 'Fallido',
        'refunded' => 'Reembolsado',
        'partially_refunded' => 'Reembolsado parcialmente',
        'reversed' => 'Revertido',

        'expired' => 'Vencido',
        'reserved' => 'Reservado',

        'verified' => 'Verificado',
        'unverified' => 'Sin verificar',

    ],

    /*
    |--------------------------------------------------------------------------
    | Acciones generales
    |--------------------------------------------------------------------------
    */

    'actions' => [

        'new' => 'Nuevo',
        'create' => 'Crear',
        'edit' => 'Editar',
        'save' => 'Guardar',
        'cancel' => 'Cancelar',
        'close' => 'Cerrar',
        'back' => 'Volver',
        'continue' => 'Continuar',
        'confirm' => 'Confirmar',
        'view' => 'Ver',
        'details' => 'Detalles',
        'search' => 'Buscar',
        'filter' => 'Filtrar',
        'clear_filters' => 'Limpiar filtros',
        'update' => 'Actualizar',
        'download' => 'Descargar',
        'retry' => 'Intentar nuevamente',
        'actions' => 'Acciones',

    ],

    /*
    |--------------------------------------------------------------------------
    | Campos generales
    |--------------------------------------------------------------------------
    */

    'fields' => [

        'name' => 'Nombre',
        'email' => 'Correo electrónico',
        'date' => 'Fecha',
        'time' => 'Horario',
        'status' => 'Estado',
        'description' => 'Descripción',
        'amount' => 'Importe',
        'quantity' => 'Cantidad',
        'total' => 'Total',
        'from' => 'Desde',
        'to' => 'Hasta',
        'all' => 'Todos',
        'select' => 'Seleccionar',
        'search_placeholder' => 'Buscar...',

    ],

    /*
    |--------------------------------------------------------------------------
    | Mensajes generales
    |--------------------------------------------------------------------------
    */

    'messages' => [

        'saved' => 'Los cambios se guardaron correctamente.',
        'updated' => 'La información se actualizó correctamente.',
        'error' => 'Ocurrió un inconveniente. Intentá nuevamente.',

        'unauthorized' => 'No tenés autorización para acceder a esta sección.',

        'profile_inactive' => 'Tu perfil de estudiante no está habilitado.',

        'session_expired' => 'Tu sesión ha expirado. Iniciá sesión nuevamente.',

        'confirm_action' => '¿Querés continuar con esta acción?',

    ],

    /*
    |--------------------------------------------------------------------------
    | Idiomas
    |--------------------------------------------------------------------------
    */

    'languages' => [

        'es' => 'Español',
        'en' => 'Inglés',

    ],

    /*
    |--------------------------------------------------------------------------
    | Pie de página
    |--------------------------------------------------------------------------
    */

    'footer' => [

        'all_rights_reserved' => 'Todos los derechos reservados.',
        'student_space' => 'Tu espacio de aprendizaje.',
        'website' => 'Sitio web',
        'contact' => 'Contacto',
        'terms' => 'Términos y condiciones',
        'privacy' => 'Política de privacidad',

    ],

];
