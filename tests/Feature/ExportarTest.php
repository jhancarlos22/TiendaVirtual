<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreaDatos;
use Tests\TestCase;

class ExportarTest extends TestCase
{
    use CreaDatos, RefreshDatabase;

    public function test_exporta_productos_con_los_filtros_del_listado(): void
    {
        $this->comoAdmin();
        $this->crearProducto(['nombre' => 'Polo básico', 'sku' => 'POL-001', 'precio' => 39.9]);
        $this->crearProducto(['nombre' => '=Taza', 'sku' => 'TAZ-001']);

        $respuesta = $this->get(route('admin.productos.exportar', ['buscar' => 'POL']));
        $respuesta->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $csv = $respuesta->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);              // Excel reconoce las tildes
        $this->assertStringContainsString('SKU;Producto;Categoría', $csv);
        $this->assertStringContainsString('POL-001;"Polo básico"', $csv);
        $this->assertStringContainsString(';39,9;', $csv);                 // coma decimal
        $this->assertStringNotContainsString('TAZ-001', $csv);            // respeta el filtro

        // Un texto que empieza con "=" no se interpreta como fórmula
        $this->assertStringContainsString("'=Taza", $this->get(route('admin.productos.exportar'))->streamedContent());
    }

    public function test_exporta_clientes_y_pedidos(): void
    {
        $this->comoAdmin();
        $this->crearCliente(['nombre' => 'Rosa Flores']);

        $clientes = $this->get(route('admin.clientes.exportar'))->assertOk()->streamedContent();
        $this->assertStringContainsString('Rosa Flores', $clientes);

        $pedidos = $this->get(route('admin.pedidos.exportar'))->assertOk()->streamedContent();
        $this->assertStringContainsString('Código;Fecha;Cliente', $pedidos);
    }

    public function test_sin_permiso_no_se_exporta(): void
    {
        $this->actingAs($this->usuarioConRol('ALMACENERO'));
        $this->get(route('admin.clientes.exportar'))->assertForbidden();
    }
}
