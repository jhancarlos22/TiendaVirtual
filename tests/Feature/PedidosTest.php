<?php

namespace Tests\Feature;

use App\Models\Cupon;
use App\Models\Devolucion;
use App\Models\EstadoPedido;
use App\Models\MetodoPago;
use App\Models\PasarelaPago;
use App\Models\Pedido;
use App\Models\TarifaEnvio;
use App\Models\ZonaEnvio;
use App\Services\GestorPedidos;
use App\Support\Ajustes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreaDatos;
use Tests\TestCase;

class PedidosTest extends TestCase
{
    use CreaDatos, RefreshDatabase;

    public function test_registrar_pedido_calcula_totales_y_descuenta_stock(): void
    {
        $admin = $this->comoAdmin();
        $producto = $this->crearProducto(['precio' => 60], 10);
        $cliente = $this->crearCliente();
        Cupon::create(['codigo' => 'DESC10', 'tipo' => 'porcentaje', 'valor' => 10, 'minimo_compra' => 0, 'usos_maximos' => 1]);
        $zona = ZonaEnvio::create(['nombre' => 'Lima']);
        $tarifa = TarifaEnvio::create(['zona_envio_id' => $zona->id, 'nombre' => 'Estándar', 'precio' => 12, 'gratis_desde' => 500]);

        // Cotización en vivo
        $this->postJson(route('admin.pedidos.cotizar'), ['items' => [['producto_id' => $producto->id, 'cantidad' => 3]], 'cupon' => 'desc10', 'tarifa_envio_id' => $tarifa->id])
            ->assertOk()->assertJson(['subtotal' => 180, 'descuento' => 18, 'envio' => 12, 'total' => 174]);

        $this->post(route('admin.pedidos.store'), [
            'cliente_id' => $cliente->id, 'items' => [['producto_id' => $producto->id, 'cantidad' => 3]],
            'cupon' => 'DESC10', 'tarifa_envio_id' => $tarifa->id, 'metodo_pago_id' => MetodoPago::first()->id, 'registrar_pago' => '1',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $pedido = Pedido::firstOrFail();
        $this->assertEquals(174, $pedido->total);
        $this->assertSame('pendiente', $pedido->estado->slug);
        $this->assertSame($admin->id, $pedido->user_id);
        $this->assertSame(7, $producto->fresh()->stock);
        $this->assertSame(1, Cupon::first()->usos);
        $this->assertEquals(174, $pedido->pagado);
        $this->assertDatabaseHas('movimientos_inventario', ['referencia' => $pedido->codigo, 'cantidad' => -3]);

        // El cupón ya llegó a su límite
        $this->post(route('admin.pedidos.store'), ['cliente_id' => $cliente->id, 'items' => [['producto_id' => $producto->id, 'cantidad' => 1]], 'cupon' => 'DESC10'])
            ->assertSessionHas('error', 'El cupón alcanzó su límite de usos.');
    }

    public function test_no_se_vende_mas_del_stock_disponible(): void
    {
        $this->comoAdmin();
        $producto = $this->crearProducto([], 2);
        $this->post(route('admin.pedidos.store'), ['cliente_id' => $this->crearCliente()->id, 'items' => [['producto_id' => $producto->id, 'cantidad' => 5]]])
            ->assertSessionHas('error');
        $this->assertSame(0, Pedido::count());
        $this->assertSame(2, $producto->fresh()->stock);
    }

    public function test_cancelar_repone_stock_y_reactivar_lo_vuelve_a_descontar(): void
    {
        Mail::fake();
        $this->comoAdmin();
        $producto = $this->crearProducto([], 5);
        $this->post(route('admin.pedidos.store'), ['cliente_id' => $this->crearCliente()->id, 'items' => [['producto_id' => $producto->id, 'cantidad' => 2]]]);
        $pedido = Pedido::firstOrFail();
        $this->assertSame(3, $producto->fresh()->stock);

        $cancelado = EstadoPedido::where('slug', 'cancelado')->first();
        $this->put(route('admin.pedidos.estado', $pedido), ['estado_pedido_id' => $cancelado->id, 'comentario' => 'Cliente desistió'])->assertSessionHas('success');
        $this->assertSame(5, $producto->fresh()->stock);

        $this->put(route('admin.pedidos.estado', $pedido), ['estado_pedido_id' => EstadoPedido::where('slug', 'pagado')->first()->id]);
        $this->assertSame(3, $producto->fresh()->stock);
        $this->assertSame(3, $pedido->historial()->count());

        // Entregado es final: no vuelve a "Pendiente", solo a un estado que repone stock
        $this->put(route('admin.pedidos.estado', $pedido), ['estado_pedido_id' => EstadoPedido::where('slug', 'entregado')->first()->id]);
        $this->put(route('admin.pedidos.estado', $pedido), ['estado_pedido_id' => EstadoPedido::where('slug', 'pendiente')->first()->id])->assertSessionHas('error');
    }

    public function test_pagos_con_comision_de_pasarela_y_comprobante_numerado(): void
    {
        $this->comoAdmin();
        $pasarela = PasarelaPago::create(['nombre' => 'Culqi', 'proveedor' => 'culqi', 'comision_porcentaje' => 4, 'comision_fija' => 0.5, 'clave_secreta' => 'sk_test_123', 'activo' => true]);
        $tarjeta = MetodoPago::where('tipo', 'tarjeta')->first();
        $tarjeta->update(['pasarela_pago_id' => $pasarela->id]);
        $this->assertNotSame('sk_test_123', \DB::table('pasarelas_pago')->value('clave_secreta')); // cifrada

        $this->post(route('admin.pedidos.store'), ['cliente_id' => $this->crearCliente()->id, 'items' => [['producto_id' => $this->crearProducto(['precio' => 118])->id, 'cantidad' => 1]]]);
        $pedido = Pedido::firstOrFail();

        $this->post(route('admin.pagos.transacciones.store'), ['pedido_id' => $pedido->id, 'tipo' => 'cobro', 'monto' => 118, 'metodo_pago_id' => $tarjeta->id, 'estado' => 'aprobada'])->assertSessionHasNoErrors();
        $this->assertEquals(5.22, $pedido->transacciones()->first()->comision); // 4% + 0.50
        $this->post(route('admin.pagos.transacciones.store'), ['pedido_id' => $pedido->id, 'tipo' => 'reembolso', 'monto' => 500, 'estado' => 'aprobada'])->assertSessionHas('error');

        $this->get(route('admin.pedidos.comprobante', $pedido))->assertOk()->assertSee('B001-00000001')->assertSee('CIENTO DIECIOCHO CON 00/100 SOLES')->assertSee('100.00');
        $this->get(route('admin.pedidos.comprobante', [$pedido, 'tipo' => 'factura']))->assertSee('B001-00000001'); // no se renumera
        $this->assertSame('1', Ajustes::get('facturacion.correlativo_boleta'));
    }

    public function test_devolucion_aprobada_repone_stock_y_registra_reembolso(): void
    {
        Mail::fake();
        $this->comoAdmin();
        $producto = $this->crearProducto(['precio' => 50], 4);
        $cliente = $this->crearCliente();
        app(GestorPedidos::class)->crear(['cliente_id' => $cliente->id, 'items' => [['producto_id' => $producto->id, 'cantidad' => 2]], 'metodo_pago_id' => MetodoPago::first()->id, 'registrar_pago' => true]);
        $pedido = Pedido::firstOrFail();

        $this->post(route('admin.pedidos.devoluciones.store'), ['tipo' => 'devolucion', 'pedido_id' => $pedido->id, 'motivo' => 'Talla equivocada', 'detalle' => 'Quiere devolver', 'monto_reembolso' => 100])->assertRedirect();
        $devolucion = Devolucion::firstOrFail();
        $this->assertSame($cliente->id, $devolucion->cliente_id);

        $this->put(route('admin.pedidos.devoluciones.update', $devolucion), [
            'estado' => 'aprobado', 'respuesta' => 'Aprobamos tu devolución.', 'monto_reembolso' => 100, 'reponer_stock' => '1', 'registrar_reembolso' => '1',
        ])->assertSessionHas('success');

        $this->assertSame(4, $producto->fresh()->stock);
        $this->assertEquals(0, $pedido->fresh()->pagado);
        $this->assertTrue($devolucion->fresh()->reponer_stock);
    }
}
