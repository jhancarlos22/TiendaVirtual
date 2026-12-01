<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Devolucion;
use App\Models\EstadoPedido;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Transaccion;
use App\Support\Ajustes;

/** Campana de notificaciones de la barra superior (Configuración > Notificaciones push). */
class NotificacionController extends Controller
{
    /** [clave del ajuste, permiso, texto, icono, url, total] */
    private function avisos(): array
    {
        $u = auth()->user();
        $lista = [];
        if (Ajustes::bool('notificaciones.pedidos_nuevos') && $u->can('modulo.pedidos') && ($estado = EstadoPedido::inicial())) {
            $lista[] = ['pedidos nuevos por atender', 'fas fa-shopping-cart text-primary', route('admin.pedidos.index', ['estado' => $estado->id]), Pedido::where('estado_pedido_id', $estado->id)->count()];
        }
        if (Ajustes::bool('notificaciones.stock_bajo') && $u->can('modulo.productos')) {
            $lista[] = ['productos con stock bajo', 'fas fa-box-open text-warning', route('admin.productos.inventario.index', ['filtro' => 'bajo']), Producto::stockBajo()->where('activo', true)->count()];
        }
        if (Ajustes::bool('notificaciones.reclamos') && $u->can('modulo.pedidos')) {
            $lista[] = ['devoluciones/reclamos abiertos', 'fas fa-undo text-danger', route('admin.pedidos.devoluciones.index', ['estado' => 'abierto']), Devolucion::whereIn('estado', ['abierto', 'en_proceso'])->count()];
        }
        if (Ajustes::bool('notificaciones.pagos_pendientes') && $u->can('modulo.pagos')) {
            $lista[] = ['pagos pendientes de aprobar', 'fas fa-credit-card text-info', route('admin.pagos.transacciones.index', ['estado' => 'pendiente']), Transaccion::where('estado', 'pendiente')->count()];
        }

        return array_filter($lista, fn ($a) => $a[3] > 0);
    }

    /** JSON que consulta AdminLTE cada minuto. */
    public function resumen()
    {
        $avisos = $this->avisos();
        $total = array_sum(array_column($avisos, 3));
        $html = '';
        foreach ($avisos as [$texto, $icono, $url, $n]) {
            $html .= '<a href="'.e($url).'" class="dropdown-item"><i class="'.$icono.' mr-2"></i>'.$n.' '.e($texto).'</a><div class="dropdown-divider"></div>';
        }

        return response()->json([
            'label' => $total ?: '',
            'label_color' => 'danger',
            'icon_color' => $total ? 'dark' : 'secondary',
            'dropdown' => $html ?: '<span class="dropdown-item text-muted">Sin notificaciones</span><div class="dropdown-divider"></div>',
        ]);
    }

    public function index()
    {
        return view('admin.notificaciones', ['avisos' => $this->avisos()]);
    }
}
