<?php

namespace Tests\Feature;

use App\Models\Personal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class UsuariosTest extends TestCase
{
    use RefreshDatabase;

    private function datos(array $extra = []): array
    {
        return array_merge([
            'nombres' => 'Rosa', 'apellidos' => 'Flores Díaz', 'tipo_documento' => 'DNI', 'numero_documento' => '45678912',
            'email' => 'rosa@tienda.pe', 'password' => 'clave12345', 'password_confirmation' => 'clave12345', 'roles' => ['VENDEDOR'],
        ], $extra);
    }

    public function test_crear_editar_desactivar_y_eliminar_personal(): void
    {
        $admin = $this->comoAdmin();
        $this->post(route('admin.usuarios.store'), $this->datos(['foto' => UploadedFile::fake()->image('rosa.jpg')]))->assertSessionHasNoErrors();
        $personal = Personal::firstOrFail();
        $this->assertTrue($personal->usuario->hasRole('VENDEDOR'));
        $this->assertFileExists(public_path($personal->foto));

        // Documento y correo únicos; DNI de 8 dígitos
        $this->post(route('admin.usuarios.store'), $this->datos(['email' => 'otra@tienda.pe']))->assertSessionHasErrors('numero_documento');
        $this->post(route('admin.usuarios.store'), $this->datos(['numero_documento' => '123']))->assertSessionHasErrors(['numero_documento', 'email']);

        $this->put(route('admin.usuarios.update', $personal), $this->datos(['nombres' => 'Rosa María', 'password' => '', 'password_confirmation' => '', 'roles' => ['VENDEDOR', 'ALMACENERO']]))->assertSessionHasNoErrors();
        $this->assertSame('Rosa María Flores Díaz', $personal->usuario->fresh()->name);
        $this->assertTrue($personal->usuario->fresh()->hasRole('ALMACENERO'));

        $this->patch(route('admin.usuarios.estado', $personal));
        $this->assertFalse($personal->fresh()->estado);

        $this->delete(route('admin.usuarios.destroy', $personal));
        $this->assertModelMissing($personal);
        $this->assertSame(1, User::count());
        @unlink(public_path($personal->foto));
    }

    public function test_el_administrador_no_puede_desactivarse_ni_quitarse_el_rol(): void
    {
        $admin = $this->comoAdmin();
        $ficha = Personal::create(['usuario_id' => $admin->id, 'nombres' => 'Admin', 'apellidos' => 'Uno', 'tipo_documento' => 'DNI', 'numero_documento' => '11111111']);

        $this->patch(route('admin.usuarios.estado', $ficha))->assertSessionHas('error');
        $this->put(route('admin.usuarios.update', $ficha), $this->datos(['email' => $admin->email, 'numero_documento' => '11111111', 'roles' => ['VENDEDOR']]))->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->hasRole('ADMINISTRADOR'));
    }
}
