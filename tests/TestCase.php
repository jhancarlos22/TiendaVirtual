<?php

namespace Tests;

use App\Models\Configuracion;
use App\Models\User;
use Database\Seeders\DatosBaseSeeder;
use Database\Seeders\RolesPermisosSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Configuracion::limpiarCache();
    }

    /** Roles, permisos y datos base (estados de pedido, métodos de pago...). */
    protected function sembrarBase(): void
    {
        $this->seed([RolesPermisosSeeder::class, DatosBaseSeeder::class]);
    }

    protected function usuarioConRol(string $rol = 'ADMINISTRADOR'): User
    {
        $this->sembrarBase();
        $usuario = User::factory()->create();
        $usuario->assignRole($rol);

        return $usuario;
    }

    protected function comoAdmin(): User
    {
        $admin = $this->usuarioConRol('ADMINISTRADOR');
        $this->actingAs($admin);

        return $admin;
    }
}
