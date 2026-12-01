<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Configuracion;
use App\Models\Cupon;
use App\Models\MetodoPago;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\TarifaEnvio;
use App\Models\ZonaEnvio;
use App\Services\GestorPedidos;
use App\Support\Carrito;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\CreaDatos;
use Tests\TestCase;

class TiendaTest extends TestCase
{
    use CreaDatos, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->sembrarBase(); // estados de pedido, métodos de pago, plataformas
    }

    private function datosCompra(array $extra = []): array
    {
        return array_merge([
            'nombre' => 'María Pérez', 'tipo_documento' => 'DNI', 'numero_documento' => '45678912',
            'email' => 'maria@example.pe', 'telefono' => '987654321',
            'entrega' => 'recojo', 'metodo_pago_id' => MetodoPago::activos()->value('id'),
        ], $extra);
    }

    public function test_portada_catalogo_y_ficha_muestran_solo_productos_activos(): void
    {
        $visible = $this->crearProducto(['nombre' => 'Taza mágica', 'destacado' => true]);
        $this->crearProducto(['nombre' => 'Producto oculto', 'activo' => false]);

        $this->get('/')->assertOk()->assertSee('Taza mágica')->assertDontSee('Producto oculto')->assertDontSee('Ir al panel');
        $this->get('/catalogo?buscar=taza')->assertOk()->assertSee('Taza mágica');
        $this->get(route('tienda.producto', $visible))->assertOk()->assertSee('Agregar al carrito');
        $this->get('/producto/'.Producto::where('activo', false)->value('slug'))->assertNotFound();
    }

    public function test_compra_como_invitado_crea_cliente_pedido_y_descuenta_stock(): void
    {
        $producto = $this->crearProducto(['precio' => 50], 10);

        $this->post(route('tienda.carrito.agregar'), ['producto_id' => $producto->id, 'cantidad' => 3])->assertSessionHasNoErrors();
        $this->assertSame(3, app(Carrito::class)->cantidad());

        $respuesta = $this->post(route('tienda.checkout.store'), $this->datosCompra());
        $pedido = Pedido::firstOrFail();
        $respuesta->assertRedirect();
        $this->assertStringContainsString('/pedido/'.$pedido->codigo, $respuesta->headers->get('Location'));
        $this->assertStringContainsString('signature=', $respuesta->headers->get('Location'));

        $this->assertEquals(150, $pedido->total);
        $this->assertSame('Tienda web', $pedido->plataforma->nombre);
        $this->assertSame('María Pérez', $pedido->cliente->nombre);
        $this->assertSame(7, $producto->fresh()->stock);
        $this->assertSame(0, app(Carrito::class)->cantidad()); // carrito vacío

        // La página firmada se ve; sin firma, no
        $this->get($respuesta->headers->get('Location'))->assertOk()->assertSee('¡Gracias por tu compra!');
        $this->get('/pedido/'.$pedido->codigo)->assertRedirect(route('tienda.seguimiento'));
    }

    public function test_no_se_puede_comprar_mas_del_stock(): void
    {
        $producto = $this->crearProducto([], 2);
        $this->post(route('tienda.carrito.agregar'), ['producto_id' => $producto->id, 'cantidad' => 5])->assertSessionHas('error');
        $this->assertSame(0, app(Carrito::class)->cantidad());
    }

    public function test_envio_y_cupon_se_calculan_igual_que_en_el_panel(): void
    {
        $producto = $this->crearProducto(['precio' => 100], 5);
        $zona = ZonaEnvio::create(['nombre' => 'Lima', 'activo' => true]);
        $tarifa = TarifaEnvio::create(['zona_envio_id' => $zona->id, 'nombre' => 'Estándar', 'precio' => 12, 'dias_min' => 1, 'dias_max' => 2, 'activo' => true]);
        Cupon::create(['codigo' => 'DIEZ', 'tipo' => 'porcentaje', 'valor' => 10]);

        $this->post(route('tienda.carrito.agregar'), ['producto_id' => $producto->id, 'cantidad' => 2]);
        $this->post(route('tienda.carrito.cupon'), ['cupon' => 'diez'])->assertSessionHas('success');
        $this->post(route('tienda.carrito.cupon'), ['cupon' => 'NOEXISTE'])->assertSessionHas('error');

        $this->postJson(route('tienda.checkout.cotizar'), ['tarifa_envio_id' => $tarifa->id])
            ->assertOk()->assertJson(['subtotal' => 200, 'descuento' => 20, 'envio' => 12, 'total' => 192]);

        // Envío sin dirección: error de validación
        $this->post(route('tienda.checkout.store'), $this->datosCompra(['entrega' => 'envio', 'tarifa_envio_id' => $tarifa->id]))
            ->assertSessionHasErrors('direccion_envio');

        $this->post(route('tienda.checkout.store'), $this->datosCompra([
            'entrega' => 'envio', 'tarifa_envio_id' => $tarifa->id, 'direccion_envio' => 'Av. Lima 123', 'distrito' => 'Lince',
        ]))->assertRedirect();

        $pedido = Pedido::firstOrFail();
        $this->assertEquals(192, $pedido->total);
        $this->assertSame('Av. Lima 123', $pedido->direccion_envio);
        $this->assertSame(1, Cupon::first()->usos);
    }

    public function test_un_invitado_no_cambia_los_datos_de_un_cliente_existente(): void
    {
        $existente = $this->crearCliente(['numero_documento' => '45678912', 'telefono' => '911111111', 'email' => 'real@example.pe']);
        $producto = $this->crearProducto([], 5);

        $this->post(route('tienda.carrito.agregar'), ['producto_id' => $producto->id]);
        $this->post(route('tienda.checkout.store'), $this->datosCompra(['telefono' => '900000000', 'email' => 'otro@example.pe']))->assertRedirect();

        $this->assertSame('911111111', $existente->fresh()->telefono);
        $this->assertSame('real@example.pe', $existente->fresh()->email);
        $this->assertSame($existente->id, Pedido::first()->cliente_id);
    }

    public function test_registro_ingreso_y_mis_pedidos(): void
    {
        $this->post(route('tienda.registrar'), [
            'nombre' => 'Luis Rojas', 'tipo_documento' => 'DNI', 'numero_documento' => '12345678',
            'email' => 'luis@example.pe', 'telefono' => '999888777', 'password' => 'secreta123', 'password_confirmation' => 'secreta123',
        ])->assertRedirect(route('tienda.cuenta'));
        $this->assertAuthenticated('cliente');
        $this->assertGuest('web'); // no entra al panel

        $producto = $this->crearProducto([], 5);
        $this->post(route('tienda.carrito.agregar'), ['producto_id' => $producto->id]);
        $this->post(route('tienda.checkout.store'), ['email' => 'luis@example.pe', 'telefono' => '999888777', 'entrega' => 'recojo', 'metodo_pago_id' => MetodoPago::activos()->value('id')])->assertRedirect();

        $codigo = Pedido::value('codigo');
        $this->get(route('tienda.cuenta'))->assertOk()->assertSee($codigo);
        $this->get('/pedido/'.$codigo)->assertOk(); // el dueño lo ve sin firma

        $this->post(route('tienda.salir'));
        $this->assertGuest('cliente');
        $this->post(route('tienda.login'), ['email' => 'luis@example.pe', 'password' => 'mala'])->assertSessionHasErrors('email');
        $this->post(route('tienda.login'), ['email' => 'luis@example.pe', 'password' => 'secreta123'])->assertRedirect(route('tienda.cuenta'));

        // El cliente no puede entrar al panel
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_no_se_puede_registrar_con_el_documento_de_otro_cliente(): void
    {
        $this->crearCliente(['numero_documento' => '12345678', 'email' => 'duena@example.pe']);

        $this->post(route('tienda.registrar'), [
            'nombre' => 'Intruso', 'tipo_documento' => 'DNI', 'numero_documento' => '12345678',
            'email' => 'intruso@example.pe', 'telefono' => '999', 'password' => 'secreta123', 'password_confirmation' => 'secreta123',
        ])->assertSessionHasErrors('email');
        $this->assertGuest('cliente');
        $this->assertNull(Cliente::where('numero_documento', '12345678')->value('password'));
    }

    public function test_seguimiento_con_codigo_y_documento(): void
    {
        $cliente = $this->crearCliente(['numero_documento' => '87654321']);
        $producto = $this->crearProducto([], 5);
        $pedido = app(GestorPedidos::class)->crear(['cliente_id' => $cliente->id, 'items' => [['producto_id' => $producto->id, 'cantidad' => 1]]]);

        $this->post(route('tienda.seguimiento.buscar'), ['codigo' => $pedido->codigo, 'numero_documento' => '00000000'])->assertSessionHas('error');
        $r = $this->post(route('tienda.seguimiento.buscar'), ['codigo' => strtolower($pedido->codigo), 'numero_documento' => '87654321']);
        $this->get($r->headers->get('Location'))->assertOk()->assertSee($pedido->codigo);
    }

    public function test_tienda_cerrada_muestra_aviso_y_el_panel_sigue_funcionando(): void
    {
        Configuracion::guardar(['tienda-online.activa' => '0']);
        Configuracion::limpiarCache();

        $this->get('/')->assertStatus(503)->assertSee('no está disponible');
        $this->comoAdmin();
        $this->get('/')->assertOk()->assertSee('Ir al panel');  // el administrador la puede revisar y volver al panel
        $this->get('/admin')->assertOk();
    }

    public function test_enlace_firmado_de_otro_pedido_no_sirve(): void
    {
        $cliente = $this->crearCliente();
        $producto = $this->crearProducto([], 5);
        $gestor = app(GestorPedidos::class);
        $a = $gestor->crear(['cliente_id' => $cliente->id, 'items' => [['producto_id' => $producto->id, 'cantidad' => 1]]]);
        $b = $gestor->crear(['cliente_id' => $cliente->id, 'items' => [['producto_id' => $producto->id, 'cantidad' => 1]]]);

        $firmadoA = URL::signedRoute('tienda.pedido', ['codigo' => $a->codigo]);
        $this->get(str_replace($a->codigo, $b->codigo, $firmadoA))->assertRedirect(route('tienda.seguimiento'));
    }
}
