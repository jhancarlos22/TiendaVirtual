<?php

namespace App\Http\Controllers\Admin\Pedidos;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Models\EstadoPedido;
use App\Models\MetodoPago;
use App\Models\Pedido;
use App\Models\Plataforma;
use App\Models\Producto;
use App\Models\TarifaEnvio;
use App\Models\Transportista;
use App\Services\Facturacion;
use App\Services\GestorPedidos;
use App\Support\Ajustes;
use App\Support\ExportarCsv;
use App\Support\NumeroALetras;
use Illuminate\Http\Request;
use RuntimeException;

class PedidoController extends Controller
{
    public function __construct(private GestorPedidos $gestor) {}

    public function index(Request $request)
    {
        $pedidos = $this->consulta($request)->withCount('items')->paginate(20)->withQueryString();

        return view('admin.pedidos.index', [
            'pedidos' => $pedidos,
            'estados' => EstadoPedido::withCount('pedidos')->orderBy('orden')->get(),
            'plataformas' => Plataforma::orderBy('nombre')->pluck('nombre', 'id'),
        ]);
    }

    /** Descarga el listado (con los filtros aplicados) para abrirlo en Excel. */
    public function exportar(Request $request)
    {
        return ExportarCsv::descargar('pedidos',
            ['Código', 'Fecha', 'Cliente', 'Documento', 'Plataforma', 'Estado', 'Comprobante', 'Subtotal', 'Descuento', 'Envío', 'Total'],
            $this->consulta($request)->lazy(200),
            fn (Pedido $p) => [$p->codigo, $p->created_at?->format('d/m/Y H:i'), $p->cliente?->nombre,
                trim(($p->cliente?->tipo_documento ?? '').' '.($p->cliente?->numero_documento ?? '')), $p->plataforma?->nombre, $p->estado?->nombre,
                $p->comprobante, (float) $p->subtotal, (float) $p->descuento, (float) $p->envio, (float) $p->total]);
    }

    /** Filtros del listado (los usan el listado y la exportación). */
    private function consulta(Request $request)
    {
        return Pedido::with(['cliente', 'estado', 'plataforma'])
            ->when($request->estado, fn ($q, $e) => $q->where('estado_pedido_id', $e))
            ->when($request->plataforma, fn ($q, $p) => $q->where('plataforma_id', $p))
            ->when($request->buscar, fn ($q, $b) => $q->where(fn ($q) => $q->where('codigo', 'like', "%{$b}%")
                ->orWhere('comprobante', 'like', "%{$b}%")
                ->orWhereHas('cliente', fn ($c) => $c->where('nombre', 'like', "%{$b}%")->orWhere('numero_documento', 'like', "%{$b}%"))))
            ->when($request->desde, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->hasta, fn ($q, $h) => $q->whereDate('created_at', '<=', $h))
            ->latest()->orderByDesc('id');
    }

    public function create(Request $request)
    {
        return view('admin.pedidos.create', [
            'clientes' => Cliente::where('activo', true)->orderBy('nombre')->get(['id', 'nombre', 'tipo_documento', 'numero_documento', 'direccion', 'distrito']),
            'clienteElegido' => $request->cliente,
            'productos' => Producto::with('variantes.valores')->where('activo', true)->orderBy('nombre')->get(),
            'tarifas' => TarifaEnvio::with(['zona', 'transportista'])->where('activo', true)->get(),
            'plataformas' => Plataforma::where('activo', true)->orderBy('nombre')->pluck('nombre', 'id'),
            'metodos' => MetodoPago::activos()->pluck('nombre', 'id'),
        ]);
    }

    /** Calcula los totales en vivo (AJAX desde el formulario de nuevo pedido). */
    public function cotizar(Request $request)
    {
        try {
            $c = $this->gestor->cotizar($this->itemsValidos($request), $request->cupon, $request->tarifa_envio_id ? (int) $request->tarifa_envio_id : null);
        } catch (RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 422);
        }

        return response()->json([
            'lineas' => array_map(fn ($l) => ['descripcion' => $l['descripcion'], 'precio' => $l['precio'], 'subtotal' => $l['subtotal'], 'stock' => ($l['variante'] ?? $l['producto'])->stock], $c['lineas']),
            'subtotal' => $c['subtotal'], 'descuento' => $c['descuento'], 'envio' => $c['envio'], 'total' => $c['total'],
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'cliente_id' => 'required|exists:clientes,id',
            'items' => 'required|array|min:1',
            'items.*.producto_id' => 'required|exists:productos,id',
            'items.*.producto_variante_id' => 'nullable|exists:producto_variantes,id',
            'items.*.cantidad' => 'required|integer|min:1|max:9999',
            'cupon' => 'nullable|string|max:40',
            'tarifa_envio_id' => 'nullable|exists:tarifas_envio,id',
            'plataforma_id' => 'nullable|exists:plataformas,id',
            'metodo_pago_id' => 'nullable|exists:metodos_pago,id',
            'direccion_envio' => 'nullable|string|max:255',
            'distrito' => 'nullable|string|max:60',
            'notas' => 'nullable|string|max:1000',
            'referencia_pago' => 'nullable|string|max:100',
        ], [], ['items.*.cantidad' => 'cantidad', 'items.*.producto_id' => 'producto']);
        $data['registrar_pago'] = $request->boolean('registrar_pago');

        try {
            $pedido = $this->gestor->crear($data);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.pedidos.show', $pedido)->with('success', 'Pedido '.$pedido->codigo.' registrado.');
    }

    public function show(Pedido $pedido)
    {
        $pedido->load(['cliente', 'estado', 'vendedor', 'plataforma', 'metodoPago', 'cupon', 'tarifaEnvio.zona', 'transportista',
            'items.producto', 'historial.estado', 'historial.usuario', 'transacciones.metodoPago', 'devoluciones']);

        return view('admin.pedidos.show', [
            'pedido' => $pedido,
            'estados' => EstadoPedido::orderBy('orden')->get(),
            'transportistas' => Transportista::where('activo', true)->orderBy('nombre')->pluck('nombre', 'id'),
            'metodos' => MetodoPago::activos()->pluck('nombre', 'id'),
        ]);
    }

    public function estado(Request $request, Pedido $pedido)
    {
        $data = $request->validate(['estado_pedido_id' => 'required|exists:estados_pedido,id', 'comentario' => 'nullable|string|max:255']);
        $nuevo = EstadoPedido::findOrFail($data['estado_pedido_id']);
        if ($pedido->estado->es_final && ! $nuevo->devuelve_stock && $pedido->estado_pedido_id !== $nuevo->id && ! $pedido->estado->devuelve_stock) {
            return back()->with('error', 'El pedido está en un estado final ('.$pedido->estado->nombre.'). Solo puede pasar a un estado que reponga stock.');
        }

        try {
            $this->gestor->cambiarEstado($pedido, $nuevo, $data['comentario'] ?? null);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Pedido '.$pedido->codigo.': '.$nuevo->nombre.'.');
    }

    /** Datos de entrega (transportista, tracking, dirección). */
    public function envio(Request $request, Pedido $pedido)
    {
        $pedido->update($request->validate([
            'transportista_id' => 'nullable|exists:transportistas,id',
            'tracking' => 'nullable|string|max:60',
            'direccion_envio' => 'nullable|string|max:255',
            'distrito' => 'nullable|string|max:60',
            'notas' => 'nullable|string|max:1000',
        ]));

        return back()->with('success', 'Datos de envío actualizados.');
    }

    /** Comprobante imprimible (Configuración > Plantillas de boleta/factura y Facturación). */
    public function comprobante(Request $request, Pedido $pedido, Facturacion $facturacion)
    {
        if (! $pedido->comprobante && ! $pedido->estado->devuelve_stock) {
            $facturacion->emitir($pedido, $request->tipo);
        }

        return view('admin.pedidos.comprobante', $this->datosComprobante($pedido->fresh(), $request->formato));
    }

    public static function datosComprobante(Pedido $pedido, ?string $formato = null): array
    {
        $pedido->loadMissing(['cliente', 'items', 'metodoPago', 'vendedor']);
        $tipo = Facturacion::tipoDe($pedido->comprobante);

        return [
            'pedido' => $pedido,
            'formato' => in_array($formato, ['a4', 'ticket']) ? $formato : Ajustes::get('plantillas-pdf.formato'),
            'plantilla' => Ajustes::valores('plantillas-pdf'),
            'tienda' => Ajustes::valores('tienda'),
            'titulo' => $pedido->comprobante ? Facturacion::TIPOS[$tipo] : 'PEDIDO',
            'numero' => $pedido->comprobante ?? $pedido->codigo,
            'desglose' => Facturacion::desglose((float) $pedido->total),
            'enLetras' => NumeroALetras::importe((float) $pedido->total),
        ];
    }

    private function itemsValidos(Request $request): array
    {
        return collect($request->input('items', []))
            ->filter(fn ($i) => ! empty($i['producto_id']) && (int) ($i['cantidad'] ?? 0) > 0)
            ->values()->all();
    }
}
