<?php

namespace App\Http\Requests\Public;

use App\Models\Producto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreContratacionRequest extends FormRequest
{
    /*
    |--------------------------------------------------------------------------
    | AUTORIZACIÓN
    |--------------------------------------------------------------------------
    |
    | Pueden contratar los visitantes y los estudiantes activos.
    | Los visitantes no necesitan una cuenta previamente.
    |
    */

    public function authorize(): bool
    {
        $usuario = $this->user();

        if (!$usuario) {

            return true;

        }

        return $usuario->isEstudianteActivo()
            && $usuario->hasVerifiedEmail();
    }

    /*
    |--------------------------------------------------------------------------
    | NORMALIZACIÓN DE LOS DATOS
    |--------------------------------------------------------------------------
    */

    protected function prepareForValidation(): void
    {
        $usuario = $this->user();

        $nombre = $usuario
            ? $usuario->name
            : $this->input('nombre_comprador');

        $email = $usuario
            ? $usuario->email
            : $this->input('email_comprador');

        $telefono = $this->input('telefono_comprador');

        $pais = $this->input('pais_comprador');

        $this->merge([

            'nombre_comprador' => is_string($nombre)
                ? Str::squish($nombre)
                : $nombre,

            'email_comprador' => is_string($email)
                ? Str::lower(trim($email))
                : $email,

            'telefono_comprador' => is_string($telefono)
                ? trim($telefono)
                : $telefono,

            'pais_comprador' => is_string($pais)
                ? Str::upper(trim($pais))
                : $pais,

            'idioma' => app()->getLocale(),

            'zona_horaria' => $this->input(
                'zona_horaria',
                $usuario?->zona_horaria ?? 'UTC'
            ),

        ]);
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
            | DATOS DEL COMPRADOR
            |--------------------------------------------------------------------------
            */

            'nombre_comprador' => [
                'required',
                'string',
                'min:2',
                'max:255',
            ],

            'email_comprador' => [
                'required',
                'string',
                'email',
                'max:255',
            ],

            'telefono_comprador' => [
                'nullable',
                'string',
                'max:30',
                'regex:/^[0-9+\s().-]+$/',
            ],

            'pais_comprador' => [
                'nullable',
                'string',
                'size:2',
                'regex:/^[A-Z]{2}$/',
            ],

            /*
            |--------------------------------------------------------------------------
            | PREFERENCIAS
            |--------------------------------------------------------------------------
            */

            'idioma' => [
                'required',
                Rule::in(['es', 'en']),
            ],

            'zona_horaria' => [
                'required',
                'string',
                'max:64',
                'timezone',
            ],

            /*
            |--------------------------------------------------------------------------
            | ACEPTACIÓN DE CONDICIONES
            |--------------------------------------------------------------------------
            */

            'terminos' => [
                'required',
                'accepted',
            ],

            'privacidad' => [
                'required',
                'accepted',
            ],

            /*
            |--------------------------------------------------------------------------
            | CAMPOS PROTEGIDOS
            |--------------------------------------------------------------------------
            |
            | Estos datos no pueden ser definidos por el comprador.
            | Se recuperarán o calcularán desde el servidor.
            |
            */

            'producto_id' => ['prohibited'],

            'producto_codigo' => ['prohibited'],

            'user_id' => ['prohibited'],

            'uuid' => ['prohibited'],

            'precio' => ['prohibited'],

            'precio_unitario' => ['prohibited'],

            'subtotal' => ['prohibited'],

            'descuento' => ['prohibited'],

            'total' => ['prohibited'],

            'moneda' => ['prohibited'],

            'cantidad' => ['prohibited'],

            'cantidad_encuentros' => ['prohibited'],

            'total_encuentros' => ['prohibited'],

            'plazo_reserva_dias' => ['prohibited'],

            'tipo_pago' => ['prohibited'],

            'modalidad' => ['prohibited'],

            'intervalo_facturacion' => ['prohibited'],

            'estado' => ['prohibited'],

            'origen' => ['prohibited'],

            'paypal_product_id' => ['prohibited'],

            'paypal_plan_id' => ['prohibited'],

            'pagada_at' => ['prohibited'],

            'procesada_at' => ['prohibited'],

            'vence_at' => ['prohibited'],

            'terminos_version' => ['prohibited'],

            'privacidad_version' => ['prohibited'],

            'terminos_aceptados_at' => ['prohibited'],

            'privacidad_aceptada_at' => ['prohibited'],

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDACIONES COMERCIALES ADICIONALES
    |--------------------------------------------------------------------------
    */

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {

            if ($validator->errors()->isNotEmpty()) {

                return;

            }

            $producto = $this->route('producto');

            if (!$producto instanceof Producto) {

                $validator->errors()->add(
                    'producto',
                    __('contratacion.validation.product_not_found')
                );

                return;
            }

            if (!$producto->puedeContratarse()) {

                $validator->errors()->add(
                    'producto',
                    __('contratacion.validation.product_unavailable')
                );

                return;
            }

            /*
            |--------------------------------------------------------------------------
            | VALIDAR MODALIDAD Y TIPO DE PAGO
            |--------------------------------------------------------------------------
            */

            if ($producto->isGrupal()
                && !$producto->isSuscripcion()) {

                $validator->errors()->add(
                    'producto',
                    __('contratacion.validation.invalid_product')
                );

            }

            if ($producto->isIndividual()
                && !$producto->isPagoUnico()) {

                $validator->errors()->add(
                    'producto',
                    __('contratacion.validation.invalid_product')
                );

            }

            /*
            |--------------------------------------------------------------------------
            | VALIDAR INTERVALO DE FACTURACIÓN
            |--------------------------------------------------------------------------
            */

            if ($producto->isSuscripcion()
                && $producto->intervalo_facturacion !==
                    Producto::INTERVALO_MENSUAL) {

                $validator->errors()->add(
                    'producto',
                    __('contratacion.validation.invalid_interval')
                );

            }

            /*
            |--------------------------------------------------------------------------
            | VALIDAR MONEDA
            |--------------------------------------------------------------------------
            */

            if ($producto->moneda !== 'USD') {

                $validator->errors()->add(
                    'producto',
                    __('contratacion.validation.invalid_currency')
                );

            }

        });
    }

    /*
    |--------------------------------------------------------------------------
    | MENSAJES DE VALIDACIÓN
    |--------------------------------------------------------------------------
    */

    public function messages(): array
    {
        return [

            'nombre_comprador.required' =>
                __('contratacion.validation.name_required'),

            'nombre_comprador.min' =>
                __('contratacion.validation.name_min'),

            'nombre_comprador.max' =>
                __('contratacion.validation.name_max'),

            'email_comprador.required' =>
                __('contratacion.validation.email_required'),

            'email_comprador.email' =>
                __('contratacion.validation.email_invalid'),

            'email_comprador.max' =>
                __('contratacion.validation.email_max'),

            'telefono_comprador.regex' =>
                __('contratacion.validation.phone_invalid'),

            'telefono_comprador.max' =>
                __('contratacion.validation.phone_max'),

            'pais_comprador.size' =>
                __('contratacion.validation.country_invalid'),

            'pais_comprador.regex' =>
                __('contratacion.validation.country_invalid'),

            'zona_horaria.timezone' =>
                __('contratacion.validation.timezone_invalid'),

            'terminos.required' =>
                __('contratacion.validation.terms_required'),

            'terminos.accepted' =>
                __('contratacion.validation.terms_required'),

            'privacidad.required' =>
                __('contratacion.validation.privacy_required'),

            'privacidad.accepted' =>
                __('contratacion.validation.privacy_required'),

            '*.prohibited' =>
                __('contratacion.validation.protected_field'),

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | NOMBRES DE LOS ATRIBUTOS
    |--------------------------------------------------------------------------
    */

    public function attributes(): array
    {
        return [

            'nombre_comprador' =>
                __('contratacion.fields.name'),

            'email_comprador' =>
                __('contratacion.fields.email'),

            'telefono_comprador' =>
                __('contratacion.fields.phone'),

            'pais_comprador' =>
                __('contratacion.fields.country'),

            'idioma' =>
                __('contratacion.fields.language'),

            'zona_horaria' =>
                __('contratacion.fields.timezone'),

            'terminos' =>
                __('contratacion.fields.terms'),

            'privacidad' =>
                __('contratacion.fields.privacy'),

        ];
    }
}