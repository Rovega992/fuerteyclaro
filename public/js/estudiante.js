
/* ==========================================================
   FUERTE Y CLARO
   Panel del estudiante
   ========================================================== */

'use strict';

document.addEventListener('DOMContentLoaded', function () {

    inicializarSidebar();

});


/* ==========================================================
   01. NAVEGACIÓN LATERAL
   ========================================================== */

function inicializarSidebar() {

    const body = document.body;

    const sidebar = document.getElementById('estudianteSidebar');
    const toggle = document.getElementById('estudianteSidebarToggle');
    const close = document.getElementById('estudianteSidebarClose');
    const overlay = document.getElementById('estudianteSidebarOverlay');
    const main = document.getElementById('estudianteMain');

    if (!sidebar || !toggle || !main) {
        return;
    }

    const STORAGE_KEY = 'fuerteyclaro.estudiante.sidebar.collapsed';

    const desktopMedia = window.matchMedia('(min-width: 992px)');

    let elementoEnfocadoAnteriormente = null;


    /* ======================================================
       02. PREFERENCIAS DE NAVEGACIÓN
       ====================================================== */

    function obtenerPreferencia() {

        try {

            return localStorage.getItem(STORAGE_KEY) === 'true';

        } catch (error) {

            return false;

        }

    }


    function guardarPreferencia(colapsado) {

        try {

            localStorage.setItem(
                STORAGE_KEY,
                String(colapsado)
            );

        } catch (error) {

            // El panel continúa funcionando aunque el navegador
            // no permita utilizar localStorage.

        }

    }


    /* ======================================================
       03. ACCESIBILIDAD
       ====================================================== */

    function actualizarBoton(expandido) {

        toggle.setAttribute(
            'aria-expanded',
            String(expandido)
        );

        const etiqueta = expandido
            ? toggle.dataset.closeLabel
            : toggle.dataset.openLabel;

        if (etiqueta) {

            toggle.setAttribute('aria-label', etiqueta);
            toggle.setAttribute('title', etiqueta);

        }

    }


    function obtenerElementosEnfocables() {

        const selector = [
            'a[href]',
            'button:not([disabled])',
            'input:not([disabled])',
            'select:not([disabled])',
            'textarea:not([disabled])',
            '[tabindex]:not([tabindex="-1"])'
        ].join(',');

        return Array.from(
            sidebar.querySelectorAll(selector)
        ).filter(function (elemento) {

            return elemento.getClientRects().length > 0
                && elemento.getAttribute('aria-disabled') !== 'true';

        });

    }


    /* ======================================================
       04. SIDEBAR EN ESCRITORIO
       ====================================================== */

    function establecerSidebarEscritorio(
        colapsado,
        persistir = true
    ) {

        body.classList.remove('sidebar-open');

        body.classList.toggle(
            'sidebar-collapsed',
            colapsado
        );

        sidebar.removeAttribute('aria-hidden');
        sidebar.removeAttribute('aria-modal');
        sidebar.removeAttribute('role');
        sidebar.removeAttribute('inert');

        main.removeAttribute('inert');

        if (overlay) {

            overlay.hidden = true;

        }

        actualizarBoton(!colapsado);

        if (persistir) {

            guardarPreferencia(colapsado);

        }

    }


    function alternarSidebarEscritorio() {

        const colapsado = body.classList.contains(
            'sidebar-collapsed'
        );

        establecerSidebarEscritorio(!colapsado);

    }


    /* ======================================================
       05. ABRIR SIDEBAR EN DISPOSITIVOS MÓVILES
       ====================================================== */

    function abrirSidebarMovil() {

        if (desktopMedia.matches) {
            return;
        }

        if (body.classList.contains('sidebar-open')) {
            return;
        }

        elementoEnfocadoAnteriormente = document.activeElement;

        body.classList.remove('sidebar-collapsed');
        body.classList.add('sidebar-open');

        sidebar.removeAttribute('aria-hidden');
        sidebar.removeAttribute('inert');

        sidebar.setAttribute('role', 'dialog');
        sidebar.setAttribute('aria-modal', 'true');

        if (overlay) {

            overlay.hidden = false;

        }

        actualizarBoton(true);

        if (close) {

            close.focus();

        } else {

            const elementos = obtenerElementosEnfocables();

            if (elementos.length > 0) {

                elementos[0].focus();

            } else {

                sidebar.setAttribute('tabindex', '-1');
                sidebar.focus();

            }

        }

        main.setAttribute('inert', '');

    }


    /* ======================================================
       06. CERRAR SIDEBAR EN DISPOSITIVOS MÓVILES
       ====================================================== */

    function cerrarSidebarMovil(restaurarFoco = true) {

        const estabaAbierto = body.classList.contains(
            'sidebar-open'
        );

        body.classList.remove('sidebar-open');
        body.classList.remove('sidebar-collapsed');

        main.removeAttribute('inert');

        sidebar.removeAttribute('aria-modal');
        sidebar.removeAttribute('role');

        actualizarBoton(false);

        if (restaurarFoco && estabaAbierto) {

            if (
                elementoEnfocadoAnteriormente instanceof HTMLElement
                && elementoEnfocadoAnteriormente.isConnected
                && !sidebar.contains(elementoEnfocadoAnteriormente)
            ) {

                elementoEnfocadoAnteriormente.focus();

            } else {

                toggle.focus();

            }

        } else if (sidebar.contains(document.activeElement)) {

            toggle.focus();

        }

        sidebar.setAttribute('aria-hidden', 'true');
        sidebar.setAttribute('inert', '');

        if (overlay) {

            overlay.hidden = true;

        }

        elementoEnfocadoAnteriormente = null;

    }


    function alternarSidebarMovil() {

        if (body.classList.contains('sidebar-open')) {

            cerrarSidebarMovil();

        } else {

            abrirSidebarMovil();

        }

    }


    /* ======================================================
       07. BOTÓN PRINCIPAL
       ====================================================== */

    toggle.addEventListener('click', function () {

        if (desktopMedia.matches) {

            alternarSidebarEscritorio();

        } else {

            alternarSidebarMovil();

        }

    });


    /* ======================================================
       08. BOTÓN DE CIERRE
       ====================================================== */

    if (close) {

        close.addEventListener('click', function () {

            if (!desktopMedia.matches) {

                cerrarSidebarMovil();

            }

        });

    }


    /* ======================================================
       09. CIERRE MEDIANTE OVERLAY
       ====================================================== */

    if (overlay) {

        overlay.addEventListener('click', function () {

            if (!desktopMedia.matches) {

                cerrarSidebarMovil();

            }

        });

    }


    /* ======================================================
       10. NAVEGACIÓN EN DISPOSITIVOS MÓVILES
       ====================================================== */

    sidebar.addEventListener('click', function (event) {

        if (desktopMedia.matches) {
            return;
        }

        if (!(event.target instanceof Element)) {
            return;
        }

        const enlace = event.target.closest('a[href]');

        if (!enlace) {
            return;
        }

        if (
            enlace.classList.contains('disabled')
            || enlace.getAttribute('aria-disabled') === 'true'
        ) {

            event.preventDefault();
            return;

        }

        cerrarSidebarMovil(false);

    });


    /* ======================================================
       11. NAVEGACIÓN MEDIANTE TECLADO
       ====================================================== */

    document.addEventListener('keydown', function (event) {

        if (desktopMedia.matches) {
            return;
        }

        if (!body.classList.contains('sidebar-open')) {
            return;
        }


        // Cerrar el menú mediante Escape.

        if (event.key === 'Escape') {

            event.preventDefault();

            cerrarSidebarMovil();

            return;

        }


        // Mantener el foco dentro del menú lateral.

        if (event.key !== 'Tab') {
            return;
        }

        const elementos = obtenerElementosEnfocables();

        if (elementos.length === 0) {

            event.preventDefault();
            sidebar.focus();

            return;

        }

        const primero = elementos[0];
        const ultimo = elementos[elementos.length - 1];

        const activo = document.activeElement;

        if (!sidebar.contains(activo)) {

            event.preventDefault();

            if (event.shiftKey) {

                ultimo.focus();

            } else {

                primero.focus();

            }

            return;

        }

        if (event.shiftKey && activo === primero) {

            event.preventDefault();
            ultimo.focus();

        } else if (!event.shiftKey && activo === ultimo) {

            event.preventDefault();
            primero.focus();

        }

    });


    /* ======================================================
       12. ADAPTACIÓN AL TAMAÑO DE PANTALLA
       ====================================================== */

    function sincronizarVista() {

        if (desktopMedia.matches) {

            establecerSidebarEscritorio(
                obtenerPreferencia(),
                false
            );

            elementoEnfocadoAnteriormente = null;

            if (close && document.activeElement === close) {

                toggle.focus();

            }

        } else {

            cerrarSidebarMovil(false);

        }

    }


    if (typeof desktopMedia.addEventListener === 'function') {

        desktopMedia.addEventListener(
            'change',
            sincronizarVista
        );

    } else {

        desktopMedia.addListener(sincronizarVista);

    }


    /* ======================================================
       13. ESTADO INICIAL
       ====================================================== */

    sincronizarVista();

}
