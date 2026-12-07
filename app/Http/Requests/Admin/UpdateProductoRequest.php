<?php

namespace App\Http\Requests\Admin;

use App\Models\Producto;
use Illuminate\Validation\Rule;

class UpdateProductoRequest extends StoreProductoRequest
{
    /*
    |--------------------------------------------------------------------------
    | REGLAS DE VALIDACIÓN
    |--------------------------------------------------------------------------
    */

    public function rules(): array
    {
        /*
        |--------------------------------------------------------------------------
        | RECUPERAR PRODUCTO
        |--------------------------------------------------------------------------
        */

        $producto = $this->route('producto');

        abort_unless(
            $producto instanceof Producto,
            404
        );

        /*
        |--------------------------------------------------------------------------
        | REUTILIZAR VALIDACIONES DE CREACIÓN
        |--------------------------------------------------------------------------
        */

        $rules = parent::rules();

        /*
        |--------------------------------------------------------------------------
        | CÓDIGO ÚNICO
        |--------------------------------------------------------------------------
        |
        | Se excluye el producto que estamos modificando de la
        | validación de unicidad.
        |
        */

        $rules['codigo'] = [
            'required',
            'string',
            'max:50',
            'regex:/^[a-z0-9_]+$/',

            Rule::unique('productos', 'codigo')
                ->ignore($producto->id),
        ];

        /*
        |--------------------------------------------------------------------------
        | SLUG ÚNICO
        |--------------------------------------------------------------------------
        */

        $rules['slug'] = [
            'required',
            'string',
            'max:100',
            'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',

            Rule::unique('productos', 'slug')
                ->ignore($producto->id),
        ];

        return $rules;
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDACIONES ADICIONALES PARA EDICIÓN
    |--------------------------------------------------------------------------
    */

    public function withValidator($validator): void
    {
        /*
        |--------------------------------------------------------------------------
        | VALIDACIONES COMERCIALES GENERALES
        |--------------------------------------------------------------------------
        */

        parent::withValidator($validator);

        $validator->after(function ($validator) {

            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $producto = $this->route('producto');

            /*
            |--------------------------------------------------------------------------
            | PROTEGER IDENTIFICADORES DEL PRODUCTO
            |--------------------------------------------------------------------------
            */

            if (
                $this->input('codigo')
                    !== $producto->codigo
            ) {
                $validator->errors()->add(
                    'codigo',
                    'No se puede modificar el código interno de un producto existente.'
                );
            }

            if (
                $this->input('slug')
                    !== $producto->slug
            ) {
                $validator->errors()->add(
                    'slug',
                    'No se puede modificar el identificador de URL de un producto existente.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | PROTEGER MODALIDAD
            |--------------------------------------------------------------------------
            */

            if (
                $this->input('modalidad')
                    !== $producto->modalidad
            ) {
                $validator->errors()->add(
                    'modalidad',
                    'No se puede modificar la modalidad de un producto existente.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | PROTEGER TIPO DE PAGO
            |--------------------------------------------------------------------------
            */

            if (
                $this->input('tipo_pago')
                    !== $producto->tipo_pago
            ) {
                $validator->errors()->add(
                    'tipo_pago',
                    'No se puede modificar el tipo de pago de un producto existente.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | PROTEGER PRODUCTOS VINCULADOS A PAYPAL
            |--------------------------------------------------------------------------
            |
            | Cuando un producto tiene un plan de PayPal asociado,
            | las modificaciones comerciales deberán realizarse
            | mediante un procedimiento específico de sincronización.
            |
            */

            if (filled($producto->paypal_plan_id)) {

                $precioNuevo = number_format(
                    (float) $this->input('precio'),
                    2,
                    '.',
                    ''
                );

                $precioActual = (string) $producto->precio;

                if ($precioNuevo !== $precioActual) {

                    $validator->errors()->add(
                        'precio',
                        'Este producto tiene un plan de PayPal asociado. El precio debe modificarse mediante el sistema de gestión de planes.'
                    );
                }

                if (
                    $this->input('moneda')
                        !== $producto->moneda
                ) {
                    $validator->errors()->add(
                        'moneda',
                        'No se puede modificar la moneda de un plan vinculado a PayPal.'
                    );
                }

                if (
                    $this->input('intervalo_facturacion')
                        !== $producto->intervalo_facturacion
                ) {
                    $validator->errors()->add(
                        'intervalo_facturacion',
                        'No se puede modificar el intervalo de facturación de un plan vinculado a PayPal.'
                    );
                }

                if (
                    (int) $this->input('cantidad_encuentros')
                        !== $producto->cantidad_encuentros
                ) {
                    $validator->errors()->add(
                        'cantidad_encuentros',
                        'No se puede modificar la cantidad de encuentros de una suscripción vinculada a PayPal.'
                    );
                }

                if (
                    (int) $this->input('plazo_reserva_dias')
                        !== $producto->plazo_reserva_dias
                ) {
                    $validator->errors()->add(
                        'plazo_reserva_dias',
                        'No se puede modificar el plazo de reserva de una suscripción vinculada a PayPal.'
                    );
                }
            }

        });
    }
}