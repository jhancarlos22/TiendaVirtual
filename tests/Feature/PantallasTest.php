<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Devolucion;
use App\Models\Pedido;
use App\Models\Personal;
use App\Models\Producto;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Abre todas las pantallas del panel (con datos de demostración) para detectar errores. */
class PantallasTest extends TestCase
{
    use RefreshDatabase;

    public function test_todas_las_pantallas_del_panel_cargan(): void
    {
        $admin = $this->comoAdmin();
        $this->seed(DemoSeeder::class);
        Personal::create(['usuario_id' => $admin->id, 'nombres' => 'Admin', 'apellidos' => 'Pruebas', 'tipo_documento' => 'DNI', 'numero_documento' => '11111111']);
        $pedido = Pedido::first();
        $devolucion = Devolucion::create(['codigo' => 'REC-1', 'pedido_id' => $pedido->id, 'cliente_id' => $pedido->cliente_id, 'tipo' => 'reclamo', 'motivo' => 'Demora', 'detalle' => 'Llegó tarde']);

        // Todas las rutas GET sin parámetros del panel
        $urls = collect(Route::getRoutes())
            ->filter(fn ($r) => in_array('GET', $r->methods()) && str_starts_with($r->uri(), 'admin') && ! str_contains($r->uri(), '{'))
            ->map(fn ($r) => '/'.$r->uri())
            ->push('/admin')->push('/')->push('/catalogo')->push('/carrito')->push('/seguimiento')->push('/cuenta/ingresar')->push('/cuenta/registro')
            ->values();
        $this->assertGreaterThan(30, $urls->count());

        // Pantallas con parámetros
        $urls = $urls->merge([
            route('admin.productos.show', Producto::first()), route('admin.productos.edit', Producto::first()),
            route('admin.productos.inventario.kardex', Producto::first()),
            route('admin.pedidos.show', $pedido), route('admin.pedidos.comprobante', $pedido),
            route('admin.pedidos.comprobante', [$pedido, 'formato' => 'ticket']),
            route('admin.pedidos.devoluciones.show', $devolucion),
            route('admin.clientes.show', Cliente::first()),
            route('admin.usuarios.show', Personal::first()),
            route('admin.configuracion.plantillas.preview', ['formato' => 'ticket']),
        ]);

        foreach ($urls as $url) {
            $respuesta = $this->get($url);
            $this->assertSame(200, $respuesta->getStatusCode(), "Falló {$url}: ".$respuesta->getStatusCode());
        }
    }

    public function test_el_menu_de_configuracion_no_tiene_enlaces_rotos(): void
    {
        $this->comoAdmin();
        $html = $this->get('/admin/configuracion')->assertOk()->getContent();
        preg_match_all('#<a href="(http://localhost/admin/[^"]+)" class="text-dark">#', $html, $m);
        $this->assertCount(24, $m[1]);
        foreach ($m[1] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
