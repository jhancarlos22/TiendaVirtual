<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Categoria;
use App\Models\Moneda;
use App\Support\Catalogos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\CreaDatos;
use Tests\TestCase;

/** Catálogos genéricos: categorías, zonas, tarifas, cupones, banners, monedas... */
class CatalogosTest extends TestCase
{
    use CreaDatos, RefreshDatabase;

    public function test_cada_catalogo_tiene_su_pantalla(): void
    {
        $this->comoAdmin();
        foreach (array_keys(Catalogos::todos()) as $slug) {
            $this->get(route(Catalogos::ruta($slug)))->assertOk();
        }
    }

    public function test_crear_editar_y_eliminar_con_validacion(): void
    {
        $this->comoAdmin();
        $this->post(route('admin.productos.categorias.store'), ['nombre' => 'Hogar y cocina', 'orden' => 1, 'activo' => '1'])->assertSessionHasNoErrors();
        $cat = Categoria::firstOrFail();
        $this->assertSame('hogar-y-cocina', $cat->slug);

        $this->post(route('admin.productos.categorias.store'), ['nombre' => '', 'orden' => 1])->assertSessionHasErrors(['nombre' => 'Nombre es obligatorio.']);
        $this->put(route('admin.productos.categorias.update', $cat->id), ['nombre' => 'Cocina', 'orden' => 2])->assertSessionHasNoErrors();
        $this->assertFalse($cat->fresh()->activo);

        // En uso: no se elimina
        $this->crearProducto(['categoria_id' => $cat->id]);
        $this->delete(route('admin.productos.categorias.destroy', $cat->id))->assertSessionHas('error');
        $this->assertModelExists($cat);
    }

    public function test_reglas_especiales(): void
    {
        $this->comoAdmin();
        // Cupón en mayúsculas y único
        $this->post(route('admin.promociones.cupones.store'), ['codigo' => 'verano', 'tipo' => 'monto', 'valor' => 10, 'minimo_compra' => 0])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('cupones', ['codigo' => 'VERANO']);
        $this->post(route('admin.promociones.cupones.store'), ['codigo' => 'VERANO', 'tipo' => 'monto', 'valor' => 5, 'minimo_compra' => 0])->assertSessionHasErrors('codigo');

        // Descuento por categoría exige elegir la categoría
        $this->post(route('admin.promociones.descuentos.store'), ['nombre' => 'X', 'tipo' => 'porcentaje', 'valor' => 5, 'aplica_a' => 'categoria', 'fecha_inicio' => now(), 'fecha_fin' => now()->addDay()])
            ->assertSessionHasErrors('categoria_id');

        // Solo una moneda principal
        $usd = Moneda::where('codigo', 'USD')->first();
        $this->put(route('admin.configuracion.monedas.update', $usd->id), ['codigo' => 'usd', 'nombre' => 'Dólar', 'simbolo' => 'US$', 'tipo_cambio' => 3.7, 'principal' => '1', 'activo' => '1']);
        $this->assertSame(['USD'], Moneda::where('principal', true)->pluck('codigo')->all());

        // Banner con imagen obligatoria
        $this->post(route('admin.promociones.banners.store'), ['titulo' => 'Sin imagen', 'ubicacion' => 'principal', 'orden' => 1])->assertSessionHasErrors('imagen');
        $this->post(route('admin.promociones.banners.store'), ['titulo' => 'Cyber', 'ubicacion' => 'principal', 'orden' => 1, 'imagen' => UploadedFile::fake()->image('b.jpg', 800, 300)])->assertSessionHasNoErrors();
        $banner = Banner::firstOrFail();
        $this->assertFileExists(public_path($banner->imagen));
        $this->delete(route('admin.promociones.banners.destroy', $banner->id));
        $this->assertFileDoesNotExist(public_path($banner->imagen));
    }
}
