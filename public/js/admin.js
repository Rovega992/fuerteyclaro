'use strict';

/*
|--------------------------------------------------------------------------
| FUERTE Y CLARO
| Panel de administración
|--------------------------------------------------------------------------
*/

document.addEventListener('DOMContentLoaded', function () {
    inicializarMenuLateral();
});


/* =========================================================
   1. MENÚ LATERAL
   ========================================================= */

function inicializarMenuLateral() {

    const body = document.body;

    const sidebar = document.getElementById('adminSidebar');
    const toggle = document.getElementById('adminSidebarToggle');
    const close = document.getElementById('adminSidebarClose');
    const overlay = document.getElementById('adminSidebarOverlay');
    const main = document.getElementById('adminMain');

    const desktop = window.matchMedia('(min-width: 992px)');

    const storageKey = 'fuerteyclaro.admin.sidebar.collapsed';

    if (!sidebar || !toggle) {
        return;
    }


    /* =====================================================
       2. PREFERENCIAS DEL USUARIO
       ===================================================== */

    function obtenerPreferencia() {

        try {
            return localStorage.getItem(storageKey) === 'true';
        } catch (error) {
            return false;
        }

    }

    function guardarPreferencia(contraido) {

        try {
            localStorage.setItem(
                storageKey,
                String(contraido)
            );
        } catch (error) {
            // El menú seguirá funcionando aunque
            // el almacenamiento local no esté disponible.
        }

    }


    /* =====================================================
       3. ACCESIBILIDAD
       ===================================================== */

    function actualizarAccesibilidad() {

        const expandido = desktop.matches
            ? !body.classList.contains('sidebar-collapsed')
            : body.classList.contains('sidebar-open');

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

        const menuMovilAbierto =
            !desktop.matches &&
            body.classList.contains('sidebar-open');

        if (desktop.matches) {

            sidebar.removeAttribute('aria-hidden');
            sidebar.removeAttribute('aria-modal');
            sidebar.removeAttribute('role');

        } else {

            sidebar.setAttribute(
                'aria-hidden',
                String(!menuMovilAbierto)
            );

            if (menuMovilAbierto) {
                sidebar.setAttribute('role', 'dialog');
                sidebar.setAttribute('aria-modal', 'true');
            } else {
                sidebar.removeAttribute('role');
                sidebar.removeAttribute('aria-modal');
            }

        }

        sidebar.inert = !desktop.matches && !menuMovilAbierto;

        if (main) {
            main.inert = menuMovilAbierto;
        }

    }


    /* =====================================================
       4. MENÚ DE ESCRITORIO
       ===================================================== */

    function aplicarPreferencia() {

        const contraido = obtenerPreferencia();

        body.classList.toggle(
            'sidebar-collapsed',
            contraido
        );

    }

    function alternarMenuEscritorio() {

        const contraido = body.classList.toggle(
            'sidebar-collapsed'
        );

        guardarPreferencia(contraido);

        actualizarAccesibilidad();

    }


    /* =====================================================
       5. MENÚ DE DISPOSITIVOS MÓVILES
       ===================================================== */

    function abrirMenuMovil() {

        if (desktop.matches) {
            return;
        }

        body.classList.add('sidebar-open');

        actualizarAccesibilidad();

        if (close) {
            close.focus();
        } else {
            const primerElemento = sidebar.querySelector(
                'a[href], button:not([disabled])'
            );

            primerElemento?.focus();
        }

    }

    function cerrarMenuMovil(devolverFoco = true) {

        const estabaAbierto =
            body.classList.contains('sidebar-open');

        body.classList.remove('sidebar-open');

        if (estabaAbierto && devolverFoco) {

            if (main) {
                main.inert = false;
            }

            toggle.focus();

        }

        actualizarAccesibilidad();

    }

    function alternarMenuMovil() {

        if (body.classList.contains('sidebar-open')) {
            cerrarMenuMovil();
        } else {
            abrirMenuMovil();
        }

    }


    /* =====================================================
       6. BOTONES Y EVENTOS
       ===================================================== */

    toggle.addEventListener('click', function () {

        if (desktop.matches) {
            alternarMenuEscritorio();
        } else {
            alternarMenuMovil();
        }

    });

    if (close) {

        close.addEventListener('click', function () {
            cerrarMenuMovil();
        });

    }

    if (overlay) {

        overlay.addEventListener('click', function () {
            cerrarMenuMovil();
        });

    }


    /* =====================================================
       7. NAVEGACIÓN MEDIANTE TECLADO
       ===================================================== */

    document.addEventListener('keydown', function (event) {

        const menuMovilAbierto =
            !desktop.matches &&
            body.classList.contains('sidebar-open');

        if (!menuMovilAbierto) {
            return;
        }

        if (event.key === 'Escape') {

            event.preventDefault();

            cerrarMenuMovil();

            return;

        }

        if (event.key !== 'Tab') {
            return;
        }

        const elementos = Array.from(
            sidebar.querySelectorAll(
                'a[href], button:not([disabled]), ' +
                'input:not([disabled]), select:not([disabled]), ' +
                'textarea:not([disabled]), [tabindex="0"]'
            )
        ).filter(function (elemento) {

            return elemento.getClientRects().length > 0 &&
                elemento.tabIndex >= 0 &&
                elemento.getAttribute('aria-disabled') !== 'true';

        });

        if (!elementos.length) {

            event.preventDefault();

            return;

        }

        const primero = elementos[0];
        const ultimo = elementos[elementos.length - 1];

        if (!sidebar.contains(document.activeElement)) {

            event.preventDefault();

            primero.focus();

        } else if (
            event.shiftKey &&
            document.activeElement === primero
        ) {

            event.preventDefault();

            ultimo.focus();

        } else if (
            !event.shiftKey &&
            document.activeElement === ultimo
        ) {

            event.preventDefault();

            primero.focus();

        }

    });


    /* =====================================================
       8. CAMBIOS DE TAMAÑO DE PANTALLA
       ===================================================== */

    desktop.addEventListener('change', function (event) {

        const focoEnSidebar =
            sidebar.contains(document.activeElement);

        body.classList.remove('sidebar-open');

        if (event.matches) {

            aplicarPreferencia();

        } else {

            body.classList.remove('sidebar-collapsed');

        }

        actualizarAccesibilidad();

        if (!event.matches && focoEnSidebar) {
            toggle.focus();
        }

    });


    /* =====================================================
       9. ESTADO INICIAL
       ===================================================== */

    body.classList.remove('sidebar-open');

    if (desktop.matches) {
        aplicarPreferencia();
    } else {
        body.classList.remove('sidebar-collapsed');
    }

    actualizarAccesibilidad();

}