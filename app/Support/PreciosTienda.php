<?php

namespace App\Support;

use App\Models\Descuento;
use App\Models\Producto;
use Illuminate\Support\Collection;

/**
 * Precios para los listados de la tienda pública.
 *
 * Hace lo mismo que Producto::precioFinal(), pero carga los descuentos vigentes
 * una sola vez por petición (un catálogo con 24 productos no hace 24 consultas).
 * Al cobrar, GestorPedidos vuelve a calcular con Producto::precioFinal().
 */
class PreciosTienda
{
    private ?Collection $vigentes = null;

    public function descuento(Producto $producto, ?float $base = null): ?Descuento
    {
        $this->vigentes ??= Descuento::vigentes()->get();
        $precio = $base ?? (float) $producto->precio;

        return $this->vigentes
            ->filter(fn (Descuento $d) => $d->aplica_a === 'todos'
                || ($d->aplica_a === 'categoria' && (int) $d->categoria_id === (int) $producto->categoria_id)
                || ($d->aplica_a === 'producto' && (int) $d->producto_id === (int) $producto->id))
            ->sortByDesc(fn (Descuento $d) => $d->ahorro($precio))
            ->first();
    }

    public function precio(Producto $producto, ?float $base = null): float
    {
        $precio = $base ?? (float) $producto->precio;
        $descuento = $this->descuento($producto, $precio);

        return $descuento ? round(max(0, $precio - $descuento->ahorro($precio)), 2) : $precio;
    }

    /** Porcentaje de ahorro redondeado para la etiqueta "-15%". */
    public function porcentaje(Producto $producto): ?int
    {
        $antes = (float) $producto->precio;
        $ahora = $this->precio($producto);

        return $antes > 0 && $ahora < $antes ? (int) round(($antes - $ahora) / $antes * 100) : null;
    }
}
