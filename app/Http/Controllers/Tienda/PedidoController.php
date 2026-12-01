<?php

namespace App\Http\Controllers\Tienda;

use App\Http\Controllers\Controller;
use App\Models\EstadoPedido;
use App\Models\Pedido;
use App\Support\Ajustes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

/**
 * Estado del pedido para el cliente.
 * Los códigos (PED-000123) son correlativos, por eso el detalle solo se abre con un
 * enlace firmado o con la sesión del cliente dueño del pedido.
 */
class PedidoController extends Controller
{
    public function show(Request $request, string $codigo)
    {
        $pedido = Pedido::where('codigo', $codigo)->firstOrFail();
        $esDueno = auth('cliente')->id() && auth('cliente')->id() === $pedido->cliente_id;
        if (! $esDueno && ! $request->hasValidSignature()) {
            return redirect()->route('tienda.seguimiento')->with('error', 'Para ver el pedido ingresa su código y tu número de documento.');
        }

        $pedido->load(['items.producto', 'estado', 'metodoPago', 'transportista', 'tarifaEnvio.zona', 'historial.estado', 'cliente']);

        $whatsapp = preg_replace('/\D/', '', (string) Ajustes::get('tienda.whatsapp'));

        return view('tienda.pedido', [
            'pedido' => $pedido,
            'nuevo' => $request->boolean('nuevo'),
            'estados' => EstadoPedido::where('devuelve_stock', false)->orderBy('orden')->get(),
            'whatsapp' => $whatsapp ? 'https://wa.me/'.$whatsapp.'?text='.rawurlencode("Hola, hice el pedido {$pedido->codigo} por S/ ".number_format($pedido->total, 2).' en la tienda web.') : null,
            'enlace' => URL::signedRoute('tienda.pedido', ['codigo' => $pedido->codigo]),
        ]);
    }

    public function seguimiento()
    {
        return view('tienda.seguimiento');
    }

    public function buscar(Request $request)
    {
        $data = $request->validate([
            'codigo' => 'required|string|max:30',
            'numero_documento' => 'required|string|max:20',
        ], [], ['codigo' => 'código del pedido', 'numero_documento' => 'número de documento']);

        $codigo = strtoupper(trim($data['codigo']));
        if (ctype_digit($codigo)) {
            $codigo = 'PED-'.str_pad($codigo, 6, '0', STR_PAD_LEFT);
        }
        $pedido = Pedido::where('codigo', $codigo)
            ->whereHas('cliente', fn ($c) => $c->where('numero_documento', trim($data['numero_documento'])))
            ->first();

        if (! $pedido) {
            return back()->withInput()->with('error', 'No encontramos un pedido con ese código y documento. Revisa los datos.');
        }

        return redirect()->to(URL::signedRoute('tienda.pedido', ['codigo' => $pedido->codigo]));
    }
}
