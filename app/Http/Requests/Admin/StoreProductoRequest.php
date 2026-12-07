<?php

namespace App\Http\Requests\Admin;

use App\Models\Producto;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreProductoRequest extends FormRequest
{
    /*
    |--------------------------------------------------------------------------
    | AUTORIZACIÓN
    |--------------------------------------------------------------------------
    */

    public function authorize(): bool
    {
        return $this->user()
            && $this->user()->isActivo()
            && $this->user()->isAdmin();
    }

    /*
    |--------------------------------------------------------------------------
    | NORMALIZACIÓN DE DATOS
    |--------------------------------------------------------------------------
    */

    protected function prepareForValidation(): void
    {
        $this->merge([

            'codigo' => Str::lower(
                trim((string) $this->input('codigo'))
            ),

            'slug' => Str::slug(
                $this->input('slug')
                    ?: $this->input('nombre_es', '')
            ),

            'nombre_es' => Str::squish(
                (string) $this->input('nombre_es')
            ),

            'nombre_en' => Str::squish(
                (string) $this->input('nombre_en')
            ),

            'moneda' => Str::upper(
                trim((string) $this->input('moneda', 'USD'))
            ),

            'intervalo_facturacion' =>
                $this->input('tipo_pago') === Producto::PAGO_UNICO
                    ? null
                    : $this->input('intervalo_facturacion'),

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
            | IDENTIFICACIÓN
            |--------------------------------------------------------------------------
            */

            'codigo' => [
                'required',
                'string',
                'max:50',
                'regex:/^[a-z0-9_]+$/',
                Rule::unique('productos', 'codigo'),
            ],

            'slug' => [
                'required',
                'string',
                'max:100',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('productos', 'slug'),
            ],

            /*
            |--------------------------------------------------------------------------
            | INFORMACIÓN COMERCIAL
            |--------------------------------------------------------------------------
            */

            'nombre_es' => [
                'required',
                'string',
                'min:3',
                'max:150',
            ],

            'nombre_en' => [
                'required',
                'string',
                'min:3',
                'max:150',
            ],

            'descripcion_es' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'descripcion_en' => [
                'nullable',
                'string',
                'max:5000',
            ],

            /*
            |--------------------------------------------------------------------------
            | MODALIDAD Y TIPO DE PAGO
            |--------------------------------------------------------------------------
            */

            'modalidad' => [
                'required',
                Rule::in([
                    Producto::MODALIDAD_GRUPAL,
                    Producto::MODALIDAD_INDIVIDUAL,
                ]),
            ],

            'tipo_pago' => [
                'required',
                Rule::in([
                    Producto::PAGO_SUSCRIPCION,
                    Producto::PAGO_UNICO,
                ]),
            ],

            /*
            |--------------------------------------------------------------------------
            | PRECIO Y MONEDA
            |--------------------------------------------------------------------------
            */

            'precio' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:0.01',
                'max:99999999.99',
            ],

            'moneda' => [
                'required',
                'string',
                Rule::in(['USD']),
            ],

            /*
            |--------------------------------------------------------------------------
            | CONDICIONES DEL SERVICIO
            |--------------------------------------------------------------------------
            */

            'cantidad_encuentros' => [
                'required',
                'integer',
                'min:1',
                'max:365',
            ],

            'plazo_reserva_dias' => [
                'required',
                'integer',
                'min:1',
                'max:365',
            ],

            'intervalo_facturacion' => [
                'nullable',

                Rule::requiredIf(
                    $this->input('tipo_pago')
                        === Producto::PAGO_SUSCRIPCION
                ),

                Rule::in([
                    Producto::INTERVALO_MENSUAL,
                ]),
            ],

            /*
            |--------------------------------------------------------------------------
            | VISIBILIDAD Y ESTADO
            |--------------------------------------------------------------------------
            */

            'destacado' => [
                'required',
                'boolean',
            ],

            'visible_web' => [
                'required',
                'boolean',
            ],

            'activo' => [
                'required',
                'boolean',
            ],

            'orden' => [
                'required',
                'integer',
                'min:0',
                'max:65535',
            ],

            /*
            |--------------------------------------------------------------------------
            | CAMPOS RESERVADOS PARA LA INTEGRACIÓN
            |--------------------------------------------------------------------------
            */

            'paypal_product_id' => [
                'prohibited',
            ],

            'paypal_plan_id' => [
                'prohibited',
            ],

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDACIONES COMERCIALES ADICIONALES
    |--------------------------------------------------------------------------
    */

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {

            $modalidad = $this->input('modalidad');

            $tipoPago = $this->input('tipo_pago');

            /*
            |--------------------------------------------------------------------------
            | LOS PRODUCTOS GRUPALES SON SUSCRIPCIONES
            |--------------------------------------------------------------------------
            */

            if (
                $modalidad === Producto::MODALIDAD_GRUPAL
                && $tipoPago !== Producto::PAGO_SUSCRIPCION
            ) {
                $validator->errors()->add(
                    'tipo_pago',
                    'Los productos grupales deben contratarse mediante una suscripción.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | LAS CLASES INDIVIDUALES SON PAGOS ÚNICOS
            |--------------------------------------------------------------------------
            */

            if (
                $modalidad === Producto::MODALIDAD_INDIVIDUAL
                && $tipoPago !== Producto::PAGO_UNICO
            ) {
                $validator->errors()->add(
                    'tipo_pago',
                    'Las clases individuales deben contratarse mediante un pago único.'
                );
            }

        });
    }

    /*
    |--------------------------------------------------------------------------
    | MENSAJES PERSONALIZADOS
    |--------------------------------------------------------------------------
    */

    public function messages(): array
    {
        return [

            'codigo.required' =>
                'Debés ingresar un código para el producto.',

            'codigo.unique' =>
                'Ya existe un producto con ese código.',

            'codigo.regex' =>
                'El código solo puede contener letras minúsculas, números y guiones bajos.',

            'slug.required' =>
                'Debés ingresar un identificador para la URL.',

            'slug.unique' =>
                'Ya existe un producto con ese identificador de URL.',

            'slug.regex' =>
                'El identificador de URL no tiene un formato válido.',

            'nombre_es.required' =>
                'Debés ingresar el nombre del producto en español.',

            'nombre_en.required' =>
                'Debés ingresar el nombre del producto en inglés.',

            'modalidad.required' =>
                'Debés seleccionar una modalidad.',

            'modalidad.in' =>
                'La modalidad seleccionada no es válida.',

            'tipo_pago.required' =>
                'Debés seleccionar un tipo de pago.',

            'tipo_pago.in' =>
                'El tipo de pago seleccionado no es válido.',

            'precio.required' =>
                'Debés ingresar el precio del producto.',

            'precio.numeric' =>
                'El precio debe ser un valor numérico.',

            'precio.decimal' =>
                'El precio puede contener hasta dos decimales.',

            'precio.min' =>
                'El precio debe ser mayor que cero.',

            'precio.max' =>
                'El precio supera el importe máximo permitido.',

            'moneda.in' =>
                'Actualmente solo se admiten precios en dólares estadounidenses.',

            'cantidad_encuentros.required' =>
                'Debés indicar la cantidad de encuentros incluidos.',

            'cantidad_encuentros.min' =>
                'El producto debe incluir al menos un encuentro.',

            'plazo_reserva_dias.required' =>
                'Debés indicar el plazo disponible para realizar reservas.',

            'plazo_reserva_dias.min' =>
                'El plazo para reservar debe ser de al menos un día.',

            'intervalo_facturacion.required' =>
                'Debés indicar el intervalo de facturación de la suscripción.',

            'intervalo_facturacion.in' =>
                'Actualmente solo se admiten suscripciones mensuales.',

            'paypal_product_id.prohibited' =>
                'El identificador de PayPal no puede modificarse manualmente.',

            'paypal_plan_id.prohibited' =>
                'El plan de PayPal no puede modificarse manualmente.',

        ];
    }

    /*
    |--------------------------------------------------------------------------
    | NOMBRES DE LOS CAMPOS
    |--------------------------------------------------------------------------
    */

    public function attributes(): array
    {
        return [

            'codigo' => 'código',

            'slug' => 'identificador de URL',

            'nombre_es' => 'nombre en español',

            'nombre_en' => 'nombre en inglés',

            'descripcion_es' => 'descripción en español',

            'descripcion_en' => 'descripción en inglés',

            'modalidad' => 'modalidad',

            'tipo_pago' => 'tipo de pago',

            'precio' => 'precio',

            'moneda' => 'moneda',

            'cantidad_encuentros' => 'cantidad de encuentros',

            'plazo_reserva_dias' => 'plazo de reserva',

            'intervalo_facturacion' => 'intervalo de facturación',

            'destacado' => 'producto destacado',

            'visible_web' => 'visibilidad web',

            'activo' => 'estado del producto',

            'orden' => 'orden de visualización',

        ];
    }
}