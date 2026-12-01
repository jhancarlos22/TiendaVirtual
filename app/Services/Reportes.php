<?php

namespace App\Services;

use App\Models\Producto;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Cálculos de los reportes de ventas y utilidad.
 *
 * Reglas:
 * - Se cuentan los pedidos del periodo cuyo estado NO devuelve stock (se excluyen cancelados/anulados).
 * - Ventas = total cobrado al cliente (productos − descuentos + envío).
 * - Utilidad bruta = productos − descuentos − costo de lo vendido (el envío no se cuenta como ganancia).
 * - El costo es el precio de compra guardado en cada línea al momento de la venta.
 * - En los reportes por producto/categoría la utilidad es antes de cupones (el cupón es del pedido completo).
 */
class Reportes
{
    public function __construct(private Carbon $desde, private Carbon $hasta) {}

    public static function periodo(?string $desde, ?string $hasta): self
    {
        $d = $desde ? Carbon::parse($desde)->startOfDay() : now()->startOfMonth();
        $h = $hasta ? Carbon::parse($hasta)->endOfDay() : now()->endOfDay();
        if ($d->gt($h)) {
            [$d, $h] = [$h->copy()->startOfDay(), $d->copy()->endOfDay()];
        }

        return new self($d, $h);
    }

    public function desde(): Carbon
    {
        return $this->desde;
    }

    public function hasta(): Carbon
    {
        return $this->hasta;
    }

    /** Mismo número de días inmediatamente antes, para comparar. */
    public function anterior(): self
    {
        $dias = $this->desde->diffInDays($this->hasta->copy()->startOfDay()) + 1;

        return new self($this->desde->copy()->subDays($dias), $this->desde->copy()->subSecond());
    }

    /** Pedidos válidos del periodo (query base). */
    private function pedidos(): Builder
    {
        return DB::table('pedidos')
            ->join('estados_pedido', 'estados_pedido.id', '=', 'pedidos.estado_pedido_id')
            ->where('estados_pedido.devuelve_stock', false)
            ->whereBetween('pedidos.created_at', [$this->desde, $this->hasta]);
    }

    /** Líneas vendidas en pedidos válidos del periodo. */
    private function items(): Builder
    {
        return $this->pedidos()->join('pedido_items', 'pedido_items.pedido_id', '=', 'pedidos.id');
    }

    public function resumen(): array
    {
        $p = $this->pedidos()->selectRaw('COUNT(*) as pedidos, COALESCE(SUM(pedidos.total),0) as ventas, COALESCE(SUM(pedidos.subtotal),0) as productos,
            COALESCE(SUM(pedidos.descuento),0) as descuentos, COALESCE(SUM(pedidos.envio),0) as envios, COUNT(DISTINCT pedidos.cliente_id) as clientes')->first();
        $i = $this->items()->selectRaw('COALESCE(SUM(pedido_items.cantidad),0) as unidades, COALESCE(SUM(pedido_items.costo * pedido_items.cantidad),0) as costo')->first();

        $netas = (float) $p->productos - (float) $p->descuentos;
        $utilidad = $netas - (float) $i->costo;
        $cancelados = DB::table('pedidos')->join('estados_pedido', 'estados_pedido.id', '=', 'pedidos.estado_pedido_id')
            ->where('estados_pedido.devuelve_stock', true)->whereBetween('pedidos.created_at', [$this->desde, $this->hasta])
            ->selectRaw('COUNT(*) as n, COALESCE(SUM(pedidos.total),0) as monto')->first();

        return [
            'ventas' => round((float) $p->ventas, 2),
            'pedidos' => (int) $p->pedidos,
            'clientes' => (int) $p->clientes,
            'ticket' => $p->pedidos ? round($p->ventas / $p->pedidos, 2) : 0,
            'unidades' => (int) $i->unidades,
            'productos' => round((float) $p->productos, 2),
            'descuentos' => round((float) $p->descuentos, 2),
            'envios' => round((float) $p->envios, 2),
            'costo' => round((float) $i->costo, 2),
            'utilidad' => round($utilidad, 2),
            'margen' => $netas > 0 ? round($utilidad / $netas * 100, 1) : null,
            'cancelados' => (int) $cancelados->n,
            'monto_cancelado' => round((float) $cancelados->monto, 2),
        ];
    }

    /** Ventas y utilidad por día (o por mes si el periodo pasa de 92 días). */
    public function serie(): array
    {
        $porMes = $this->desde->diffInDays($this->hasta) > 92;
        $formato = $porMes ? '%Y-%m' : '%Y-%m-%d';
        $clave = $this->formatoFecha('pedidos.created_at', $formato);

        $ventas = $this->pedidos()->selectRaw("{$clave} as k, SUM(pedidos.total) as ventas, SUM(pedidos.subtotal - pedidos.descuento) as netas, COUNT(*) as pedidos")
            ->groupBy('k')->get()->keyBy('k');
        $costos = $this->items()->selectRaw("{$clave} as k, SUM(pedido_items.costo * pedido_items.cantidad) as costo")
            ->groupBy('k')->pluck('costo', 'k');

        $filas = [];
        $cursor = $this->desde->copy()->startOfDay();
        while ($cursor->lte($this->hasta)) {
            $k = $cursor->format($porMes ? 'Y-m' : 'Y-m-d');
            if (! isset($filas[$k])) {
                $v = $ventas[$k] ?? null;
                $filas[$k] = [
                    'etiqueta' => $porMes ? ucfirst($cursor->translatedFormat('M Y')) : $cursor->format('d/m'),
                    'fecha' => $k,
                    'pedidos' => (int) ($v->pedidos ?? 0),
                    'ventas' => round((float) ($v->ventas ?? 0), 2),
                    'utilidad' => round((float) ($v->netas ?? 0) - (float) ($costos[$k] ?? 0), 2),
                ];
            }
            $porMes ? $cursor->addMonthNoOverflow()->startOfMonth() : $cursor->addDay();
        }

        return ['por_mes' => $porMes, 'filas' => array_values($filas)];
    }

    public function porProducto(?int $limite = null): Collection
    {
        return $this->items()
            ->leftJoin('productos', 'productos.id', '=', 'pedido_items.producto_id')
            ->leftJoin('categorias', 'categorias.id', '=', 'productos.categoria_id')
            ->selectRaw('pedido_items.producto_id, COALESCE(productos.nombre, MAX(pedido_items.descripcion)) as nombre, productos.sku, categorias.nombre as categoria,
                SUM(pedido_items.cantidad) as unidades, SUM(pedido_items.subtotal) as ventas, SUM(pedido_items.costo * pedido_items.cantidad) as costo,
                COUNT(DISTINCT pedidos.id) as pedidos')
            ->groupBy('pedido_items.producto_id', 'productos.nombre', 'productos.sku', 'categorias.nombre')
            ->orderByDesc('ventas')
            ->when($limite, fn ($q) => $q->limit($limite))
            ->get()->map(fn ($r) => $this->conUtilidad($r));
    }

    public function porCategoria(): Collection
    {
        return $this->items()
            ->leftJoin('productos', 'productos.id', '=', 'pedido_items.producto_id')
            ->leftJoin('categorias', 'categorias.id', '=', 'productos.categoria_id')
            ->selectRaw("COALESCE(categorias.nombre, 'Sin categoría') as nombre, SUM(pedido_items.cantidad) as unidades,
                SUM(pedido_items.subtotal) as ventas, SUM(pedido_items.costo * pedido_items.cantidad) as costo")
            ->groupBy('categorias.nombre')->orderByDesc('ventas')
            ->get()->map(fn ($r) => $this->conUtilidad($r));
    }

    /** Agrupa pedidos por vendedor, plataforma o método de pago. */
    public function porPedido(string $agrupar): Collection
    {
        [$tabla, $columna, $campo, $vacio] = match ($agrupar) {
            'vendedor' => ['users', 'user_id', 'name', 'Tienda web / sin vendedor'],
            'plataforma' => ['plataformas', 'plataforma_id', 'nombre', 'Sin plataforma'],
            'metodo' => ['metodos_pago', 'metodo_pago_id', 'nombre', 'Sin método'],
        };

        return $this->pedidos()
            ->leftJoin("{$tabla} as g", 'g.id', '=', "pedidos.{$columna}")
            ->selectRaw("COALESCE(g.{$campo}, ?) as nombre, COUNT(*) as pedidos, SUM(pedidos.total) as ventas", [$vacio])
            ->groupBy("g.{$campo}")->orderByDesc('ventas')
            ->get()->map(function ($r) {
                $r->ventas = round((float) $r->ventas, 2);
                $r->ticket = $r->pedidos ? round($r->ventas / $r->pedidos, 2) : 0;

                return $r;
            });
    }

    public function mejoresClientes(int $limite = 10): Collection
    {
        return $this->pedidos()
            ->join('clientes', 'clientes.id', '=', 'pedidos.cliente_id')
            ->selectRaw('clientes.id, clientes.nombre, clientes.tipo_documento, clientes.numero_documento, COUNT(*) as pedidos, SUM(pedidos.total) as ventas, MAX(pedidos.created_at) as ultima')
            ->groupBy('clientes.id', 'clientes.nombre', 'clientes.tipo_documento', 'clientes.numero_documento')
            ->orderByDesc('ventas')->limit($limite)->get();
    }

    /** Productos activos sin ventas en el periodo, con el dinero que tienen inmovilizado en stock. */
    public function sinVentas(?int $limite = null)
    {
        $vendidos = $this->items()->whereNotNull('pedido_items.producto_id')->distinct()->pluck('pedido_items.producto_id');

        return Producto::with('categoria')->where('activo', true)->whereNotIn('id', $vendidos)
            ->selectRaw('productos.*, (stock * precio_compra) as inmovilizado')
            ->orderByDesc('inmovilizado')->orderBy('nombre')
            ->when($limite, fn ($q) => $q->limit($limite))
            ->get();
    }

    private function conUtilidad(object $r): object
    {
        $r->unidades = (int) $r->unidades;
        $r->ventas = round((float) $r->ventas, 2);
        $r->costo = round((float) $r->costo, 2);
        $r->utilidad = round($r->ventas - $r->costo, 2);
        $r->margen = $r->ventas > 0 ? round($r->utilidad / $r->ventas * 100, 1) : null;

        return $r;
    }

    /** Agrupar por fecha en SQLite y MySQL/MariaDB. */
    private function formatoFecha(string $columna, string $formato): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('{$formato}', {$columna})"
            : "DATE_FORMAT({$columna}, '{$formato}')";
    }
}
