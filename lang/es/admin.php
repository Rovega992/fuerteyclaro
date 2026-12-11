<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Identidad y textos generales
    |--------------------------------------------------------------------------
    */

    'brand_name' => 'Fuerte y Claro',
    'brand_short' => 'FC',
    'administration' => 'Administración',
    'admin_panel' => 'Panel de administración',
    'administrator' => 'Administrador',
    'dashboard' => 'Inicio',

    /*
    |--------------------------------------------------------------------------
    | Grupos del menú lateral
    |--------------------------------------------------------------------------
    */

    'menu_groups' => [
        'general' => 'General',
        'community' => 'Comunidad',
        'academic' => 'Gestión académica',
        'commercial' => 'Gestión comercial',
        'system' => 'Sistema',
    ],

    /*
    |--------------------------------------------------------------------------
    | Opciones del menú lateral
    |--------------------------------------------------------------------------
    */

    'menu' => [
        'dashboard' => 'Inicio',
        'students' => 'Estudiantes',
        'teachers' => 'Profesores',
        'academic_management' => 'Gestión académica',
        'schedule' => 'Agenda',
        'classes' => 'Clases',
        'bookings' => 'Reservas',
        'payments' => 'Pagos',
        'plans' => 'Planes y créditos',
        'settings' => 'Configuración',
        'website' => 'Sitio web',
        'logout' => 'Cerrar sesión',
        'products' => 'Productos',
    ],

    /*
    |--------------------------------------------------------------------------
    | Navegación y accesibilidad
    |--------------------------------------------------------------------------
    */

    'navigation' => [
        'main' => 'Navegación principal',
        'open_sidebar' => 'Expandir menú',
        'close_sidebar' => 'Contraer menú',
        'close_mobile_menu' => 'Cerrar menú',
        'select_language' => 'Seleccionar idioma',
        'user_menu' => 'Menú de usuario',
        'skip_to_content' => 'Ir al contenido principal',
        'coming_soon' => 'Próximamente',
        'back_to_website' => 'Volver al sitio web',
    ],

    /*
    |--------------------------------------------------------------------------
    | Cuenta del usuario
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
    | Página de inicio del panel administrativo
    |--------------------------------------------------------------------------
    */

    'home' => [
        'title' => 'Panel de administración',
        'welcome' => 'Te damos la bienvenida, :name',
        'description' => 'Resumen general de la actividad de Fuerte y Claro.',
        'overview' => 'Resumen general',
        'today' => 'Hoy',
        'upcoming_classes' => 'Próximos encuentros',
        'upcoming_classes_description' => 'Clases y encuentros programados.',
        'recent_activity' => 'Actividad reciente',
        'recent_activity_description' => 'Últimos movimientos registrados en el sistema.',
        'quick_actions' => 'Accesos rápidos',
        'view_schedule' => 'Ver agenda',
        'view_all' => 'Ver todos',
    ],

    /*
    |--------------------------------------------------------------------------
    | Indicadores del dashboard
    |--------------------------------------------------------------------------
    */

    'stats' => [
        'active_students' => 'Estudiantes activos',
        'active_students_description' => 'Estudiantes actualmente activos.',

        'upcoming_classes' => 'Próximas clases',
        'upcoming_classes_description' => 'Clases pendientes de realización.',

        'pending_bookings' => 'Reservas pendientes',
        'pending_bookings_description' => 'Reservas pendientes de confirmación.',

        'monthly_revenue' => 'Ingresos del mes',
        'monthly_revenue_description' => 'Pagos confirmados durante el mes.',

        'not_available' => 'Información aún no disponible',
    ],

    /*
    |--------------------------------------------------------------------------
    | Estados vacíos
    |--------------------------------------------------------------------------
    */

    'empty' => [
        'no_classes' => 'No hay encuentros programados',
        'no_classes_description' => 'Los próximos encuentros aparecerán en esta sección.',

        'no_activity' => 'Sin actividad reciente',
        'no_activity_description' => 'Los movimientos del sistema aparecerán en esta sección.',

        'no_results' => 'No se encontraron resultados',
        'no_records' => 'No hay registros disponibles',

        'module_pending' => 'Módulo en desarrollo',
        'module_pending_description' => 'Esta funcionalidad estará disponible próximamente.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Acciones generales
    |--------------------------------------------------------------------------
    */

    'actions' => [
        'new' => 'Nuevo',
        'create' => 'Crear',
        'add' => 'Agregar',
        'edit' => 'Editar',
        'delete' => 'Eliminar',
        'save' => 'Guardar',
        'cancel' => 'Cancelar',
        'close' => 'Cerrar',
        'back' => 'Volver',
        'view' => 'Ver',
        'details' => 'Detalles',
        'search' => 'Buscar',
        'filter' => 'Filtrar',
        'clear_filters' => 'Limpiar filtros',
        'update' => 'Actualizar',
        'confirm' => 'Confirmar',
        'export' => 'Exportar',
        'download' => 'Descargar',
        'actions' => 'Acciones',
        'enable' => 'Habilitar',
        'disable' => 'Deshabilitar',
    ],

    /*
    |--------------------------------------------------------------------------
    | Estados generales
    |--------------------------------------------------------------------------
    */

    'status' => [
        'active' => 'Activo',
        'inactive' => 'Inactivo',
        'pending' => 'Pendiente',
        'confirmed' => 'Confirmado',
        'cancelled' => 'Cancelado',
        'completed' => 'Completado',
        'enabled' => 'Habilitado',
        'disabled' => 'Deshabilitado',
    ],

    /*
    |--------------------------------------------------------------------------
    | Filtros y campos generales
    |--------------------------------------------------------------------------
    */

    'fields' => [
        'name' => 'Nombre',
        'email' => 'Correo electrónico',
        'date' => 'Fecha',
        'time' => 'Hora',
        'status' => 'Estado',
        'description' => 'Descripción',
        'created_at' => 'Fecha de creación',
        'updated_at' => 'Última actualización',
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
        'created' => 'El registro se creó correctamente.',
        'updated' => 'El registro se actualizó correctamente.',
        'deleted' => 'El registro se eliminó correctamente.',
        'error' => 'No se pudo completar la operación.',
        'confirm_delete' => '¿Confirmas que deseas eliminar este registro?',
        'irreversible_action' => 'Esta acción no se puede deshacer.',
        'unauthorized' => 'No tienes permisos para realizar esta acción.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Pie de página
    |--------------------------------------------------------------------------
    */

    'footer' => [
        'all_rights_reserved' => 'Todos los derechos reservados.',
        'management_system' => 'Sistema de gestión',
    ],

];