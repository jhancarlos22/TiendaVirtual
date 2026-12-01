<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Un permiso por módulo del menú ("modulo.productos", "modulo.pedidos", ...).
 * El rol ADMINISTRADOR tiene acceso a todo (ver AppServiceProvider, Gate::before).
 */
class RolesPermisosSeeder extends Seeder
{
    public const MODULOS = [
        'modulo.dashboard' => 'Dashboard',
        'modulo.reportes' => 'Reportes de ventas y utilidad',
        'modulo.productos' => 'Productos e inventario',
        'modulo.pedidos' => 'Pedidos, estados y devoluciones',
        'modulo.clientes' => 'Clientes',
        'modulo.pagos' => 'Pagos y transacciones',
        'modulo.envios' => 'Envíos',
        'modulo.promociones' => 'Promociones',
        'modulo.usuarios' => 'Usuarios, roles y permisos',
        'modulo.configuracion' => 'Configuración',
    ];

    /** Permisos iniciales de cada rol (se pueden cambiar en Usuarios > Roles y permisos). */
    public const ROLES = [
        'ADMINISTRADOR' => ['*'],
        'VENDEDOR' => ['modulo.dashboard', 'modulo.productos', 'modulo.pedidos', 'modulo.clientes', 'modulo.promociones'],
        'ALMACENERO' => ['modulo.dashboard', 'modulo.productos'],
        'REPARTIDOR' => ['modulo.dashboard', 'modulo.pedidos', 'modulo.envios'],
        'CLIENTE' => [],
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (array_keys(self::MODULOS) as $permiso) {
            Permission::firstOrCreate(['name' => $permiso, 'guard_name' => 'web']);
        }
        // Permisos antiguos (por acción) que ya no se usan
        Permission::where('name', 'like', 'admin.%')->delete();

        foreach (self::ROLES as $nombre => $permisos) {
            $rol = Role::firstOrCreate(['name' => $nombre, 'guard_name' => 'web']);
            if ($rol->wasRecentlyCreated || $nombre === 'ADMINISTRADOR') {
                $rol->syncPermissions($permisos === ['*'] ? array_keys(self::MODULOS) : $permisos);
            }
        }
    }
}
