<?php

namespace Tests\Feature;

use App\Models\Cupon;
use App\Models\EstadoPedido;
use App\Models\Pedido;
use App\Models\TarifaEnvio;
use App\Models\ZonaEnvio;
use App\Services\GestorPedidos;
use App\Services\Reportes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaDatos;
use Tests\TestCase;

class ReportesTest extends TestCase
{
    use CreaDatos, RefreshDatabase;

    /**
     * Escenario:
     *  - Polo: precio 100, costo 60. Pedido 1: 2 polos con cupón 10%  → productos 200, descuento 20, costo 120.
     *  - Taza: precio 50, costo 20.  Pedido 2: 1 taza con envío 10     → productos 50, costo 20, total 60.
     *  - Pedido 3: 1 polo, cancelado → no cuenta.
     *  - Pedido del mes anterior: 1 taza → solo para comparar.
     *  Utilidad = (200 − 20 + 50) − (120 + 20) = 90. Ventas = 180 + 60 = 240.
     */
    private function escenario(): array
    {
        $this->sembrarBase();
        $gestor = app(GestorPedidos::class);
        $cliente = $this->crearCliente(['nombre' => 'Rosa Flores']);
        $polo = $this->crearProducto(['nombre' => 'Polo', 'precio' => 100, 'precio_compra' => 60], 20);
        $taza = $this->crearProducto(['nombre' => 'Taza', 'precio' => 50, 'precio_compra' => 20], 20);
        $sinVentas = $this->crearProducto(['nombre' => 'Gorro', 'precio' => 30, 'precio_compra' => 12], 5);
        Cupon::create(['codigo' => 'DIEZ', 'tipo' => 'porcentaje', 'valor' => 10]);
        $tarifa = TarifaEnvio::create(['zona_envio_id' => ZonaEnvio::create(['nombre' => 'Lima'])->id, 'nombre' => 'Normal', 'precio' => 10, 'dias_min' => 1, 'dias_max' => 2]);

        $gestor->crear(['cliente_id' => $cliente->id, 'cupon' => 'DIEZ', 'items' => [['producto_id' => $polo->id, 'cantidad' => 2]]]);
        $gestor->crear(['cliente_id' => $cliente->id, 'tarifa_envio_id' => $tarifa->id, 'items' => [['producto_id' => $taza->id, 'cantidad' => 1]]]);
        $cancelado = $gestor->crear(['cliente_id' => $cliente->id, 'items' => [['producto_id' => $polo->id, 'cantidad' => 1]]]);
        $gestor->cambiarEstado($cancelado, EstadoPedido::where('devuelve_stock', true)->firstOrFail());

        $viejo = $gestor->crear(['cliente_id' => $cliente->id, 'items' => [['producto_id' => $taza->id, 'cantidad' => 1]]]);
        Pedido::whereKey($viejo->id)->update(['created_at' => now()->subMonthNoOverflow()->startOfMonth()->addDay()]);

        return compact('polo', 'taza', 'sinVentas');
    }

    public function test_resumen_calcula_ventas_costo_y_utilidad(): void
    {
        ['polo' => $polo] = $this->escenario();
        $r = Reportes::periodo(now()->startOfMonth()->toDateString(), now()->toDateString())->resumen();

        $this->assertSame(240.0, $r['ventas']);
        $this->assertSame(2, $r['pedidos']);
        $this->assertSame(3, $r['unidades']);
        $this->assertSame(20.0, $r['descuentos']);
        $this->assertSame(10.0, $r['envios']);
        $this->assertSame(140.0, $r['costo']);
        $this->assertSame(90.0, $r['utilidad']);
        $this->assertSame(39.1, $r['margen']);       // 90 / 230
        $this->assertSame(1, $r['cancelados']);

        // Cambiar el costo después no altera la utilidad de lo ya vendido
        $polo->update(['precio_compra' => 95]);
        $this->assertSame(90.0, Reportes::periodo(now()->startOfMonth()->toDateString(), now()->toDateString())->resumen()['utilidad']);
    }

    public function test_detalle_por_producto_categoria_y_sin_ventas(): void
    {
        $this->escenario();
        $r = Reportes::periodo(now()->startOfMonth()->toDateString(), now()->toDateString());

        $productos = $r->porProducto()->keyBy('nombre');
        $this->assertSame(2, $productos['Polo']->unidades);    // el cancelado no cuenta
        $this->assertSame(200.0, $productos['Polo']->ventas);
        $this->assertSame(80.0, $productos['Polo']->utilidad);
        $this->assertSame(40.0, $productos['Polo']->margen);
        $this->assertSame(30.0, $productos['Taza']->utilidad);

        $this->assertSame(250.0, $r->porCategoria()->sum('ventas'));
        $this->assertSame('Tienda web / sin vendedor', $r->porPedido('vendedor')->first()->nombre);
        $this->assertSame('Rosa Flores', $r->mejoresClientes()->first()->nombre);

        $sin = $r->sinVentas();
        $this->assertSame(['Gorro'], $sin->pluck('nombre')->all());
        $this->assertEquals(60, $sin->first()->inmovilizado); // 5 × 12

        // Serie diaria: un punto por día del periodo, con las ventas de hoy
        $serie = $r->serie();
        $this->assertCount(now()->day, $serie['filas']);
        $this->assertSame(240.0, collect($serie['filas'])->sum('ventas'));
    }

    public function test_pantalla_comparacion_y_exportacion(): void
    {
        $this->escenario();
        $this->comoAdmin();

        $this->get(route('admin.reportes.index'))->assertOk()
            ->assertSee('Reportes de ventas y utilidad')->assertSee('S/ 240.00')->assertSee('S/ 90.00')->assertSee('Gorro');

        $mesAnterior = Reportes::periodo(now()->subMonthNoOverflow()->startOfMonth()->toDateString(), now()->subMonthNoOverflow()->endOfMonth()->toDateString())->resumen();
        $this->assertSame(50.0, $mesAnterior['ventas']);

        foreach (['resumen', 'productos', 'categorias', 'vendedores', 'plataformas', 'metodos', 'clientes', 'sin-ventas'] as $reporte) {
            $this->get(route('admin.reportes.exportar', $reporte))->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        }
        $csv = $this->get(route('admin.reportes.exportar', 'productos'))->streamedContent();
        $this->assertStringContainsString(';Polo;', $csv);
        $this->assertStringContainsString(';200;120;80;40', $csv);
        $this->get(route('admin.reportes.exportar', 'otro'))->assertNotFound();
    }

    public function test_solo_entra_quien_tiene_el_permiso(): void
    {
        $this->actingAs($this->usuarioConRol('VENDEDOR'));
        $this->get(route('admin.reportes.index'))->assertForbidden();
        $this->get('/admin')->assertDontSee('Reportes de ventas');
    }
}
