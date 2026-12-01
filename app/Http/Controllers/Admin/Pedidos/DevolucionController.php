<?php

namespace App\Http\Controllers\Admin\Pedidos;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Models\Devolucion;
use App\Models\Pedido;
use App\Services\GestorPedidos;
use App\Services\Inventario;
use App\Services\Notificador;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Devoluciones, reclamos y quejas. */
class DevolucionController extends Controller
{
    public function index(Request $request)
    {
        $devoluciones = Devolucion::with(['cliente', 'pedido'])
            ->when($request->estado, fn ($q, $e) => $q->where('estado', $e))
            ->when($request->tipo, fn ($q, $t) => $q->where('tipo', $t))
            ->when($request->buscar, fn ($q, $b) => $q->where(fn ($q) => $q->where('codigo', 'like', "%{$b}%")
                ->orWhereHas('cliente', fn ($c) => $c->where('nombre', 'like', "%{$b}%"))
                ->orWhereHas('pedido', fn ($p) => $p->where('codigo', 'like', "%{$b}%"))))
            ->latest()->paginate(20)->withQueryString();

        return view('admin.pedidos.devoluciones', [
            'devoluciones' => $devoluciones,
            'conteo' => Devolucion::selectRaw('estado, count(*) as n')->groupBy('estado')->pluck('n', 'estado'),
            'pedidos' => Pedido::with('cliente')->latest()->limit(300)->get(['id', 'codigo', 'cliente_id', 'total']),
            'clientes' => Cliente::orderBy('nombre')->pluck('nombre', 'id'),
            'pedidoElegido' => $request->pedido,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'tipo' => 'required|in:'.implode(',', array_keys(Devolucion::TIPOS)),
            'pedido_id' => 'nullable|exists:pedidos,id',
            'cliente_id' => 'required_without:pedido_id|nullable|exists:clientes,id',
            'motivo' => 'required|string|max:150',
            'detalle' => 'required|string|max:3000',
            'monto_reembolso' => 'nullable|numeric|min:0',
        ], [], ['cliente_id' => 'cliente', 'pedido_id' => 'pedido']);
        if (! empty($data['pedido_id'])) {
            $pedido = Pedido::findOrFail($data['pedido_id']);
            $data['cliente_id'] = $pedido->cliente_id;
            if (($data['monto_reembolso'] ?? 0) > (float) $pedido->total) {
                return back()->withInput()->with('error', 'El reembolso no puede superar el total del pedido (S/ '.number_format($pedido->total, 2).').');
            }
        }
        $devolucion = Devolucion::create($data + ['codigo' => Devolucion::generarCodigo(), 'user_id' => auth()->id(), 'monto_reembolso' => $data['monto_reembolso'] ?? 0]);

        return redirect()->route('admin.pedidos.devoluciones.show', $devolucion)->with('success', 'Registrado con el código '.$devolucion->codigo.'.');
    }

    public function show(Devolucion $devolucion)
    {
        $devolucion->load(['cliente', 'pedido.items.producto', 'pedido.items.variante', 'pedido.estado', 'usuario']);

        return view('admin.pedidos.devolucion', compact('devolucion'));
    }

    /** Atender: cambiar estado, responder, reponer stock y registrar el reembolso. */
    public function update(Request $request, Devolucion $devolucion, Inventario $inventario, GestorPedidos $gestor, Notificador $notificador)
    {
        $data = $request->validate([
            'estado' => 'required|in:'.implode(',', array_keys(Devolucion::ESTADOS)),
            'respuesta' => 'nullable|string|max:3000',
            'monto_reembolso' => 'nullable|numeric|min:0',
        ]);
        $reponer = $request->boolean('reponer_stock') && ! $devolucion->reponer_stock && $devolucion->pedido && $data['estado'] === 'aprobado';
        $reembolsar = $request->boolean('registrar_reembolso') && $devolucion->pedido && ($data['monto_reembolso'] ?? 0) > 0;
        if ($reembolsar && $data['monto_reembolso'] > $devolucion->pedido->pagado) {
            return back()->with('error', 'El reembolso supera lo cobrado en el pedido (S/ '.number_format($devolucion->pedido->pagado, 2).').');
        }
        $respondida = $data['respuesta'] && $data['respuesta'] !== $devolucion->respuesta;

        DB::transaction(function () use ($devolucion, $data, $reponer, $reembolsar, $respondida, $inventario, $gestor) {
            $devolucion->update([
                'estado' => $data['estado'],
                'respuesta' => $data['respuesta'],
                'monto_reembolso' => $data['monto_reembolso'] ?? $devolucion->monto_reembolso,
                'respondido_en' => $respondida ? now() : $devolucion->respondido_en,
                'reponer_stock' => $devolucion->reponer_stock || $reponer,
            ]);
            if ($reponer) {
                foreach ($devolucion->pedido->items()->with(['producto', 'variante'])->get() as $item) {
                    if ($item->producto) {
                        $inventario->mover($item->producto, $item->variante, $item->cantidad, 'entrada', 'Devolución', $devolucion->codigo);
                    }
                }
            }
            if ($reembolsar) {
                $gestor->registrarPago($devolucion->pedido, [
                    'tipo' => 'reembolso', 'monto' => $data['monto_reembolso'], 'metodo_pago_id' => $devolucion->pedido->metodo_pago_id,
                    'referencia' => $devolucion->codigo, 'notas' => 'Reembolso por '.Devolucion::TIPOS[$devolucion->tipo],
                ]);
            }
        });

        $mensaje = 'Caso '.$devolucion->codigo.' actualizado.';
        if ($respondida && $notificador->correoDevolucion($devolucion)) {
            $mensaje .= ' Se envió la respuesta al cliente por correo.';
        }

        return back()->with('success', $mensaje);
    }
}
