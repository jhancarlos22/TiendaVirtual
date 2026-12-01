<?php

namespace App\Http\Controllers\Tienda;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Models\MetodoPago;
use App\Models\Plataforma;
use App\Models\TarifaEnvio;
use App\Services\GestorPedidos;
use App\Support\Ajustes;
use App\Support\Carrito;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use RuntimeException;

/** Finalizar compra: datos del cliente, entrega, pago y registro del pedido. */
class CheckoutController extends Controller
{
    public function __construct(private Carrito $carrito, private GestorPedidos $gestor) {}

    public function index()
    {
        if ($this->carrito->vacio()) {
            return redirect()->route('tienda.carrito');
        }
        if (! Ajustes::bool('tienda-online.compra_invitado') && ! auth('cliente')->check()) {
            return redirect()->guest(route('tienda.ingresar'))->with('error', 'Ingresa o crea tu cuenta para finalizar la compra.');
        }

        try {
            $resumen = $this->carrito->resumen($this->gestor);
        } catch (RuntimeException $e) {
            return redirect()->route('tienda.carrito')->with('error', $e->getMessage());
        }
        if (! $resumen) {
            return redirect()->route('tienda.carrito');
        }

        return view('tienda.checkout', [
            'resumen' => $resumen,
            'cliente' => auth('cliente')->user(),
            'tarifas' => TarifaEnvio::with(['zona', 'transportista'])->where('activo', true)
                ->whereHas('zona', fn ($z) => $z->where('activo', true))->get()->sortBy(fn ($t) => $t->zona->nombre.$t->precio),
            'metodos' => MetodoPago::activos()->get(),
            'recojo' => Ajustes::bool('tienda-online.recojo_tienda'),
            'minimo' => (float) Ajustes::get('tienda-online.monto_minimo', 0),
        ]);
    }

    /** Totales en vivo al cambiar la tarifa de envío (JSON). */
    public function cotizar(Request $request)
    {
        $request->validate(['tarifa_envio_id' => 'nullable|integer']);
        try {
            $r = $this->carrito->resumen($this->gestor, $this->tarifaValida($request->tarifa_envio_id)?->id);
        } catch (RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }
        abort_unless($r, 422);

        return response()->json(['subtotal' => $r['subtotal'], 'descuento' => $r['descuento'], 'envio' => $r['envio'], 'total' => $r['total']]);
    }

    public function store(Request $request)
    {
        if ($this->carrito->vacio()) {
            return redirect()->route('tienda.carrito');
        }
        $logueado = auth('cliente')->user();
        if (! $logueado && ! Ajustes::bool('tienda-online.compra_invitado')) {
            return redirect()->route('tienda.ingresar');
        }

        $data = $request->validate([
            'nombre' => [Rule::requiredIf(! $logueado), 'nullable', 'string', 'max:200'],
            'tipo_documento' => [Rule::requiredIf(! $logueado), 'nullable', Rule::in(array_keys(Cliente::TIPOS_DOCUMENTO))],
            'numero_documento' => [Rule::requiredIf(! $logueado), 'nullable', 'string', 'max:20',
                Rule::when($request->tipo_documento === 'DNI', 'digits:8'), Rule::when($request->tipo_documento === 'RUC', 'digits:11')],
            'email' => ['required', 'email', 'max:150'],
            'telefono' => ['required', 'string', 'max:30'],
            'entrega' => ['required', Rule::in(Ajustes::bool('tienda-online.recojo_tienda') ? ['envio', 'recojo'] : ['envio'])],
            'tarifa_envio_id' => ['required_if:entrega,envio', 'nullable', 'integer'],
            'direccion_envio' => ['required_if:entrega,envio', 'nullable', 'string', 'max:255'],
            'distrito' => ['nullable', 'string', 'max:60'],
            'referencia' => ['nullable', 'string', 'max:150'],
            'metodo_pago_id' => ['required', Rule::exists('metodos_pago', 'id')->where('activo', true)],
            'notas' => ['nullable', 'string', 'max:500'],
            'acepto' => [Ajustes::get('tienda-online.terminos') ? 'accepted' : 'nullable'],
        ], [
            'tarifa_envio_id.required_if' => 'Elige la zona de envío.',
            'direccion_envio.required_if' => 'Escribe la dirección de entrega.',
            'acepto.accepted' => 'Debes aceptar los términos y condiciones.',
        ], [
            'numero_documento' => 'número de documento', 'metodo_pago_id' => 'método de pago', 'telefono' => 'celular',
        ]);

        $tarifa = $data['entrega'] === 'envio' ? $this->tarifaValida($data['tarifa_envio_id'] ?? null) : null;
        if ($data['entrega'] === 'envio' && ! $tarifa) {
            return back()->withInput()->withErrors(['tarifa_envio_id' => 'La zona de envío elegida no está disponible.']);
        }

        try {
            $resumen = $this->carrito->resumen($this->gestor, $tarifa?->id);
            $minimo = (float) Ajustes::get('tienda-online.monto_minimo', 0);
            if ($minimo > 0 && $resumen['subtotal'] < $minimo) {
                throw new RuntimeException('La compra mínima es de S/ '.number_format($minimo, 2).'.');
            }

            // Con cuenta se actualizan sus datos; sin cuenta solo se completan los que falten
            // (así nadie cambia los datos de otro cliente escribiendo su DNI).
            $cliente = $logueado ?? $this->clienteInvitado($data);
            $nuevos = array_filter([
                'email' => $data['email'],
                'telefono' => $data['telefono'],
                'direccion' => $data['direccion_envio'] ?? null,
                'distrito' => $data['distrito'] ?? null,
            ]);
            if ($logueado) {
                unset($nuevos['email']);
            } elseif ($cliente->exists) {
                $nuevos = array_filter($nuevos, fn ($v, $k) => blank($cliente->$k), ARRAY_FILTER_USE_BOTH);
            }
            $cliente->fill($nuevos)->save();

            $notas = collect([
                $data['referencia'] ?? null ? 'Referencia: '.$data['referencia'] : null,
                $data['entrega'] === 'recojo' ? 'Recojo en tienda' : null,
                'Contacto: '.$data['telefono'].' · '.$data['email'],
                $data['notas'] ?? null,
            ])->filter()->implode("\n");

            $pedido = $this->gestor->crear([
                'cliente_id' => $cliente->id,
                'items' => array_values($this->carrito->items()),
                'cupon' => $this->carrito->cupon(),
                'tarifa_envio_id' => $tarifa?->id,
                'plataforma_id' => Plataforma::firstOrCreate(['nombre' => 'Tienda web'])->id,
                'metodo_pago_id' => $data['metodo_pago_id'],
                'direccion_envio' => $tarifa ? $data['direccion_envio'] : null,
                'distrito' => $tarifa ? ($data['distrito'] ?? null) : null,
                'notas' => $notas,
            ]);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $this->carrito->vaciar();

        return redirect()->to(URL::signedRoute('tienda.pedido', ['codigo' => $pedido->codigo, 'nuevo' => 1]));
    }

    /** Cliente de una compra sin cuenta: se reutiliza el del mismo documento o se crea uno nuevo. */
    private function clienteInvitado(array $data): Cliente
    {
        $cliente = Cliente::firstOrNew([
            'tipo_documento' => $data['tipo_documento'],
            'numero_documento' => $data['numero_documento'],
        ]);
        if (! $cliente->exists) {
            $cliente->fill(['nombre' => trim($data['nombre']), 'activo' => true]);
        }
        if ($cliente->exists && ! $cliente->activo) {
            throw new RuntimeException('No podemos procesar compras con este documento. Contáctanos para ayudarte.');
        }

        return $cliente;
    }

    private function tarifaValida($id): ?TarifaEnvio
    {
        return $id ? TarifaEnvio::where('activo', true)->whereHas('zona', fn ($z) => $z->where('activo', true))->find($id) : null;
    }
}
