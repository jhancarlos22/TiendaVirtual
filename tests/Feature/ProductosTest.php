<?php

namespace Tests\Feature;

use App\Models\Atributo;
use App\Models\AtributoValor;
use App\Models\Categoria;
use App\Models\Descuento;
use App\Models\Producto;
use App\Services\GestorPedidos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaDatos;
use Tests\TestCase;

class ProductosTest extends TestCase
{
    use CreaDatos, RefreshDatabase;

    public function test_crear_producto_registra_el_stock_inicial_en_el_kardex(): void
    {
        $this->comoAdmin();
        $categoria = Categoria::create(['nombre' => 'Ropa', 'slug' => 'ropa']);

        $this->post(route('admin.productos.store'), [
            'categoria_id' => $categoria->id, 'sku' => 'pol-001', 'nombre' => 'Polo básico', 'precio' => 39.9, 'precio_compra' => 20,
            'stock' => 15, 'stock_minimo' => 3, 'activo' => '1',
        ])->assertSessionHasNoErrors();

        $producto = Producto::firstOrFail();
        $this->assertSame('POL-001', $producto->sku);
        $this->assertSame(15, $producto->stock);
        $this->assertDatabaseHas('movimientos_inventario', ['producto_id' => $producto->id, 'cantidad' => 15, 'stock_resultante' => 15, 'motivo' => 'Stock inicial']);

        // Editar no cambia el stock (solo por inventario)
        $this->put(route('admin.productos.update', $producto), ['categoria_id' => $categoria->id, 'sku' => 'POL-001', 'nombre' => 'Polo básico', 'precio' => 45, 'stock_minimo' => 3, 'stock' => 999])->assertSessionHasNoErrors();
        $this->assertSame(15, $producto->fresh()->stock);
        $this->assertFalse($producto->fresh()->activo); // el switch no se envió
    }

    public function test_variantes_e_inventario(): void
    {
        $this->comoAdmin();
        $producto = $this->crearProducto(['precio' => 50], 6);
        $talla = Atributo::create(['nombre' => 'Talla', 'tipo' => 'texto']);
        $color = Atributo::create(['nombre' => 'Color', 'tipo' => 'color']);
        $this->post(route('admin.productos.atributos.valores.store', $talla), ['valor' => 'S']);
        $this->post(route('admin.productos.atributos.valores.store', $talla), ['valor' => 'M']);
        $this->post(route('admin.productos.atributos.valores.store', $color), ['valor' => 'Rojo', 'color' => '#ff0000']);
        $this->post(route('admin.productos.atributos.valores.store', $talla), ['valor' => 'S'])->assertSessionHasErrors('valor');

        $valores = AtributoValor::pluck('id')->all();
        $this->post(route('admin.productos.variantes.generar', $producto), ['valores' => $valores])->assertSessionHas('success');
        $this->assertSame(2, $producto->variantes()->count()); // S-Rojo y M-Rojo
        $this->assertSame(0, $producto->fresh()->stock); // pasa a controlarse por variante

        // Generar de nuevo no duplica
        $this->post(route('admin.productos.variantes.generar', $producto), ['valores' => $valores]);
        $this->assertSame(2, $producto->variantes()->count());

        $variante = $producto->variantes()->first();
        $this->put(route('admin.productos.variantes.update', $variante), ['sku' => $variante->sku, 'precio' => '', 'stock' => 4, 'activo' => '1']);
        $this->post(route('admin.productos.inventario.ajustar'), ['producto_id' => $producto->id, 'producto_variante_id' => $producto->variantes()->skip(1)->first()->id, 'tipo' => 'entrada', 'cantidad' => 3, 'motivo' => 'Compra']);
        $this->assertSame(7, $producto->fresh()->stock); // suma de variantes

        // Sin elegir variante no deja mover stock; salida mayor al stock tampoco
        $this->post(route('admin.productos.inventario.ajustar'), ['producto_id' => $producto->id, 'tipo' => 'entrada', 'cantidad' => 1, 'motivo' => 'x'])->assertSessionHas('error');
        $this->post(route('admin.productos.inventario.ajustar'), ['producto_id' => $producto->id, 'producto_variante_id' => $variante->id, 'tipo' => 'salida', 'cantidad' => 50, 'motivo' => 'x'])->assertSessionHas('error');
        $this->assertSame(4, $variante->fresh()->stock);

        // Atributo en uso no se elimina
        $this->delete(route('admin.productos.atributos.destroy', $talla))->assertSessionHas('error');
    }

    public function test_el_descuento_vigente_baja_el_precio(): void
    {
        $this->sembrarBase();
        $producto = $this->crearProducto(['precio' => 200]);
        Descuento::create(['nombre' => 'General', 'tipo' => 'porcentaje', 'valor' => 10, 'aplica_a' => 'todos', 'fecha_inicio' => now()->subDay(), 'fecha_fin' => now()->addDay()]);
        Descuento::create(['nombre' => 'Producto', 'tipo' => 'monto', 'valor' => 50, 'aplica_a' => 'producto', 'producto_id' => $producto->id, 'fecha_inicio' => now()->subDay(), 'fecha_fin' => now()->addDay()]);
        Descuento::create(['nombre' => 'Vencido', 'tipo' => 'porcentaje', 'valor' => 90, 'aplica_a' => 'todos', 'fecha_inicio' => now()->subWeek(), 'fecha_fin' => now()->subDay()]);

        $this->assertSame(150.0, $producto->precioFinal()); // se aplica el mayor descuento vigente
    }

    public function test_producto_con_ventas_se_desactiva_en_lugar_de_eliminarse(): void
    {
        $this->comoAdmin();
        $producto = $this->crearProducto();
        $sinVentas = $this->crearProducto();
        app(GestorPedidos::class)->crear(['cliente_id' => $this->crearCliente()->id, 'items' => [['producto_id' => $producto->id, 'cantidad' => 1]]]);

        $this->delete(route('admin.productos.destroy', $producto));
        $this->assertFalse($producto->fresh()->activo);
        $this->delete(route('admin.productos.destroy', $sinVentas));
        $this->assertModelMissing($sinVentas);
    }
}
