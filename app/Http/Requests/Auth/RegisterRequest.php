<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    /*
    |--------------------------------------------------------------------------
    | Autorización
    |--------------------------------------------------------------------------
    */

    public function authorize(): bool
    {
        return $this->user() === null;
    }


    /*
    |--------------------------------------------------------------------------
    | Normalización de datos
    |--------------------------------------------------------------------------
    */

    protected function prepareForValidation(): void
    {
        $datos = [];


        if (is_string($this->input('name'))) {

            $datos['name'] = Str::squish(
                $this->input('name')
            );

        }


        if (is_string($this->input('email'))) {

            $datos['email'] = Str::lower(
                trim($this->input('email'))
            );

        }


        $this->merge($datos);
    }


    /*
    |--------------------------------------------------------------------------
    | Reglas de validación
    |--------------------------------------------------------------------------
    */

    public function rules(): array
    {
        return [

            'name' => [

                'required',
                'string',
                'min:2',
                'max:255',

            ],

            'email' => [

                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email'),

            ],

            'password' => [

                'required',
                'string',
                'confirmed',
                Password::min(12),
                'max:72',

                function ($attribute, $value, $fail) {

                    if (
                        is_string($value)
                        && strlen($value) > 72
                    ) {

                        $fail(
                            __('auth.password_max_bytes')
                        );

                    }

                },

            ],

            'terms' => [

                'required',
                'accepted',

            ],

        ];
    }


    /*
    |--------------------------------------------------------------------------
    | Mensajes de validación
    |--------------------------------------------------------------------------
    */

    public function messages(): array
    {
        return [

            'name.required' => __('auth.name_required'),

            'name.min' => __('auth.name_min'),

            'name.max' => __('auth.name_max'),

            'email.required' => __('auth.email_required'),

            'email.email' => __('auth.email_invalid'),

            'email.max' => __('auth.email_max'),

            'email.unique' => __('auth.email_unique'),

            'password.required' => __('auth.password_required'),

            'password.min' => __('auth.password_min'),

            'password.max' => __('auth.password_max'),

            'password.confirmed' => __('auth.password_confirmed'),

            'terms.required' => __('auth.terms_required'),

            'terms.accepted' => __('auth.terms_required'),

        ];
    }


    /*
    |--------------------------------------------------------------------------
    | Nombres de los campos
    |--------------------------------------------------------------------------
    */

    public function attributes(): array
    {
        return [

            'name' => __('auth.name'),

            'email' => __('auth.email'),

            'password' => __('auth.password_label'),

            'password_confirmation' => __('auth.password_confirmation'),

            'terms' => __('auth.terms'),

        ];
    }
}