<?php

namespace App\Http\Controllers\Admin\Configuracion;

use App\Http\Controllers\Admin\Pedidos\PedidoController;
use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Models\Configuracion;
use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Support\Ajustes;
use App\Support\Archivos;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Pantallas de ajustes definidas en App\Support\Ajustes. */
class AjustesController extends Controller
{
    public function edit(string $grupo)
    {
        return view('admin.configuracion.ajustes', [
            'grupo' => $grupo,
            'def' => Ajustes::grupo($grupo) ?? abort(404),
            'valores' => Ajustes::valores($grupo),
        ]);
    }

    public function update(Request $request, string $grupo)
    {
        $def = Ajustes::grupo($grupo) ?? abort(404);

        $reglas = [];
        foreach ($def['campos'] as $campo => $c) {
            if (! empty($c[3]['mayusculas']) && $request->filled($campo)) {
                $request->merge([$campo => Str::upper(trim($request->$campo))]);
            }
            $reglas[$campo] = match ($c[0]) {
                'checkbox' => 'nullable',
                'imagen' => 'nullable|'.$c[2],
                default => $c[2],
            };
        }
        if ($grupo === 'integraciones' && $request->boolean('api_activa')) {
            $reglas['api_token'] = 'required|string|min:20|max:100';
        }
        $request->validate($reglas, [], collect($def['campos'])->map(fn ($c) => Str::lower($c[1]))->all());

        $guardar = [];
        foreach ($def['campos'] as $campo => $c) {
            $clave = "{$grupo}.{$campo}";
            if ($c[0] === 'imagen') {
                if ($request->hasFile($campo)) {
                    $guardar[$clave] = Archivos::reemplazar(Ajustes::get($clave), $request->file($campo), $c[3]['carpeta'] ?? 'configuracion');
                } elseif ($request->boolean("quitar_{$campo}")) {
                    Archivos::borrar(Ajustes::get($clave));
                    $guardar[$clave] = '';
                }

                continue;
            }
            $guardar[$clave] = $c[0] === 'checkbox' ? ($request->boolean($campo) ? '1' : '0') : (string) $request->input($campo, '');
        }
        Configuracion::guardar($guardar);

        return redirect()->route('admin.configuracion.ajustes', $grupo)->with('success', $def['titulo'].': cambios guardados.');
    }

    /** Vista previa del comprobante con el último pedido o uno de ejemplo. */
    public function vistaPrevia(Request $request)
    {
        $pedido = Pedido::latest()->first() ?? $this->pedidoEjemplo();

        return view('admin.pedidos.comprobante', PedidoController::datosComprobante($pedido, $request->formato) + ['vistaPrevia' => true]);
    }

    private function pedidoEjemplo(): Pedido
    {
        $pedido = new Pedido(['codigo' => 'PED-EJEMPLO', 'subtotal' => 118, 'descuento' => 0, 'envio' => 0, 'total' => 118, 'direccion_envio' => 'Av. Ejemplo 123']);
        $pedido->created_at = now();
        $pedido->setRelation('cliente', new Cliente(['nombre' => 'Cliente de ejemplo', 'tipo_documento' => 'DNI', 'numero_documento' => '12345678']));
        $pedido->setRelation('items', collect([new PedidoItem(['descripcion' => 'Producto de ejemplo', 'cantidad' => 2, 'precio' => 59, 'subtotal' => 118])]));
        $pedido->setRelation('metodoPago', null);
        $pedido->setRelation('vendedor', null);

        return $pedido;
    }
}
