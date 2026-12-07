<?php

namespace Database\Seeders;

use App\Models\Producto;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductoSeeder extends Seeder
{
    public function run(): void
    {
        $productos = [

            /*
            |--------------------------------------------------------------------------
            | MEMBRESÍA GRUPAL
            |--------------------------------------------------------------------------
            */

            [
                'codigo' => 'membresia_grupal',

                'slug' => 'membresia-grupal',

                'nombre_es' => 'Membresía grupal',

                'nombre_en' => 'Group membership',

                'descripcion_es' => 'Membresía mensual que incluye cuatro encuentros virtuales de conversación en español, de 60 minutos cada uno, en grupos reducidos de hasta seis participantes.',

                'descripcion_en' => 'Monthly membership including four 60-minute online Spanish conversation sessions in small groups of up to six participants.',

                'modalidad' => Producto::MODALIDAD_GRUPAL,

                'tipo_pago' => Producto::PAGO_SUSCRIPCION,

                'precio' => '45.00',

                'moneda' => 'USD',

                'cantidad_encuentros' => 4,

                'plazo_reserva_dias' => 14,

                'intervalo_facturacion' => Producto::INTERVALO_MENSUAL,

                'destacado' => true,

                'visible_web' => true,

                'activo' => false,

                'orden' => 1,
            ],

            /*
            |--------------------------------------------------------------------------
            | CLASE INDIVIDUAL
            |--------------------------------------------------------------------------
            */

            [
                'codigo' => 'clase_individual',

                'slug' => 'clase-individual',

                'nombre_es' => 'Clase individual',

                'nombre_en' => 'Individual lesson',

                'descripcion_es' => 'Una clase individual de español, personalizada según tus intereses, necesidades y objetivos de aprendizaje.',

                'descripcion_en' => 'One individual Spanish lesson tailored to your interests, needs and learning goals.',

                'modalidad' => Producto::MODALIDAD_INDIVIDUAL,

                'tipo_pago' => Producto::PAGO_UNICO,

                'precio' => '20.00',

                'moneda' => 'USD',

                'cantidad_encuentros' => 1,

                'plazo_reserva_dias' => 14,

                'intervalo_facturacion' => null,

                'destacado' => false,

                'visible_web' => true,

                'activo' => false,

                'orden' => 2,
            ],

            /*
            |--------------------------------------------------------------------------
            | PAQUETE DE CLASES INDIVIDUALES
            |--------------------------------------------------------------------------
            */

            [
                'codigo' => 'paquete_individual',

                'slug' => 'paquete-individual',

                'nombre_es' => 'Paquete de clases individuales',

                'nombre_en' => 'Individual lesson package',

                'descripcion_es' => 'Paquete de cuatro clases individuales de español, personalizadas según tus intereses y objetivos, con la posibilidad de elegir entre los horarios disponibles.',

                'descripcion_en' => 'A package of four individual Spanish lessons tailored to your interests and goals, with the flexibility to choose from available time slots.',

                'modalidad' => Producto::MODALIDAD_INDIVIDUAL,

                'tipo_pago' => Producto::PAGO_UNICO,

                'precio' => '70.00',

                'moneda' => 'USD',

                'cantidad_encuentros' => 4,

                'plazo_reserva_dias' => 14,

                'intervalo_facturacion' => null,

                'destacado' => false,

                'visible_web' => true,

                'activo' => false,

                'orden' => 3,
            ],
        ];

        /*
        |--------------------------------------------------------------------------
        | CARGA DE PRODUCTOS
        |--------------------------------------------------------------------------
        |
        | firstOrCreate permite ejecutar este seeder nuevamente sin
        | sobrescribir las modificaciones realizadas por el administrador.
        |
        */

        DB::transaction(function () use ($productos) {

            foreach ($productos as $datos) {

                Producto::firstOrCreate(
                    [
                        'codigo' => $datos['codigo'],
                    ],
                    $datos
                );

            }

        });
    }
}