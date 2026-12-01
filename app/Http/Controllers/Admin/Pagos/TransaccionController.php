<?php

namespace App\Http\Controllers\Admin\Pagos;

use App\Http\Controllers\Controller;
use App\Models\MetodoPago;
use App\Models\Pedido;
use App\Models\Transaccion;
use App\Services\GestorPedidos;
use Illuminate\Http\Request;

/** Pagos > Transacciones: cobros y reembolsos de los pedidos. */
class TransaccionController extends Controller
{
    public function index(Request $request)
    {
        $filtrar = fn ($q) => $q
            ->when($request->estado, fn ($q, $e) => $q->where('estado', $e))
            ->when($request->tipo, fn ($q, $t) => $q->where('tipo', $t))
            ->when($request->metodo, fn ($q, $m) => $q->where('metodo_pago_id', $m))
            ->when($request->desde, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->hasta, fn ($q, $h) => $q->whereDate('created_at', '<=', $h))
            ->when($request->buscar, fn ($q, $b) => $q->where(fn ($q) => $q->where('referencia', 'like', "%{$b}%")
                ->orWhereHas('pedido', fn ($p) => $p->where('codigo', 'like', "%{$b}%"))));

        $aprobadas = $filtrar(Transaccion::query())->where('estado', 'aprobada');

        return view('admin.pagos.transacciones', [
            'transacciones' => $filtrar(Transaccion::with(['pedido.cliente', 'metodoPago', 'pasarela', 'usuario']))->latest()->paginate(25)->withQueryString(),
            'metodos' => MetodoPago::orderBy('nombre')->pluck('nombre', 'id'),
            'totales' => [
                'cobrado' => (float) (clone $aprobadas)->where('tipo', 'cobro')->sum('monto'),
                'reembolsado' => (float) (clone $aprobadas)->where('tipo', 'reembolso')->sum('monto'),
                'comisiones' => (float) (clone $aprobadas)->sum('comision'),
                'pendientes' => $filtrar(Transaccion::query())->where('estado', 'pendiente')->count(),
            ],
        ]);
    }

    public function store(Request $request, GestorPedidos $gestor)
    {
        $data = $request->validate([
            'pedido_id' => 'required|exists:pedidos,id',
            'tipo' => 'required|in:cobro,reembolso',
            'monto' => 'required|numeric|min:0.01',
            'metodo_pago_id' => 'nullable|exists:metodos_pago,id',
            'estado' => 'required|in:aprobada,pendiente',
            'referencia' => 'nullable|string|max:100',
            'notas' => 'nullable|string|max:255',
        ]);
        $pedido = Pedido::findOrFail($data['pedido_id']);
        if ($data['tipo'] === 'reembolso' && $data['monto'] > $pedido->pagado) {
            return back()->with('error', 'No puedes reembolsar más de lo cobrado (S/ '.number_format($pedido->pagado, 2).').');
        }
        $gestor->registrarPago($pedido, $data);

        return back()->with('success', ($data['tipo'] === 'cobro' ? 'Cobro' : 'Reembolso').' de S/ '.number_format($data['monto'], 2).' registrado.');
    }

    /** Aprobar o rechazar un pago pendiente. */
    public function update(Request $request, Transaccion $transaccion)
    {
        $data = $request->validate(['estado' => 'required|in:aprobada,rechazada,pendiente']);
        $transaccion->update($data);

        return back()->with('success', 'Transacción '.($data['estado'] === 'aprobada' ? 'aprobada' : ($data['estado'] === 'rechazada' ? 'rechazada' : 'marcada como pendiente')).'.');
    }
}
