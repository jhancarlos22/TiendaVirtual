<?php

namespace Tests\Feature;

use App\Models\Personal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AutenticacionTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_login_de_adminlte_se_muestra_y_el_invitado_es_redirigido(): void
    {
        $this->get('/login')->assertOk()->assertSee('password');
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/admin/productos')->assertRedirect('/login');
        $this->get('/password/reset')->assertOk();
    }

    public function test_un_usuario_puede_ingresar_y_salir(): void
    {
        $usuario = $this->usuarioConRol();

        $this->post('/login', ['email' => $usuario->email, 'password' => 'password'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($usuario);
        $this->get('/admin')->assertOk()->assertSee('Ventas del mes');

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_credenciales_incorrectas_muestran_error_en_espanol(): void
    {
        $usuario = $this->usuarioConRol();
        $this->from('/login')->post('/login', ['email' => $usuario->email, 'password' => 'mala'])
            ->assertRedirect('/login')->assertSessionHasErrors(['email' => 'El correo o la contraseña son incorrectos.']);
        $this->assertGuest();
    }

    public function test_un_usuario_desactivado_no_puede_ingresar_ni_seguir_conectado(): void
    {
        $usuario = $this->usuarioConRol('VENDEDOR');
        Personal::create(['usuario_id' => $usuario->id, 'nombres' => 'Ana', 'apellidos' => 'Pérez', 'tipo_documento' => 'DNI', 'numero_documento' => '12345678', 'estado' => false]);

        $this->post('/login', ['email' => $usuario->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($usuario)->get('/admin')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_el_usuario_puede_cambiar_su_contrasena_desde_mi_perfil(): void
    {
        $usuario = $this->usuarioConRol('ALMACENERO');
        $this->actingAs($usuario)->get('/admin/perfil')->assertOk();

        $this->put('/admin/perfil/contrasena', ['current_password' => 'mala', 'password' => 'nuevaClave1', 'password_confirmation' => 'nuevaClave1'])
            ->assertSessionHasErrors('current_password');
        $this->put('/admin/perfil/contrasena', ['current_password' => 'password', 'password' => 'nuevaClave1', 'password_confirmation' => 'nuevaClave1'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('nuevaClave1', $usuario->fresh()->password));
    }
}
