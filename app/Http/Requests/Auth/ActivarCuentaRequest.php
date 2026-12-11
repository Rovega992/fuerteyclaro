<?php

namespace App\Http\Requests\Auth;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ActivarCuentaRequest extends FormRequest
{
    /*
    |--------------------------------------------------------------------------
    | AUTORIZACIÓN
    |--------------------------------------------------------------------------
    |
    | La activación no requiere una sesión iniciada.
    | La identidad se comprobará mediante el token
    | y el servicio de activación de cuentas.
    |
    */

    public function authorize(): bool
    {
        return !$this->user();
    }


    /*
    |--------------------------------------------------------------------------
    | REGLAS DE VALIDACIÓN
    |--------------------------------------------------------------------------
    */

    public function rules(): array
    {
        $minimo = (int) config(
            'contratacion.activacion.password.longitud_minima',
            12
        );

        $maximo = (int) config(
            'contratacion.activacion.password.longitud_maxima',
            72
        );

        if (
            $minimo < 12
            || $maximo > 72
            || $maximo < $minimo
        ) {

            throw new \RuntimeException(
                'La configuración de contraseñas no es válida.'
            );

        }

        return [

            /*
            |--------------------------------------------------------------------------
            | TOKEN DE ACTIVACIÓN
            |--------------------------------------------------------------------------
            */

            'token' => [

                'bail',

                'required',

                'string',

                'size:64',

                'regex:/\A[a-f0-9]{64}\z/',

            ],

            /*
            |--------------------------------------------------------------------------
            | CONTRASEÑA
            |--------------------------------------------------------------------------
            */

            'password' => [

                'bail',

                'required',

                'string',

                'confirmed',

                Password::min($minimo),

                'max:' . $maximo,

                function (
                    string $attribute,
                    mixed $value,
                    Closure $fail
                ) use ($maximo): void {

                    if (!is_string($value)) {

                        return;

                    }

                    if (strlen($value) > $maximo) {

                        $fail(
                            app()->getLocale() === 'en'
                                ? 'The password must not exceed '
                                    . $maximo . ' bytes.'
                                : 'La contraseña no debe superar '
                                    . $maximo . ' bytes.'
                        );

                    }

                    if (str_contains($value, "\0")) {

                        $fail(
                            app()->getLocale() === 'en'
                                ? 'The password contains invalid characters.'
                                : 'La contraseña contiene caracteres no válidos.'
                        );

                    }

                },

            ],

            'password_confirmation' => [

                'required',

                'string',

                'max:' . $maximo,

            ],

            /*
            |--------------------------------------------------------------------------
            | CAMPOS NO PERMITIDOS
            |--------------------------------------------------------------------------
            |
            | La activación no permite modificar datos
            | personales, permisos ni registros comerciales.
            |
            */

            'id' => ['prohibited'],

            'uuid' => ['prohibited'],

            'user_id' => ['prohibited'],

            'orden_id' => ['prohibited'],

            'activacion_id' => ['prohibited'],

            'email' => ['prohibited'],

            'name' => ['prohibited'],

            'role' => ['prohibited'],

            'roles' => ['prohibited'],

            'role_id' => ['prohibited'],

            'activo' => ['prohibited'],

            'estado' => ['prohibited'],

            'email_verified_at' => ['prohibited'],

            'remember_token' => ['prohibited'],

            'token_hash' => ['prohibited'],

            'vence_at' => ['prohibited'],

            'activado_at' => ['prohibited'],

        ];
    }


    /*
    |--------------------------------------------------------------------------
    | MENSAJES DE VALIDACIÓN
    |--------------------------------------------------------------------------
    */

    public function messages(): array
    {
        if (app()->getLocale() === 'en') {

            return [

                'token.required' =>
                    'The activation link is invalid.',

                'token.string' =>
                    'The activation link is invalid.',

                'token.size' =>
                    'The activation link is invalid.',

                'token.regex' =>
                    'The activation link is invalid.',

                'password.required' =>
                    'Please enter your password.',

                'password.string' =>
                    'The password is invalid.',

                'password.confirmed' =>
                    'The passwords do not match.',

                'password.min' =>
                    'The password must contain at least :min characters.',

                'password.max' =>
                    'The password must not exceed :max characters.',

                'password_confirmation.required' =>
                    'Please confirm your password.',

                'password_confirmation.string' =>
                    'The password confirmation is invalid.',

                'password_confirmation.max' =>
                    'The password confirmation is too long.',

                'prohibited' =>
                    'This request contains unauthorized fields.',

            ];

        }

        return [

            'token.required' =>
                'El enlace de activación no es válido.',

            'token.string' =>
                'El enlace de activación no es válido.',

            'token.size' =>
                'El enlace de activación no es válido.',

            'token.regex' =>
                'El enlace de activación no es válido.',

            'password.required' =>
                'Debes ingresar una contraseña.',

            'password.string' =>
                'La contraseña no es válida.',

            'password.confirmed' =>
                'Las contraseñas no coinciden.',

            'password.min' =>
                'La contraseña debe contener al menos :min caracteres.',

            'password.max' =>
                'La contraseña no debe superar los :max caracteres.',

            'password_confirmation.required' =>
                'Debes confirmar tu contraseña.',

            'password_confirmation.string' =>
                'La confirmación de la contraseña no es válida.',

            'password_confirmation.max' =>
                'La confirmación de la contraseña es demasiado extensa.',

            'prohibited' =>
                'La solicitud contiene campos no autorizados.',

        ];
    }


    /*
    |--------------------------------------------------------------------------
    | NOMBRES DE ATRIBUTOS
    |--------------------------------------------------------------------------
    */

    public function attributes(): array
    {
        if (app()->getLocale() === 'en') {

            return [

                'token' => 'activation link',

                'password' => 'password',

                'password_confirmation' =>
                    'password confirmation',

            ];

        }

        return [

            'token' => 'enlace de activación',

            'password' => 'contraseña',

            'password_confirmation' =>
                'confirmación de contraseña',

        ];
    }


    /*
    |--------------------------------------------------------------------------
    | DATOS VALIDADOS PARA LA ACTIVACIÓN
    |--------------------------------------------------------------------------
    */

    public function datosActivacion(): array
    {
        return $this->safe()->only([

            'token',

            'password',

        ]);
    }
}