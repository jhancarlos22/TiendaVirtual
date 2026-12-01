<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Reportes;
use App\Support\ExportarCsv;
use Illuminate\Http\Request;

/** Reportes de ventas y utilidad (permiso modulo.reportes). */
class ReporteController extends Controller
{
    /** Atajos de periodo: clave => [desde, hasta]. */
    public static function atajos(): array
    {
        return [
            'Hoy' => [now()->toDateString(), now()->toDateString()],
            'Últimos 7 días' => [now()->subDays(6)->toDateString(), now()->toDateString()],
            'Este mes' => [now()->startOfMonth()->toDateString(), now()->toDateString()],
            'Mes anterior' => [now()->subMonthNoOverflow()->startOfMonth()->toDateString(), now()->subMonthNoOverflow()->endOfMonth()->toDateString()],
            'Últimos 90 días' => [now()->subDays(89)->toDateString(), now()->toDateString()],
            'Este año' => [now()->startOfYear()->toDateString(), now()->toDateString()],
        ];
    }

    public function index(Request $request)
    {
        $r = $this->reporte($request);
        $resumen = $r->resumen();
        $anterior = $r->anterior()->resumen();

        return view('admin.reportes.index', [
            'r' => $r,
            'resumen' => $resumen,
            'anterior' => $anterior,
            'variacion' => fn (string $k) => $anterior[$k] > 0 ? round(($resumen[$k] - $anterior[$k]) / $anterior[$k] * 100, 1) : null,
            'serie' => $r->serie(),
            'productos' => $r->porProducto(15),
            'categorias' => $r->porCategoria(),
            'vendedores' => $r->porPedido('vendedor'),
            'plataformas' => $r->porPedido('plataforma'),
            'metodos' => $r->porPedido('metodo'),
            'clientes' => $r->mejoresClientes(),
            'sinVentas' => $r->sinVentas(10),
            'totalSinVentas' => $r->sinVentas()->count(),
            'atajos' => self::atajos(),
        ]);
    }

    public function exportar(Request $request, string $reporte)
    {
        $r = $this->reporte($request);
        $sufijo = $r->desde()->format('Ymd').'-'.$r->hasta()->format('Ymd');
        $utilidad = fn ($x) => [(int) $x->unidades, $x->ventas, $x->costo, $x->utilidad, $x->margen];

        return match ($reporte) {
            'resumen' => ExportarCsv::descargar("ventas-por-dia-{$sufijo}", ['Fecha', 'Pedidos', 'Ventas', 'Utilidad bruta'],
                $r->serie()['filas'], fn ($f) => [$f['fecha'], $f['pedidos'], $f['ventas'], $f['utilidad']]),
            'productos' => ExportarCsv::descargar("ventas-por-producto-{$sufijo}", ['SKU', 'Producto', 'Categoría', 'Pedidos', 'Unidades', 'Ventas', 'Costo', 'Utilidad', 'Margen %'],
                $r->porProducto(), fn ($x) => [$x->sku, $x->nombre, $x->categoria, (int) $x->pedidos, ...$utilidad($x)]),
            'categorias' => ExportarCsv::descargar("ventas-por-categoria-{$sufijo}", ['Categoría', 'Unidades', 'Ventas', 'Costo', 'Utilidad', 'Margen %'],
                $r->porCategoria(), fn ($x) => [$x->nombre, ...$utilidad($x)]),
            'vendedores', 'plataformas', 'metodos' => ExportarCsv::descargar("ventas-por-{$reporte}-{$sufijo}", ['Nombre', 'Pedidos', 'Ventas', 'Ticket promedio'],
                $r->porPedido(['vendedores' => 'vendedor', 'plataformas' => 'plataforma', 'metodos' => 'metodo'][$reporte]),
                fn ($x) => [$x->nombre, (int) $x->pedidos, $x->ventas, $x->ticket]),
            'clientes' => ExportarCsv::descargar("mejores-clientes-{$sufijo}", ['Cliente', 'Documento', 'Pedidos', 'Total comprado', 'Última compra'],
                $r->mejoresClientes(100), fn ($x) => [$x->nombre, trim($x->tipo_documento.' '.$x->numero_documento), (int) $x->pedidos, round((float) $x->ventas, 2), $x->ultima]),
            'sin-ventas' => ExportarCsv::descargar("productos-sin-ventas-{$sufijo}", ['SKU', 'Producto', 'Categoría', 'Stock', 'Precio de compra', 'Dinero inmovilizado'],
                $r->sinVentas(), fn ($p) => [$p->sku, $p->nombre, $p->categoria?->nombre, (int) $p->stock, (float) $p->precio_compra, round((float) $p->inmovilizado, 2)]),
            default => abort(404),
        };
    }

    private function reporte(Request $request): Reportes
    {
        $request->validate(['desde' => 'nullable|date', 'hasta' => 'nullable|date']);

        return Reportes::periodo($request->desde, $request->hasta);
    }
}
