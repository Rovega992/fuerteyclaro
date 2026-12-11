/*
|--------------------------------------------------------------------------
| FUERTE Y CLARO - SISTEMA GLOBAL DE NOTIFICACIONES
|--------------------------------------------------------------------------
| Notificaciones Toast y ventanas de confirmación mediante SweetAlert2.
|--------------------------------------------------------------------------
*/

(function () {

    'use strict';

    /*
    |--------------------------------------------------------------------------
    | CONFIGURACIÓN GENERAL
    |--------------------------------------------------------------------------
    */

    const configuracion = {
        posicion: 'top-end',
        duracion: 4000,
        duracionError: 6000,
        duracionAdvertencia: 5000,
    };


    /*
    |--------------------------------------------------------------------------
    | COLORES DE NOTIFICACIONES
    |--------------------------------------------------------------------------
    */

    const colores = {
        success: '#65866B',
        error: '#B85C50',
        warning: '#C69B52',
        info: '#64849A',
    };


    /*
    |--------------------------------------------------------------------------
    | IDIOMA
    |--------------------------------------------------------------------------
    */

    const idioma = document.documentElement.lang
        .toLowerCase()
        .startsWith('en')
        ? 'en'
        : 'es';

    const traducciones = {
        es: {
            confirmar: 'Confirmar',
            cancelar: 'Cancelar',
            eliminar: 'Eliminar',
            cerrar: 'Cerrar',
            tituloConfirmacion: '¿Confirmar operación?',
            tituloEliminar: '¿Eliminar registro?',
            mensajeEliminar: 'Esta acción no se puede deshacer.',
        },
        en: {
            confirmar: 'Confirm',
            cancelar: 'Cancel',
            eliminar: 'Delete',
            cerrar: 'Close',
            tituloConfirmacion: 'Confirm operation?',
            tituloEliminar: 'Delete record?',
            mensajeEliminar: 'This action cannot be undone.',
        },
    };

    const textos = traducciones[idioma];


    /*
    |--------------------------------------------------------------------------
    | MOSTRAR NOTIFICACIÓN TOAST
    |--------------------------------------------------------------------------
    */

    function mostrar(tipo, mensaje, opciones = {}) {

        if (!mensaje) {
            return Promise.resolve();
        }

        if (typeof Swal === 'undefined') {
            console.warn('SweetAlert2 no está disponible.', mensaje);
            return Promise.resolve();
        }

        if (!Object.prototype.hasOwnProperty.call(colores, tipo)) {
            tipo = 'info';
        }

        let duracion = configuracion.duracion;

        if (tipo === 'error') {
            duracion = configuracion.duracionError;
        }

        if (tipo === 'warning') {
            duracion = configuracion.duracionAdvertencia;
        }

        return Swal.fire({

            toast: true,

            position: configuracion.posicion,

            icon: tipo,

            iconColor: colores[tipo],

            titleText: String(mensaje),

            text: opciones.descripcion
                ? String(opciones.descripcion)
                : undefined,

            showConfirmButton: false,

            showCloseButton: true,

            closeButtonAriaLabel: textos.cerrar,

            timer: opciones.duracion ?? duracion,

            timerProgressBar: true,

            customClass: {
                popup: 'fc-toast-' + tipo,
            },

            didOpen: function (toast) {

                toast.addEventListener(
                    'mouseenter',
                    Swal.stopTimer
                );

                toast.addEventListener(
                    'mouseleave',
                    Swal.resumeTimer
                );

                toast.addEventListener(
                    'focusin',
                    Swal.stopTimer
                );

                toast.addEventListener(
                    'focusout',
                    Swal.resumeTimer
                );

            },

        });

    }


    /*
    |--------------------------------------------------------------------------
    | VENTANA DE CONFIRMACIÓN
    |--------------------------------------------------------------------------
    */

    async function confirmar(opciones = {}) {

        if (typeof Swal === 'undefined') {

            return window.confirm(
                opciones.mensaje
                || opciones.titulo
                || textos.tituloConfirmacion
            );

        }

        const resultado = await Swal.fire({

            titleText: opciones.titulo
                || textos.tituloConfirmacion,

            text: opciones.mensaje || '',

            icon: opciones.icono || 'question',

            showCancelButton: true,

            showConfirmButton: true,

            confirmButtonText: opciones.textoConfirmar
                || textos.confirmar,

            cancelButtonText: opciones.textoCancelar
                || textos.cancelar,

            reverseButtons: true,

            focusCancel: true,

            allowOutsideClick: false,

            customClass: {
                confirmButton: opciones.peligro
                    ? 'fc-confirm-danger'
                    : '',
            },

        });

        return resultado.isConfirmed;

    }


    /*
    |--------------------------------------------------------------------------
    | CONFIRMACIÓN DE ELIMINACIÓN
    |--------------------------------------------------------------------------
    */

    function confirmarEliminacion(opciones = {}) {

        return confirmar({

            titulo: opciones.titulo
                || textos.tituloEliminar,

            mensaje: opciones.mensaje
                || textos.mensajeEliminar,

            icono: 'warning',

            textoConfirmar: textos.eliminar,

            textoCancelar: textos.cancelar,

            peligro: true,

        });

    }


    /*
    |--------------------------------------------------------------------------
    | PROCESAR MENSAJES DE SESIÓN
    |--------------------------------------------------------------------------
    */

    async function procesarMensajes(mensajes = {}) {

        const tipos = [
            'success',
            'error',
            'warning',
            'info',
            'status',
        ];

        for (const tipo of tipos) {

            if (!mensajes[tipo]) {
                continue;
            }

            const tipoNotificacion = tipo === 'status'
                ? 'info'
                : tipo;

            await mostrar(
                tipoNotificacion,
                mensajes[tipo]
            );

        }

    }


    /*
    |--------------------------------------------------------------------------
    | INTERFAZ PÚBLICA
    |--------------------------------------------------------------------------
    */

    window.FCNotifications = {

        mostrar: mostrar,

        success: function (mensaje, opciones = {}) {
            return mostrar('success', mensaje, opciones);
        },

        error: function (mensaje, opciones = {}) {
            return mostrar('error', mensaje, opciones);
        },

        warning: function (mensaje, opciones = {}) {
            return mostrar('warning', mensaje, opciones);
        },

        info: function (mensaje, opciones = {}) {
            return mostrar('info', mensaje, opciones);
        },

        confirmar: confirmar,

        confirmarEliminacion: confirmarEliminacion,

        procesarMensajes: procesarMensajes,

    };

})();