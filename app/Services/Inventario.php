<?php

namespace App\Services;

use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\ProductoVariante;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Toda entrada o salida de stock pasa por aquí y queda registrada en el kárdex
 * (movimientos_inventario). Si el producto tiene variantes, el stock del
 * producto es la suma del stock de sus variantes.
 */
class Inventario
{
    /**
     * @param  int  $cantidad  positivo = entra, negativo = sale
     *
     * @throws RuntimeException si no hay stock suficiente
     */
    public function mover(Producto $producto, ?ProductoVariante $variante, int $cantidad, string $tipo, string $motivo, ?string $referencia = null): MovimientoInventario
    {
        return DB::transaction(function () use ($producto, $variante, $cantidad, $tipo, $motivo, $referencia) {
            $objetivo = $variante ?? $producto;
            $clase = $objetivo::class;

            // Descuento atómico: solo se actualiza si alcanza el stock (evita sobreventa)
            $afectados = $clase::whereKey($objetivo->id)
                ->when($cantidad < 0, fn ($q) => $q->where('stock', '>=', -$cantidad))
                ->update(['stock' => DB::raw('stock + '.$cantidad)]);
            if (! $afectados) {
                $nombre = $producto->nombre.($variante ? ' ('.$variante->nombre.')' : '');
                throw new RuntimeException("Stock insuficiente de «{$nombre}». Disponible: {$objetivo->fresh()->stock}.");
            }

            if ($variante) {
                $producto->update(['stock' => (int) $producto->variantes()->sum('stock')]);
            }
            $stock = (int) $objetivo->fresh()->stock;

            return MovimientoInventario::create([
                'producto_id' => $producto->id,
                'producto_variante_id' => $variante?->id,
                'user_id' => auth()->id(),
                'tipo' => $tipo,
                'cantidad' => $cantidad,
                'stock_resultante' => $stock,
                'motivo' => $motivo,
                'referencia' => $referencia,
            ]);
        });
    }

    /** Ajuste a un stock exacto (conteo físico). */
    public function fijar(Producto $producto, ?ProductoVariante $variante, int $nuevoStock, string $motivo): ?MovimientoInventario
    {
        $actual = (int) ($variante ?? $producto)->fresh()->stock;
        $diferencia = $nuevoStock - $actual;

        return $diferencia === 0 ? null : $this->mover($producto, $variante, $diferencia, 'ajuste', $motivo);
    }
}
