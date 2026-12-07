<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        /*
        |--------------------------------------------------------------------------
        | ROLES DEL SISTEMA
        |--------------------------------------------------------------------------
        */

        $this->call([
            RoleSeeder::class,
        ]);

        /*
        |--------------------------------------------------------------------------
        | CATÁLOGO DE PRODUCTOS
        |--------------------------------------------------------------------------
        */

        $this->call([
            ProductoSeeder::class,
        ]);
    }
}