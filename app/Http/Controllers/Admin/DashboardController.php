<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Models\Devolucion;
use App\Models\EstadoPedido;
use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\Producto;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke()
    {
        // Sin permiso de Dashboard: se lleva al primer módulo que sí tenga asignado
        if (! auth()->user()->can('modulo.dashboard')) {
            foreach (['reportes' => 'admin.reportes.index', 'productos' => 'admin.productos.index', 'pedidos' => 'admin.pedidos.index', 'clientes' => 'admin.clientes.index',
                'pagos' => 'admin.pagos.transacciones.index', 'envios' => 'admin.envios.zonas.index', 'promociones' => 'admin.promociones.cupones.index',
                'usuarios' => 'admin.usuarios.index', 'configuracion' => 'admin.configuracion.index'] as $modulo => $ruta) {
                if (auth()->user()->can("modulo.{$modulo}")) {
                    return redirect()->route($ruta);
                }
            }

            return view('admin.sin-acceso');
        }

        $validos = fn ($q) => $q->whereHas('estado', fn ($e) => $e->where('devuelve_stock', false));
        $mes = Pedido::where($validos)->where('created_at', '>=', now()->startOfMonth());

        // Mismo tramo del mes anterior (del día 1 a la fecha de hoy) para comparar
        $ventasMes = (float) (clone $mes)->sum('total');
        $pedidosMes = (clone $mes)->count();
        $ventasAnterior = (float) Pedido::where($validos)
            ->whereBetween('created_at', [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()])->sum('total');

        // Ventas de los últimos 14 días para el gráfico
        $dias = collect(range(13, 0))->map(fn ($i) => now()->subDays($i)->toDateString());
        $ventasDia = Pedido::where($validos)->where('created_at', '>=', now()->subDays(13)->startOfDay())
            ->selectRaw('DATE(created_at) as dia, SUM(total) as total')->groupBy('dia')->pluck('total', 'dia');

        return view('admin.dashboard', [
            'kpis' => [
                'ventas_mes' => $ventasMes,
                'pedidos_mes' => $pedidosMes,
                'ticket_promedio' => $pedidosMes ? $ventasMes / $pedidosMes : 0,
                'variacion' => $ventasAnterior > 0 ? round(($ventasMes - $ventasAnterior) / $ventasAnterior * 100, 1) : null,
                'clientes_nuevos' => Cliente::where('created_at', '>=', now()->startOfMonth())->count(),
                'clientes' => Cliente::count(),
                'stock_bajo' => Producto::stockBajo()->where('activo', true)->count(),
                'reclamos' => Devolucion::whereIn('estado', ['abierto', 'en_proceso'])->count(),
                'por_atender' => Pedido::where('estado_pedido_id', EstadoPedido::inicial()?->id)->count(),
            ],
            'grafico' => [
                'dias' => $dias->map(fn ($d) => Carbon::parse($d)->format('d/m'))->all(),
                'ventas' => $dias->map(fn ($d) => round((float) ($ventasDia[$d] ?? 0), 2))->all(),
            ],
            'ultimos' => Pedido::with(['cliente', 'estado'])->latest()->limit(8)->get(),
            'masVendidos' => PedidoItem::query()
                ->whereHas('pedido', $validos)
                ->whereNotNull('producto_id')
                ->select('producto_id', DB::raw('SUM(cantidad) as unidades'), DB::raw('SUM(subtotal) as importe'))
                ->groupBy('producto_id')->orderByDesc('unidades')->limit(5)->with('producto')->get(),
            'stockBajo' => Producto::stockBajo()->where('activo', true)->orderBy('stock')->limit(5)->get(),
            'porEstado' => EstadoPedido::withCount('pedidos')->orderBy('orden')->get(),
        ]);
    }
}
