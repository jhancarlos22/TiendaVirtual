<?php

namespace App\Http\Controllers\Admin\Configuracion;

use App\Http\Controllers\Controller;
use App\Models\Pedido;
use App\Models\User;
use App\Support\Ajustes;
use Illuminate\Http\Request;

/** Configuración > Comisiones: % del vendedor y reporte por usuario. */
class ComisionController extends Controller
{
    public function index(Request $request)
    {
        $desde = $request->input('desde', now()->startOfMonth()->toDateString());
        $hasta = $request->input('hasta', now()->toDateString());
        $porcentaje = (float) Ajustes::get('comisiones.porcentaje');
        $base = Ajustes::get('comisiones.base') === 'total' ? 'total' : 'subtotal';

        $ventas = Pedido::whereNotNull('user_id')
            ->whereHas('estado', fn ($q) => $q->where('devuelve_stock', false))
            ->whereDate('created_at', '>=', $desde)->whereDate('created_at', '<=', $hasta)
            ->selectRaw("user_id, COUNT(*) as pedidos, SUM({$base}) as base")
            ->groupBy('user_id')->get()->keyBy('user_id');

        $vendedores = User::whereIn('id', $ventas->keys())->orderBy('name')->get()->map(function ($u) use ($ventas, $porcentaje) {
            $u->pedidos = (int) $ventas[$u->id]->pedidos;
            $u->base_ventas = round((float) $ventas[$u->id]->base, 2);
            $u->comision = round($u->base_ventas * $porcentaje / 100, 2);

            return $u;
        });

        return view('admin.configuracion.comisiones', [
            'def' => Ajustes::grupo('comisiones'),
            'valores' => Ajustes::valores('comisiones'),
            'vendedores' => $vendedores,
            'desde' => $desde,
            'hasta' => $hasta,
        ]);
    }
}
