<?php

namespace App\Http\Controllers\Tienda;

use App\Http\Controllers\Controller;
use App\Models\Producto;
use App\Models\ProductoVariante;
use App\Services\GestorPedidos;
use App\Support\Carrito;
use Illuminate\Http\Request;
use RuntimeException;

class CarritoController extends Controller
{
    public function __construct(private Carrito $carrito, private GestorPedidos $gestor) {}

    public function index()
    {
        try {
            $resumen = $this->carrito->resumen($this->gestor);
        } catch (RuntimeException $e) {
            $resumen = null;
            session()->now('error', $e->getMessage());
        }
        if ($resumen['aviso'] ?? null) {
            session()->now('error', $resumen['aviso']);
        }

        return view('tienda.carrito', ['resumen' => $resumen]);
    }

    public function agregar(Request $request)
    {
        $data = $request->validate([
            'producto_id' => 'required|integer|exists:productos,id',
            'producto_variante_id' => 'nullable|integer|exists:producto_variantes,id',
            'cantidad' => 'nullable|integer|min:1|max:'.Carrito::MAXIMO_POR_LINEA,
        ]);
        $producto = Producto::findOrFail($data['producto_id']);
        $variante = ! empty($data['producto_variante_id']) ? ProductoVariante::findOrFail($data['producto_variante_id']) : null;

        try {
            $this->carrito->agregar($producto, $variante, (int) ($data['cantidad'] ?? 1));
        } catch (RuntimeException $e) {
            return $request->expectsJson()
                ? response()->json(['error' => $e->getMessage()], 422)
                : back()->with('error', $e->getMessage());
        }

        $mensaje = '«'.$producto->nombre.'» se agregó al carrito.';

        return $request->expectsJson()
            ? response()->json(['mensaje' => $mensaje, 'cantidad' => $this->carrito->cantidad()])
            : ($request->boolean('comprar') ? redirect()->route('tienda.checkout') : back()->with('success', $mensaje)->with('ver_carrito', true));
    }

    public function actualizar(Request $request, string $clave)
    {
        $request->validate(['cantidad' => 'required|integer|min:0|max:'.Carrito::MAXIMO_POR_LINEA]);
        $this->carrito->actualizar($clave, (int) $request->cantidad);

        return redirect()->route('tienda.carrito');
    }

    public function quitar(string $clave)
    {
        $this->carrito->quitar($clave);

        return redirect()->route('tienda.carrito')->with('success', 'Producto quitado del carrito.');
    }

    public function cupon(Request $request)
    {
        $request->validate(['cupon' => 'nullable|string|max:40']);
        if (! $request->filled('cupon') || $request->boolean('quitar')) {
            $this->carrito->ponerCupon(null);

            return back()->with('success', 'Cupón retirado.');
        }

        $codigo = strtoupper(trim($request->cupon));
        try {
            $this->gestor->cotizar(array_values($this->carrito->items()), $codigo);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage())->withInput();
        }
        $this->carrito->ponerCupon($codigo);

        return back()->with('success', "Cupón {$codigo} aplicado.");
    }
}
