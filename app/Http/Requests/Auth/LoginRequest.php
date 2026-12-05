<?php

namespace App\Http\Requests\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /*
    |--------------------------------------------------------------------------
    | Autorización
    |--------------------------------------------------------------------------
    */

    public function authorize(): bool
    {
        return true;
    }


    /*
    |--------------------------------------------------------------------------
    | Normalización de datos
    |--------------------------------------------------------------------------
    */

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {

            $this->merge([

                'email' => Str::lower(
                    trim($this->input('email'))
                ),

            ]);

        }
    }


    /*
    |--------------------------------------------------------------------------
    | Reglas de validación
    |--------------------------------------------------------------------------
    */

    public function rules(): array
    {
        return [

            'email' => [
                'required',
                'string',
                'email',
                'max:255',
            ],

            'password' => [
                'required',
                'string',
            ],

            'remember' => [
                'nullable',
                'boolean',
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

            'email.required' => __('auth.email_required'),

            'email.email' => __('auth.email_invalid'),

            'email.max' => __('auth.email_max'),

            'password.required' => __('auth.password_required'),

            'remember.boolean' => __('auth.remember_invalid'),

        ];
    }


    /*
    |--------------------------------------------------------------------------
    | Autenticación
    |--------------------------------------------------------------------------
    */

    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();


        /*
        |--------------------------------------------------------------------------
        | Credenciales y estado de la cuenta
        |--------------------------------------------------------------------------
        */

        $credenciales = [

            'email' => $this->input('email'),

            'password' => $this->input('password'),

            'activo' => true,

        ];


        /*
        |--------------------------------------------------------------------------
        | Intento de autenticación
        |--------------------------------------------------------------------------
        */

        if (!Auth::attempt(
            $credenciales,
            $this->boolean('remember')
        )) {

            RateLimiter::hit(
                $this->throttleKey(),
                60
            );

            throw ValidationException::withMessages([

                'email' => __('auth.failed'),

            ]);

        }


        /*
        |--------------------------------------------------------------------------
        | Limpiar intentos fallidos
        |--------------------------------------------------------------------------
        */

        RateLimiter::clear(
            $this->throttleKey()
        );
    }


    /*
    |--------------------------------------------------------------------------
    | Protección contra intentos reiterados
    |--------------------------------------------------------------------------
    */

    public function ensureIsNotRateLimited(): void
    {
        if (!RateLimiter::tooManyAttempts(
            $this->throttleKey(),
            5
        )) {

            return;

        }


        event(new Lockout($this));


        $segundos = RateLimiter::availableIn(
            $this->throttleKey()
        );


        throw ValidationException::withMessages([

            'email' => __('auth.throttle', [

                'seconds' => $segundos,

                'minutes' => ceil($segundos / 60),

            ]),

        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | Identificador de intentos de acceso
    |--------------------------------------------------------------------------
    */

    public function throttleKey(): string
    {
        return Str::transliterate(

            Str::lower(
                $this->string('email')->toString()
            )

            . '|'

            . $this->ip()

        );
    }
}