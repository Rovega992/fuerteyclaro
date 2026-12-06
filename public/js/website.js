'use strict';

/* ==========================================================================
   FUERTE Y CLARO
   Interacciones del sitio público
   ========================================================================== */

document.addEventListener('DOMContentLoaded', function () {

    inicializarNavegacion();
    inicializarMenuMovil();
    inicializarCambioIdioma();
    inicializarEnlacesInternos();

});


/* ==========================================================================
   01. NAVEGACIÓN Y DESPLAZAMIENTO
   ========================================================================== */

function inicializarNavegacion() {

    const navbar = document.getElementById('websiteNavbar');

    const backToTop = document.getElementById('websiteBackToTop');

    const enlaces = Array.from(
        document.querySelectorAll('[data-website-section]')
    );

    const secciones = enlaces
        .map(function (enlace) {

            return document.getElementById(
                enlace.dataset.websiteSection
            );

        })
        .filter(Boolean);

    let actualizacionPendiente = false;

    let seccionActiva = null;


    /* ----------------------------------------------------------------------
       Actualizar sección activa
       ---------------------------------------------------------------------- */

    function activarSeccion(id) {

        if (seccionActiva === id) {
            return;
        }

        seccionActiva = id;

        enlaces.forEach(function (enlace) {

            const activo = enlace.dataset.websiteSection === id;

            enlace.classList.toggle('active', activo);

            if (activo) {

                enlace.setAttribute('aria-current', 'location');

            } else {

                enlace.removeAttribute('aria-current');

            }

        });

    }


    /* ----------------------------------------------------------------------
       Actualizar estado de la navegación
       ---------------------------------------------------------------------- */

    function actualizarNavegacion() {

        const posicionScroll = window.scrollY;

        const navbarHeight = navbar
            ? navbar.offsetHeight
            : 88;

        const posicionReferencia =
            navbarHeight + Math.min(window.innerHeight * 0.20, 150);


        // Sombra de la barra de navegación.

        if (navbar) {

            navbar.classList.toggle(
                'is-scrolled',
                posicionScroll > 20
            );

        }


        // Botón para volver al inicio.

        if (backToTop) {

            backToTop.hidden = posicionScroll < 500;

        }


        // Determinar la sección visible.

        let idActivo = secciones.length
            ? secciones[0].id
            : null;

        secciones.forEach(function (seccion) {

            const rect = seccion.getBoundingClientRect();

            if (rect.top <= posicionReferencia) {

                idActivo = seccion.id;

            }

        });


        // Detectar el final de la página.

        const alturaDocumento =
            document.documentElement.scrollHeight;

        const alFinal =
            posicionScroll + window.innerHeight >= alturaDocumento - 10;

        if (alFinal && secciones.length > 0) {

            idActivo = secciones[secciones.length - 1].id;

        }


        if (idActivo) {

            activarSeccion(idActivo);

        }

        actualizacionPendiente = false;

    }


    /* ----------------------------------------------------------------------
       Optimizar los eventos de desplazamiento
       ---------------------------------------------------------------------- */

    function solicitarActualizacion() {

        if (actualizacionPendiente) {
            return;
        }

        actualizacionPendiente = true;

        window.requestAnimationFrame(actualizarNavegacion);

    }


    window.addEventListener(
        'scroll',
        solicitarActualizacion,
        { passive: true }
    );

    window.addEventListener(
        'resize',
        solicitarActualizacion
    );

    window.addEventListener(
        'load',
        solicitarActualizacion
    );

    window.addEventListener(
        'hashchange',
        solicitarActualizacion
    );


    // Actualización inicial.

    actualizarNavegacion();

}


/* ==========================================================================
   02. MENÚ MÓVIL
   ========================================================================== */

function inicializarMenuMovil() {

    const menu = document.getElementById(
        'websiteNavbarCollapse'
    );

    const toggle = document.getElementById(
        'websiteNavbarToggle'
    );

    const icono = document.getElementById(
        'websiteNavbarToggleIcon'
    );

    if (!menu || !toggle || !window.bootstrap?.Collapse) {
        return;
    }


    const breakpointDesktop = window.matchMedia(
        '(min-width: 1200px)'
    );


    const collapse = bootstrap.Collapse.getOrCreateInstance(
        menu,
        {
            toggle: false
        }
    );


    /* ----------------------------------------------------------------------
       Actualizar icono y accesibilidad
       ---------------------------------------------------------------------- */

    function actualizarToggle(abierto) {

        toggle.setAttribute(
            'aria-expanded',
            abierto ? 'true' : 'false'
        );

        toggle.setAttribute(
            'aria-label',
            abierto
                ? toggle.dataset.closeLabel
                : toggle.dataset.openLabel
        );

        if (icono) {

            icono.classList.toggle('bi-list', !abierto);

            icono.classList.toggle('bi-x-lg', abierto);

        }

    }


    menu.addEventListener('show.bs.collapse', function () {

        actualizarToggle(true);

    });


    menu.addEventListener('hide.bs.collapse', function () {

        actualizarToggle(false);

    });


    /* ----------------------------------------------------------------------
       Cerrar menú mediante la tecla Escape
       ---------------------------------------------------------------------- */

    document.addEventListener('keydown', function (event) {

        if (event.key !== 'Escape') {
            return;
        }

        if (breakpointDesktop.matches) {
            return;
        }

        if (menu.classList.contains('show')) {

            collapse.hide();

            toggle.focus();

        }

    });


    /* ----------------------------------------------------------------------
       Restablecer menú al pasar a escritorio
       ---------------------------------------------------------------------- */

    breakpointDesktop.addEventListener('change', function (event) {

        if (event.matches) {

            if (menu.classList.contains('show')) {

                collapse.hide();

            }

            actualizarToggle(false);

        }

    });


    actualizarToggle(
        menu.classList.contains('show')
    );

}


/* ==========================================================================
   03. CAMBIO DE IDIOMA
   ========================================================================== */

function inicializarCambioIdioma() {

    const storageKey = 'fuerteyclaro.website.section';

    const enlacesIdioma = document.querySelectorAll(
        '.website-language-link'
    );

    const enlaceActivo = document.querySelector(
        '.website-language-link.active'
    );

    const seccionesPermitidas = [
        'inicio',
        'propuesta',
        'encuentros',
        'quien-soy',
        'membresia',
        'contacto'
    ];


    /* ----------------------------------------------------------------------
       Recuperar la sección anterior al cambio de idioma
       ---------------------------------------------------------------------- */

    try {

        const valorGuardado = sessionStorage.getItem(storageKey);

        if (valorGuardado) {

            sessionStorage.removeItem(storageKey);

            const datos = JSON.parse(valorGuardado);

            const idiomaActual = enlaceActivo
                ? (enlaceActivo.getAttribute('hreflang') || document.documentElement.lang)
                : null;

            const registroVigente =
                Date.now() - datos.fecha < 60000;

            if (
                registroVigente &&
                datos.idioma === idiomaActual &&
                seccionesPermitidas.includes(datos.seccion)
            ) {

                const destino = document.getElementById(
                    datos.seccion
                );

                if (destino) {

                    window.history.replaceState(
                        window.history.state,
                        '',
                        '#' + datos.seccion
                    );

                    window.requestAnimationFrame(function () {

                        desplazarASeccion(destino, false);

                    });

                }

            }

        }

    } catch (error) {

        // El sitio continúa funcionando si el navegador
        // no permite utilizar sessionStorage.

    }


    /* ----------------------------------------------------------------------
       Guardar la sección antes de cambiar el idioma
       ---------------------------------------------------------------------- */

    enlacesIdioma.forEach(function (enlace) {

        enlace.addEventListener('click', function (event) {

            if (enlace.classList.contains('active')) {

                event.preventDefault();

                return;

            }

            if (
                event.ctrlKey ||
                event.metaKey ||
                event.shiftKey ||
                event.altKey
            ) {
                return;
            }

            const enlaceSeccion = document.querySelector(
                '[data-website-section].active'
            );

            const seccion = enlaceSeccion
                ? enlaceSeccion.dataset.websiteSection
                : 'inicio';

            const idioma = enlace.getAttribute('hreflang') || enlace.textContent.trim().toLowerCase();

            try {

                sessionStorage.setItem(
                    storageKey,
                    JSON.stringify({
                        seccion: seccion,
                        idioma: idioma,
                        fecha: Date.now()
                    })
                );

            } catch (error) {

                // El cambio de idioma sigue funcionando
                // aunque no pueda conservarse la sección.

            }

        });

    });

}

/* ==========================================================================
   04. DESPLAZAMIENTO UNIFICADO
   ========================================================================== */

function desplazarASeccion(destino, animar = true) {
    const navbar = document.getElementById('websiteNavbar');
    const altura = navbar ? navbar.getBoundingClientRect().height : 0;
    const reducirMovimiento = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const posicion = destino.id === 'inicio'
        ? 0
        : Math.max(0, window.scrollY + destino.getBoundingClientRect().top - altura);

    // Una sola compensación, independiente de scroll-margin y scroll-padding.
    window.scrollTo({
        top: posicion,
        behavior: animar && !reducirMovimiento ? 'smooth' : 'instant'
    });
}

function inicializarEnlacesInternos() {
    const menu = document.getElementById('websiteNavbarCollapse');
    const desktop = window.matchMedia('(min-width: 1200px)');
    const permitidas = ['inicio', 'propuesta', 'encuentros', 'quien-soy', 'membresia', 'contacto'];

    function obtenerDestino(hash) {
        const id = hash.slice(1);
        return permitidas.includes(id) ? document.getElementById(id) : null;
    }

    document.addEventListener('click', function (event) {
        if (event.defaultPrevented || event.button !== 0 || event.ctrlKey ||
            event.metaKey || event.shiftKey || event.altKey) return;
        const enlace = event.target.closest('a[href]');
        if (!enlace || enlace.hasAttribute('download') ||
            (enlace.target && enlace.target !== '_self')) return;
        const url = new URL(enlace.href, window.location.href);
        if (url.origin !== location.origin || url.pathname !== location.pathname ||
            url.search !== location.search) return;
        const destino = obtenerDestino(url.hash);
        if (!destino) return;
        event.preventDefault();

        function navegar() {
            if (location.hash !== url.hash) {
                history.pushState(history.state, '', url.hash);
            }
            desplazarASeccion(destino);
        }

        if (menu && !desktop.matches && window.bootstrap?.Collapse &&
            (menu.classList.contains('show') || menu.classList.contains('collapsing'))) {
            const collapse = bootstrap.Collapse.getOrCreateInstance(menu, { toggle: false });
            menu.addEventListener('hidden.bs.collapse', navegar, { once: true });
            if (menu.classList.contains('collapsing')) {
                menu.addEventListener('shown.bs.collapse', () => collapse.hide(), { once: true });
            } else {
                collapse.hide();
            }
        } else {
            navegar();
        }
    });

    // Los enlaces directos y el historial mantienen la misma alineación.
    function alinearHash() {
        const destino = obtenerDestino(location.hash);
        if (destino) desplazarASeccion(destino, false);
    }
    window.addEventListener('hashchange', alinearHash);
    if (document.readyState === 'complete') alinearHash();
    else window.addEventListener('load', alinearHash, { once: true });
}
