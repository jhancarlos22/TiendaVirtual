<?php

namespace Tests\Feature;

use App\Models\Configuracion;
use App\Models\EstadoPedido;
use App\Models\Pedido;
use App\Models\TareaProgramada;
use App\Providers\AppServiceProvider;
use App\Services\CopiasSeguridad;
use App\Services\GestorPedidos;
use App\Support\Ajustes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreaDatos;
use Tests\TestCase;

class ConfiguracionTest extends TestCase
{
    use CreaDatos, RefreshDatabase;

    public function test_datos_de_la_tienda_se_aplican_en_el_panel(): void
    {
        $this->comoAdmin();
        $this->put(route('admin.configuracion.ajustes.update', 'tienda'), ['nombre' => 'Bodega Piura', 'ruc' => '123'])->assertSessionHasErrors('ruc');
        $this->put(route('admin.configuracion.ajustes.update', 'tienda'), ['nombre' => 'Bodega Piura', 'ruc' => '20123456789'])->assertSessionHasNoErrors();
        Configuracion::limpiarCache();

        // Los ajustes se aplican al arrancar cada petición
        (new AppServiceProvider(app()))->boot();
        $this->get('/admin')->assertSee('<b>Bodega Piura</b>', false)->assertSee('alt="Bodega Piura"', false);
    }

    public function test_modo_mantenimiento_solo_deja_pasar_al_administrador(): void
    {
        Configuracion::guardar(['mantenimiento.activo' => '1', 'mantenimiento.mensaje' => 'Volvemos a las 5 pm']);
        $vendedor = $this->usuarioConRol('VENDEDOR');
        $this->actingAs($vendedor)->get('/admin/pedidos')->assertStatus(503)->assertSee('Volvemos a las 5 pm');

        $this->comoAdmin();
        $this->get('/admin/pedidos')->assertOk();
    }

    public function test_api_de_solo_lectura_con_token(): void
    {
        $this->sembrarBase();
        $this->crearProducto(['nombre' => 'Laptop', 'precio' => 2500]);
        $this->getJson('/api/v1/productos')->assertStatus(503);

        Configuracion::guardar(['integraciones.api_activa' => '1', 'integraciones.api_token' => str_repeat('a', 32)]);
        $this->getJson('/api/v1/productos')->assertStatus(401);
        $this->withToken(str_repeat('a', 32))->getJson('/api/v1/productos')->assertOk()->assertJsonPath('data.0.nombre', 'Laptop');
    }

    public function test_correos_y_webhook_al_registrar_y_cambiar_estado(): void
    {
        Mail::fake();
        Http::fake();
        $this->comoAdmin();
        Configuracion::guardar(['integraciones.webhook_url' => 'https://ejemplo.pe/webhook', 'integraciones.webhook_secreto' => 'secreto']);
        $pedido = app(GestorPedidos::class)->crear(['cliente_id' => $this->crearCliente(['email' => 'ana@example.pe'])->id, 'items' => [['producto_id' => $this->crearProducto()->id, 'cantidad' => 1]]]);
        app(GestorPedidos::class)->cambiarEstado($pedido, EstadoPedido::where('slug', 'pagado')->first());

        Http::assertSentCount(2);
        Http::assertSent(fn ($r) => $r->hasHeader('X-Firma', hash_hmac('sha256', $r->body(), 'secreto')) && $r['evento'] === 'pedido.creado');
    }

    public function test_facturacion_valida_series(): void
    {
        $this->comoAdmin();
        $this->put(route('admin.configuracion.ajustes.update', 'facturacion'), [
            'tipo_defecto' => 'factura', 'igv' => 18, 'serie_boleta' => 'f001', 'correlativo_boleta' => 0,
            'serie_factura' => 'F002', 'correlativo_factura' => 10, 'serie_nota' => 'NV01', 'correlativo_nota' => 0,
        ])->assertSessionHasErrors('serie_boleta');
    }

    public function test_tareas_programadas_y_copias_de_seguridad(): void
    {
        $this->comoAdmin();
        $producto = $this->crearProducto([], 5);
        $pedido = app(GestorPedidos::class)->crear(['cliente_id' => $this->crearCliente()->id, 'items' => [['producto_id' => $producto->id, 'cantidad' => 2]]]);
        $pedido->forceFill(['created_at' => now()->subDays(5)])->save();

        $tarea = TareaProgramada::where('accion', 'cancelar_pedidos_sin_pago')->firstOrFail();
        $this->post(route('admin.configuracion.tareas.ejecutar', $tarea))->assertSessionHas('success');
        $this->assertSame('cancelado', Pedido::first()->estado->slug);
        $this->assertSame(5, $producto->fresh()->stock);

        $diaria = new TareaProgramada(['activo' => true, 'frecuencia' => 'diaria', 'hora' => '03:00']);
        $this->assertTrue($diaria->debeEjecutarse(now()->setTime(4, 0)));
        $diaria->ultima_ejecucion = now()->setTime(3, 1);
        $this->assertFalse($diaria->debeEjecutarse(now()->setTime(10, 0)));
        $this->artisan('tareas:ejecutar')->assertSuccessful();

        // Copias (en pruebas la BD está en memoria, así que se exporta como .sql)
        $this->post(route('admin.configuracion.backups.store'))->assertSessionHas('success');
        $copia = app(CopiasSeguridad::class)->listar()[0]['nombre'];
        $this->get(route('admin.configuracion.backups.descargar', $copia))->assertOk()->assertDownload($copia);
        $this->get(route('admin.configuracion.backups.descargar', '..%2F.env'))->assertNotFound();
        $this->delete(route('admin.configuracion.backups.destroy', $copia));
        $this->assertEmpty(app(CopiasSeguridad::class)->listar());
    }

    public function test_notificaciones_de_la_campana(): void
    {
        $this->comoAdmin();
        $this->crearProducto(['stock_minimo' => 5], 2);
        $this->getJson(route('admin.notificaciones'))->assertOk()->assertJsonPath('label', 1);

        Configuracion::guardar(['notificaciones.stock_bajo' => '0']);
        $this->getJson(route('admin.notificaciones'))->assertJsonPath('label', '');
    }

    public function test_comisiones_por_vendedor(): void
    {
        $vendedor = $this->usuarioConRol('VENDEDOR');
        $this->actingAs($vendedor);
        app(GestorPedidos::class)->crear(['cliente_id' => $this->crearCliente()->id, 'items' => [['producto_id' => $this->crearProducto(['precio' => 200])->id, 'cantidad' => 1]]]);

        $this->comoAdmin();
        Configuracion::guardar(['comisiones.porcentaje' => '5']);
        $this->get(route('admin.configuracion.comisiones'))->assertOk()->assertSee($vendedor->name)->assertSee('S/ 10.00');
    }

    protected function tearDown(): void
    {
        foreach (app(CopiasSeguridad::class)->listar() as $c) {
            app(CopiasSeguridad::class)->eliminar($c['nombre']);
        }
        parent::tearDown();
    }
}
