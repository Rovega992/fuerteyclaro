
/* ==========================================================================
   FUERTE Y CLARO
   Funcionalidades de autenticación
   Archivo: auth.js
   ========================================================================== */

'use strict';

document.addEventListener('DOMContentLoaded', function () {

    inicializarVisibilidadPassword();

});


/* ==========================================================================
   1. MOSTRAR Y OCULTAR CONTRASEÑA
   ========================================================================== */

function inicializarVisibilidadPassword() {

    const password = document.getElementById('password');
    const toggle = document.getElementById('togglePassword');
    const eyeOpen = document.getElementById('passwordEyeOpen');
    const eyeClosed = document.getElementById('passwordEyeClosed');

    // Verificar que existan los elementos necesarios.

    if (!password || !toggle || !eyeOpen || !eyeClosed) {
        return;
    }

    // Obtener las traducciones definidas en el Blade.

    const showLabel = toggle.dataset.showLabel;
    const hideLabel = toggle.dataset.hideLabel;

    // Mostrar el botón cuando JavaScript esté disponible.

    toggle.hidden = false;

    // Alternar la visibilidad de la contraseña.

    toggle.addEventListener('click', function () {

        const mostrar = password.type === 'password';

        password.type = mostrar ? 'text' : 'password';

        // Actualizar los iconos.

        eyeOpen.classList.toggle('d-none', mostrar);
        eyeClosed.classList.toggle('d-none', !mostrar);

        // Actualizar los atributos de accesibilidad.

        toggle.setAttribute('aria-pressed', String(mostrar));

        const label = mostrar ? hideLabel : showLabel;

        toggle.setAttribute('aria-label', label);
        toggle.setAttribute('title', label);

    });

}
