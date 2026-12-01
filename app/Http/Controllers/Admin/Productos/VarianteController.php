<?php

namespace App\Http\Controllers\Admin\Productos;

use App\Http\Controllers\Controller;
use App\Models\AtributoValor;
use App\Models\PedidoItem;
use App\Models\Producto;
use App\Models\ProductoVariante;
use App\Services\Inventario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Variantes de un producto (combinaciones de atributos: talla, color...). */
class VarianteController extends Controller
{
    /** Crea todas las combinaciones de los valores elegidos (sin repetir las que ya existen). */
    public function generar(Request $request, Producto $producto)
    {
        $request->validate(['valores' => 'required|array|min:1', 'valores.*' => 'exists:atributo_valores,id'], [], ['valores' => 'valores de atributos']);

        // Agrupa por atributo y arma el producto cartesiano
        $grupos = AtributoValor::whereIn('id', $request->valores)->get()->groupBy('atributo_id')->map->pluck('id')->values();
        $combinaciones = [[]];
        foreach ($grupos as $ids) {
            $nuevas = [];
            foreach ($combinaciones as $c) {
                foreach ($ids as $id) {
                    $nuevas[] = [...$c, $id];
                }
            }
            $combinaciones = $nuevas;
        }

        $existentes = $producto->variantes()->with('valores')->get()
            ->map(fn ($v) => $v->valores->pluck('id')->sort()->values()->all());
        $primeraVez = $existentes->isEmpty();

        $creadas = 0;
        DB::transaction(function () use ($producto, $combinaciones, $existentes, &$creadas) {
            foreach ($combinaciones as $ids) {
                sort($ids);
                if ($existentes->contains($ids)) {
                    continue;
                }
                $etiquetas = AtributoValor::whereIn('id', $ids)->pluck('valor')->map(fn ($v) => Str::upper(Str::slug($v, '')))->implode('-');
                $sku = $producto->sku.'-'.$etiquetas;
                $i = 2;
                while (ProductoVariante::where('sku', $sku)->exists()) {
                    $sku = $producto->sku.'-'.$etiquetas.'-'.$i++;
                }
                $producto->variantes()->create(['sku' => $sku, 'stock' => 0])->valores()->attach($ids);
                $creadas++;
            }
        });

        $mensaje = "{$creadas} variante(s) creada(s).";
        if ($primeraVez && $producto->stock > 0 && $creadas > 0) {
            // El stock pasa a manejarse por variante: se deja en 0 hasta registrar el stock de cada una
            app(Inventario::class)->fijar($producto, null, 0, 'El stock pasa a controlarse por variantes');
            $mensaje .= ' El stock ahora se controla por variante: ingrésalo en cada una.';
        }

        return back()->with('success', $mensaje);
    }

    public function update(Request $request, ProductoVariante $variante, Inventario $inventario)
    {
        $data = $request->validate([
            'sku' => ['required', 'string', 'max:50', Rule::unique('producto_variantes', 'sku')->ignore($variante->id)],
            'precio' => 'nullable|numeric|min:0',
            'stock' => 'required|integer|min:0',
        ]);
        $variante->update([
            'sku' => Str::upper($data['sku']),
            'precio' => $data['precio'],
            'activo' => $request->boolean('activo'),
        ]);
        $inventario->fijar($variante->producto, $variante, (int) $data['stock'], 'Ajuste desde la variante');

        return back()->with('success', 'Variante '.$variante->sku.' actualizada.');
    }

    public function destroy(ProductoVariante $variante, Inventario $inventario)
    {
        if (PedidoItem::where('producto_variante_id', $variante->id)->exists()) {
            $variante->update(['activo' => false]);

            return back()->with('success', 'La variante tiene ventas, así que se desactivó.');
        }
        $producto = $variante->producto;
        if ($variante->stock > 0) {
            $inventario->fijar($producto, $variante, 0, 'Variante eliminada');
        }
        $variante->delete();
        $producto->update(['stock' => (int) $producto->variantes()->sum('stock')]);

        return back()->with('success', 'Variante eliminada.');
    }
}
