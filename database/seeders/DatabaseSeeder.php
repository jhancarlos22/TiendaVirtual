<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * php artisan migrate --seed            -> roles, datos base y administrador
     * php artisan db:seed --class=DemoSeeder -> (opcional) productos, clientes y pedidos de ejemplo
     */
    public function run(): void
    {
        $this->call([RolesPermisosSeeder::class, DatosBaseSeeder::class]);

        if (User::role('ADMINISTRADOR')->exists()) {
            return;
        }

        // Actualización de una instalación anterior: los usuarios que ya existían sin rol pasan a ser administradores
        $sinRol = User::doesntHave('roles')->get();
        if ($sinRol->isNotEmpty()) {
            $sinRol->each->assignRole('ADMINISTRADOR');
            $this->command?->info('Rol ADMINISTRADOR asignado a: '.$sinRol->pluck('email')->implode(', '));

            return;
        }

        // Instalación nueva: administrador inicial (cambia la contraseña en "Mi perfil")
        User::create(['name' => 'Administrador', 'email' => 'admin@admin.com', 'password' => Hash::make('12345678')])
            ->assignRole('ADMINISTRADOR');
    }
}
