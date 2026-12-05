<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Cargar los roles iniciales del sistema.
     */
    public function run(): void
    {
        $roles = [
            [
                'nombre' => 'Administrador',
                'codigo' => 'admin',
                'descripcion' => 'Administración integral del sistema.',
            ],
            [
                'nombre' => 'Profesor',
                'codigo' => 'profesor',
                'descripcion' => 'Gestión de clases, agenda y estudiantes asignados.',
            ],
            [
                'nombre' => 'Estudiante',
                'codigo' => 'estudiante',
                'descripcion' => 'Gestión de reservas, clases, pagos y perfil personal.',
            ],
        ];

        foreach ($roles as $rol) {
            Role::updateOrCreate(
                ['codigo' => $rol['codigo']],
                [
                    'nombre' => $rol['nombre'],
                    'descripcion' => $rol['descripcion'],
                ]
            );
        }
    }
}