<?php

namespace App\Support;

use App\Models\Producto;
use App\Models\ProductoVariante;
use App\Services\GestorPedidos;
use RuntimeException;

/**
 * Carrito de la tienda pública, guardado en la sesión.
 *
 *   session('carrito') = ['12:0' => ['producto_id' => 12, 'producto_variante_id' => null, 'cantidad' => 2], ...]
 *   session('carrito_cupon') = 'VERANO10'
 *
 * Los totales siempre se calculan con GestorPedidos::cotizar() (mismas reglas que el panel).
 */
class Carrito
{
    private const CLAVE = 'carrito';

    private const CUPON = 'carrito_cupon';

    public const MAXIMO_POR_LINEA = 99;

    /** Líneas guardadas (sin validar). */
    public function items(): array
    {
        return session(self::CLAVE, []);
    }

    public function cantidad(): int
    {
        return (int) array_sum(array_column($this->items(), 'cantidad'));
    }

    public function vacio(): bool
    {
        return empty($this->items());
    }

    public function agregar(Producto $producto, ?ProductoVariante $variante, int $cantidad): void
    {
        $this->validarDisponible($producto, $variante);
        $items = $this->items();
        $clave = $producto->id.':'.($variante?->id ?? 0);
        $nueva = min(self::MAXIMO_POR_LINEA, ($items[$clave]['cantidad'] ?? 0) + max(1, $cantidad));
        $stock = (int) ($variante ?? $producto)->stock;
        if ($nueva > $stock) {
            throw new RuntimeException($stock > 0
                ? "Solo quedan {$stock} unidades de «{$producto->nombre}»."
                : "«{$producto->nombre}» está agotado.");
        }
        $items[$clave] = ['producto_id' => $producto->id, 'producto_variante_id' => $variante?->id, 'cantidad' => $nueva];
        session([self::CLAVE => $items]);
    }

    public function actualizar(string $clave, int $cantidad): void
    {
        $items = $this->items();
        if (! isset($items[$clave])) {
            return;
        }
        if ($cantidad < 1) {
            $this->quitar($clave);

            return;
        }
        $items[$clave]['cantidad'] = min(self::MAXIMO_POR_LINEA, $cantidad);
        session([self::CLAVE => $items]);
    }

    public function quitar(string $clave): void
    {
        $items = $this->items();
        unset($items[$clave]);
        session([self::CLAVE => $items]);
    }

    public function vaciar(): void
    {
        session()->forget([self::CLAVE, self::CUPON]);
    }

    public function cupon(): ?string
    {
        return session(self::CUPON);
    }

    public function ponerCupon(?string $codigo): void
    {
        $codigo ? session([self::CUPON => strtoupper(trim($codigo))]) : session()->forget(self::CUPON);
    }

    /**
     * Totales del carrito. Quita solas las líneas de productos que ya no se venden.
     * Si el cupón dejó de ser válido, lo retira y lo informa en 'aviso'.
     */
    public function resumen(GestorPedidos $gestor, ?int $tarifaId = null): ?array
    {
        $this->limpiar();
        if ($this->vacio()) {
            return null;
        }

        $aviso = null;
        try {
            $c = $gestor->cotizar(array_values($this->items()), $this->cupon(), $tarifaId);
        } catch (RuntimeException $e) {
            if (! $this->cupon()) {
                throw $e;
            }
            $aviso = $e->getMessage();
            $this->ponerCupon(null);
            $c = $gestor->cotizar(array_values($this->items()), null, $tarifaId);
        }

        $claves = array_keys($this->items());
        $c['lineas'] = array_map(fn ($l, $clave) => $l + ['clave' => $clave, 'stock' => (int) ($l['variante'] ?? $l['producto'])->stock], $c['lineas'], $claves);
        $c['aviso'] = $aviso;

        return $c;
    }

    /** Elimina del carrito los productos desactivados o borrados. */
    private function limpiar(): void
    {
        $items = $this->items();
        if (! $items) {
            return;
        }
        $activos = Producto::whereIn('id', array_column($items, 'producto_id'))->where('activo', true)->pluck('id')->all();
        $variantes = ProductoVariante::whereIn('id', array_filter(array_column($items, 'producto_variante_id')))->where('activo', true)->pluck('id')->all();
        $filtrados = array_filter($items, fn ($i) => in_array($i['producto_id'], $activos)
            && (empty($i['producto_variante_id']) || in_array($i['producto_variante_id'], $variantes)));
        if (count($filtrados) !== count($items)) {
            session([self::CLAVE => $filtrados]);
        }
    }

    private function validarDisponible(Producto $producto, ?ProductoVariante $variante): void
    {
        if (! $producto->activo || ($variante && (! $variante->activo || $variante->producto_id !== $producto->id))) {
            throw new RuntimeException('Este producto ya no está disponible.');
        }
        if (! $variante && $producto->tiene_variantes) {
            throw new RuntimeException('Elige una opción (talla, color...) antes de agregar al carrito.');
        }
    }

    /** Para mostrar en la cabecera sin consultar la base de datos. */
    public static function contador(): int
    {
        return app(self::class)->cantidad();
    }
}
