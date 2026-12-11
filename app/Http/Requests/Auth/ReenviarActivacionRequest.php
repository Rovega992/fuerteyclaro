<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class ReenviarActivacionRequest extends FormRequest
{
    /*
    |--------------------------------------------------------------------------
    | AUTORIZACIÓN
    |--------------------------------------------------------------------------
    |
    | El formulario está destinado a estudiantes que
    | todavía no han activado su cuenta.
    |
    */

    public function authorize(): bool
    {
        return !$this->user();
    }


    /*
    |--------------------------------------------------------------------------
    | NORMALIZACIÓN DE LOS DATOS
    |--------------------------------------------------------------------------
    */

    protected function prepareForValidation(): void
    {
        $email = $this->input('email');

        if (is_string($email)) {

            $this->merge([

                'email' => Str::lower(trim($email)),

            ]);

        }
    }


    /*
    |--------------------------------------------------------------------------
    | REGLAS DE VALIDACIÓN
    |--------------------------------------------------------------------------
    */

    public function rules(): array
    {
        return [

            /*
            |--------------------------------------------------------------------------
            | CORREO ELECTRÓNICO
            |--------------------------------------------------------------------------
            |
            | No utilizamos la regla exists:users,email.
            |
            | La existencia de una cuenta no debe revelarse
            | mediante los mensajes de validación.
            |
            */

            'email' => [

                'bail',

                'required',

                'string',

                'email:rfc',

                'max:255',

            ],

            /*
            |--------------------------------------------------------------------------
            | CAMPOS NO PERMITIDOS
            |--------------------------------------------------------------------------
            */

            'id' => ['prohibited'],

            'uuid' => ['prohibited'],

            'user_id' => ['prohibited'],

            'orden_id' => ['prohibited'],

            'activacion_id' => ['prohibited'],

            'activacion_uuid' => ['prohibited'],

            'token' => ['prohibited'],

            'token_hash' => ['prohibited'],

            'password' => ['prohibited'],

            'password_confirmation' => ['prohibited'],

            'name' => ['prohibited'],

            'role' => ['prohibited'],

            'roles' => ['prohibited'],

            'role_id' => ['prohibited'],

            'activo' => ['prohibited'],

            'estado' => ['prohibited'],

            'email_verified_at' => ['prohibited'],

            'vence_at' => ['prohibited'],

            'activado_at' => ['prohibited'],

            'revocado_at' => ['prohibited'],

            'enviado_at' => ['prohibited'],

            'intentos_envio' => ['prohibited'],

            'ultimo_intento_envio_at' => ['prohibited'],

            'ultimo_error_envio' => ['prohibited'],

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

                'email.required' =>
                    'Please enter your email address.',

                'email.string' =>
                    'The email address is invalid.',

                'email.email' =>
                    'Please enter a valid email address.',

                'email.max' =>
                    'The email address is too long.',

                'prohibited' =>
                    'This request contains unauthorized fields.',

            ];

        }

        return [

            'email.required' =>
                'Debes ingresar tu correo electrónico.',

            'email.string' =>
                'El correo electrónico no es válido.',

            'email.email' =>
                'Debes ingresar una dirección de correo electrónico válida.',

            'email.max' =>
                'La dirección de correo electrónico es demasiado extensa.',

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
        return [

            'email' => app()->getLocale() === 'en'
                ? 'email address'
                : 'correo electrónico',

        ];
    }


    /*
    |--------------------------------------------------------------------------
    | OBTENER CORREO VALIDADO
    |--------------------------------------------------------------------------
    */

    public function getEmail(): string
    {
        return $this->validated('email');
    }
}