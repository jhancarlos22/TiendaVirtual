<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use App\Models\Pedido;
use App\Models\Producto;
use Illuminate\Http\Request;

/** API de solo lectura (Configuración > Integraciones / API). */
class ApiController extends Controller
{
    public function productos(Request $request)
    {
        $productos = Producto::with(['categoria:id,nombre', 'marca:id,nombre', 'variantes.valores'])
            ->where('activo', true)
            ->when($request->categoria, fn ($q, $c) => $q->where('categoria_id', $c))
            ->when($request->buscar, fn ($q, $b) => $q->where('nombre', 'like', "%{$b}%"))
            ->orderBy('nombre')->paginate(min(100, (int) $request->input('por_pagina', 50)));

        return $productos->through(fn (Producto $p) => [
            'id' => $p->id, 'sku' => $p->sku, 'nombre' => $p->nombre, 'descripcion' => $p->descripcion,
            'categoria' => $p->categoria?->nombre, 'marca' => $p->marca?->nombre,
            'precio' => (float) $p->precio, 'precio_final' => $p->precioFinal(), 'stock' => $p->stock,
            'imagen' => $p->imagen_url,
            'variantes' => $p->variantes->where('activo', true)->values()->map(fn ($v) => [
                'id' => $v->id, 'sku' => $v->sku, 'nombre' => $v->nombre, 'precio' => $v->precio_venta, 'stock' => $v->stock,
            ]),
        ]);
    }

    public function categorias()
    {
        return Categoria::where('activo', true)->orderBy('orden')->get(['id', 'parent_id', 'nombre', 'slug']);
    }

    public function pedido(string $codigo)
    {
        $pedido = Pedido::with(['estado', 'items', 'transportista'])->where('codigo', $codigo)->firstOrFail();

        return [
            'codigo' => $pedido->codigo, 'estado' => $pedido->estado->nombre, 'fecha' => $pedido->created_at->toIso8601String(),
            'total' => (float) $pedido->total, 'tracking' => $pedido->tracking, 'seguimiento' => $pedido->url_seguimiento,
            'items' => $pedido->items->map->only(['descripcion', 'cantidad', 'precio', 'subtotal']),
        ];
    }
}
