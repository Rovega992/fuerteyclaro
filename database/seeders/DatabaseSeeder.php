<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Cargar los datos iniciales del sistema.
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
        ]);
    }
}