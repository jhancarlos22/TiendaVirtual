<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PermisosTest extends TestCase
{
    use RefreshDatabase;

    public function test_cada_rol_solo_entra_a_sus_modulos_y_el_menu_lo_refleja(): void
    {
        $this->actingAs($this->usuarioConRol('ALMACENERO'));
        $this->get('/admin/productos')->assertOk();
        $this->get('/admin/productos/inventario')->assertOk();
        $this->get('/admin/pedidos')->assertForbidden();
        $this->get('/admin/configuracion')->assertForbidden();
        $this->get('/admin/usuarios')->assertForbidden();
        $this->get('/admin')->assertOk()->assertSee('Inventario / Stock')->assertDontSee('Transacciones');
    }

    public function test_el_vendedor_registra_pedidos_pero_no_configura(): void
    {
        $this->actingAs($this->usuarioConRol('VENDEDOR'));
        $this->get('/admin/pedidos')->assertOk();
        $this->get('/admin/clientes')->assertOk();
        $this->get('/admin/pagos/transacciones')->assertForbidden();
        $this->get('/admin/configuracion/tienda')->assertForbidden();
    }

    public function test_el_administrador_puede_cambiar_los_permisos_de_un_rol(): void
    {
        $this->comoAdmin();
        $rol = Role::findByName('ALMACENERO');

        $this->put(route('admin.usuarios.roles.update', $rol), ['name' => 'ALMACENERO', 'permisos' => ['modulo.dashboard', 'modulo.envios']])->assertSessionHasNoErrors();
        $this->assertTrue($rol->fresh()->hasPermissionTo('modulo.envios'));
        $this->assertFalse($rol->fresh()->hasPermissionTo('modulo.productos'));

        $this->post(route('admin.usuarios.roles.store'), ['name' => 'supervisor', 'permisos' => ['modulo.pedidos']])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('roles', ['name' => 'SUPERVISOR']);
        $this->delete(route('admin.usuarios.roles.destroy', Role::findByName('ADMINISTRADOR')))->assertSessionHas('error');
    }

    public function test_usuario_sin_rol_ve_un_aviso_y_el_que_no_tiene_dashboard_va_a_su_modulo(): void
    {
        $this->sembrarBase();
        $this->actingAs(User::factory()->create())->get('/admin')->assertOk()->assertSee('no tiene módulos asignados');

        $rol = Role::create(['name' => 'SOLO PEDIDOS']);
        $rol->givePermissionTo('modulo.pedidos');
        $this->actingAs(User::factory()->create()->assignRole($rol))->get('/admin')->assertRedirect(route('admin.pedidos.index'));
    }

    public function test_al_actualizar_los_usuarios_existentes_sin_rol_quedan_como_administradores(): void
    {
        $antiguo = User::factory()->create(['email' => 'dueno@tienda.pe']);
        $this->seed(DatabaseSeeder::class);
        $this->assertTrue($antiguo->fresh()->hasRole('ADMINISTRADOR'));
        $this->assertDatabaseMissing('users', ['email' => 'admin@admin.com']);

        // Ejecutarlo otra vez no cambia nada
        $this->seed(DatabaseSeeder::class);
        $this->assertSame(1, User::count());
    }
}
