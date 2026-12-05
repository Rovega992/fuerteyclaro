'use strict';

document.addEventListener('DOMContentLoaded', function () {

    inicializarVisibilidadPassword();

});


/*
|--------------------------------------------------------------------------
| Inicializar controles de visibilidad de contraseñas
|--------------------------------------------------------------------------
*/

function inicializarVisibilidadPassword() {

    /*
    |--------------------------------------------------------------------------
    | Contraseña principal
    |--------------------------------------------------------------------------
    */

    configurarVisibilidadPassword(
        'password',
        'togglePassword',
        'passwordEyeOpen',
        'passwordEyeClosed'
    );


    /*
    |--------------------------------------------------------------------------
    | Confirmación de contraseña
    |--------------------------------------------------------------------------
    */

    configurarVisibilidadPassword(
        'password_confirmation',
        'togglePasswordConfirmation',
        'passwordConfirmationEyeOpen',
        'passwordConfirmationEyeClosed'
    );

}


/*
|--------------------------------------------------------------------------
| Configurar visibilidad de un campo de contraseña
|--------------------------------------------------------------------------
*/

function configurarVisibilidadPassword(
    inputId,
    toggleId,
    eyeOpenId,
    eyeClosedId
) {

    const input = document.getElementById(inputId);

    const toggle = document.getElementById(toggleId);

    const eyeOpen = document.getElementById(eyeOpenId);

    const eyeClosed = document.getElementById(eyeClosedId);


    /*
    |--------------------------------------------------------------------------
    | Verificar que existan los elementos
    |--------------------------------------------------------------------------
    */

    if (!input || !toggle || !eyeOpen || !eyeClosed) {

        return;

    }


    /*
    |--------------------------------------------------------------------------
    | Obtener etiquetas traducidas
    |--------------------------------------------------------------------------
    */

    const showLabel = toggle.dataset.showLabel;

    const hideLabel = toggle.dataset.hideLabel;


    /*
    |--------------------------------------------------------------------------
    | Habilitar el botón
    |--------------------------------------------------------------------------
    */

    toggle.hidden = false;


    /*
    |--------------------------------------------------------------------------
    | Alternar visibilidad
    |--------------------------------------------------------------------------
    */

    toggle.addEventListener('click', function () {

        const mostrarPassword = input.type === 'password';


        /*
        |--------------------------------------------------------------------------
        | Cambiar tipo de campo
        |--------------------------------------------------------------------------
        */

        input.type = mostrarPassword
            ? 'text'
            : 'password';


        /*
        |--------------------------------------------------------------------------
        | Actualizar iconos
        |--------------------------------------------------------------------------
        */

        eyeOpen.classList.toggle(
            'd-none',
            mostrarPassword
        );

        eyeClosed.classList.toggle(
            'd-none',
            !mostrarPassword
        );


        /*
        |--------------------------------------------------------------------------
        | Actualizar atributos de accesibilidad
        |--------------------------------------------------------------------------
        */

        toggle.setAttribute(
            'aria-pressed',
            String(mostrarPassword)
        );


        const label = mostrarPassword
            ? hideLabel
            : showLabel;


        if (label) {

            toggle.setAttribute(
                'aria-label',
                label
            );

            toggle.setAttribute(
                'title',
                label
            );

        }

    });

}