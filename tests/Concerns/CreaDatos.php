<?php

namespace Tests\Concerns;

use App\Models\Categoria;
use App\Models\Cliente;
use App\Models\Producto;
use App\Services\Inventario;
use Illuminate\Support\Str;

trait CreaDatos
{
    protected function crearProducto(array $datos = [], int $stock = 10): Producto
    {
        $categoria = Categoria::firstOrCreate(['slug' => 'general'], ['nombre' => 'General']);
        $nombre = $datos['nombre'] ?? 'Producto '.Str::random(5);
        $producto = Producto::create(array_merge([
            'categoria_id' => $categoria->id,
            'sku' => 'T-'.Str::upper(Str::random(6)),
            'nombre' => $nombre,
            'slug' => Str::slug($nombre).'-'.Str::lower(Str::random(4)),
            'precio' => 100,
            'stock' => 0,
            'stock_minimo' => 2,
        ], $datos));
        if ($stock) {
            app(Inventario::class)->mover($producto, null, $stock, 'entrada', 'Stock inicial');
        }

        return $producto->fresh();
    }

    protected function crearCliente(array $datos = []): Cliente
    {
        return Cliente::create(array_merge([
            'tipo_documento' => 'DNI', 'numero_documento' => (string) random_int(10000000, 99999999),
            'nombre' => 'Cliente Prueba', 'email' => 'cliente'.Str::random(4).'@example.pe',
        ], $datos));
    }
}
