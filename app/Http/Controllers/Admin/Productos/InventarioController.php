<?php

namespace App\Http\Controllers\Admin\Productos;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use App\Models\Producto;
use App\Models\ProductoVariante;
use App\Services\Inventario;
use Illuminate\Http\Request;
use RuntimeException;

/** Inventario / Stock: existencias, entradas, salidas, ajustes y kárdex. */
class InventarioController extends Controller
{
    public function index(Request $request)
    {
        $productos = Producto::with(['categoria', 'variantes.valores'])
            ->when($request->buscar, fn ($q, $b) => $q->where(fn ($q) => $q->where('nombre', 'like', "%{$b}%")->orWhere('sku', 'like', "%{$b}%")))
            ->when($request->categoria, fn ($q, $c) => $q->where('categoria_id', $c))
            ->when($request->filtro === 'bajo', fn ($q) => $q->stockBajo()->where('stock', '>', 0))
            ->when($request->filtro === 'agotado', fn ($q) => $q->where('stock', '<=', 0))
            ->orderBy('nombre')->paginate(20)->withQueryString();

        return view('admin.productos.inventario', [
            'productos' => $productos,
            'categorias' => Categoria::orderBy('nombre')->pluck('nombre', 'id'),
            'listaProductos' => Producto::with('variantes.valores')->orderBy('nombre')->get(['id', 'nombre', 'stock']),
            'resumen' => [
                'total' => Producto::count(),
                'bajo' => Producto::stockBajo()->where('stock', '>', 0)->count(),
                'agotado' => Producto::where('stock', '<=', 0)->count(),
                'valor' => (float) Producto::selectRaw('SUM(stock * precio_compra) as v')->value('v'),
            ],
        ]);
    }

    public function ajustar(Request $request, Inventario $inventario)
    {
        $data = $request->validate([
            'producto_id' => 'required|exists:productos,id',
            'producto_variante_id' => 'nullable|exists:producto_variantes,id',
            'tipo' => 'required|in:entrada,salida,ajuste',
            'cantidad' => 'required|integer|min:0',
            'motivo' => 'required|string|max:150',
        ]);
        $producto = Producto::findOrFail($data['producto_id']);
        $variante = ! empty($data['producto_variante_id'])
            ? ProductoVariante::where('producto_id', $producto->id)->findOrFail($data['producto_variante_id'])
            : null;
        if (! $variante && $producto->tiene_variantes) {
            return back()->withInput()->with('error', 'Este producto tiene variantes: elige a cuál aplicar el movimiento.');
        }

        try {
            $movimiento = match ($data['tipo']) {
                'entrada' => $inventario->mover($producto, $variante, (int) $data['cantidad'], 'entrada', $data['motivo']),
                'salida' => $inventario->mover($producto, $variante, -(int) $data['cantidad'], 'salida', $data['motivo']),
                'ajuste' => $inventario->fijar($producto, $variante, (int) $data['cantidad'], $data['motivo']),
            };
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return back()->with('success', $movimiento
            ? 'Movimiento registrado. Stock actual de '.$producto->nombre.': '.$movimiento->stock_resultante.'.'
            : 'El stock ya era '.$data['cantidad'].'; no se registró ningún cambio.');
    }

    public function kardex(Request $request, Producto $producto)
    {
        $movimientos = $producto->movimientos()->with(['usuario', 'variante.valores'])
            ->when($request->desde, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->hasta, fn ($q, $h) => $q->whereDate('created_at', '<=', $h))
            ->paginate(30)->withQueryString();

        return view('admin.productos.kardex', compact('producto', 'movimientos'));
    }
}
