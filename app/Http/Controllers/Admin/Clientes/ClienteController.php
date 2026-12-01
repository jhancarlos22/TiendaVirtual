<?php

namespace App\Http\Controllers\Admin\Clientes;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Support\ExportarCsv;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClienteController extends Controller
{
    public function index(Request $request)
    {
        $clientes = $this->consulta($request)->paginate(20)->withQueryString();

        return view('admin.clientes.index', compact('clientes'));
    }

    /** Descarga el listado (con los filtros aplicados) para abrirlo en Excel. */
    public function exportar(Request $request)
    {
        return ExportarCsv::descargar('clientes',
            ['Tipo doc.', 'N.° documento', 'Nombre / Razón social', 'Email', 'Teléfono', 'Dirección', 'Distrito', 'Provincia', 'Departamento', 'Pedidos', 'Total comprado', 'Activo', 'Registrado'],
            $this->consulta($request)->lazy(200),
            fn (Cliente $c) => [$c->tipo_documento, $c->numero_documento, $c->nombre, $c->email, $c->telefono, $c->direccion, $c->distrito,
                $c->provincia, $c->departamento, (int) $c->pedidos_count, round((float) $c->pedidos_sum_total, 2), (bool) $c->activo, $c->created_at?->format('d/m/Y')]);
    }

    /** Filtros del listado (los usan el listado y la exportación). */
    private function consulta(Request $request)
    {
        return Cliente::withCount('pedidos')->withSum('pedidos', 'total')
            ->when($request->buscar, fn ($q, $b) => $q->where(fn ($q) => $q->where('nombre', 'like', "%{$b}%")
                ->orWhere('numero_documento', 'like', "%{$b}%")->orWhere('email', 'like', "%{$b}%")->orWhere('telefono', 'like', "%{$b}%")))
            ->when($request->estado === 'inactivos', fn ($q) => $q->where('activo', false), fn ($q) => $request->estado === 'todos' ? $q : $q->where('activo', true))
            ->orderBy('nombre')->orderBy('id');
    }

    /** Búsqueda rápida (JSON) por nombre o documento. */
    public function buscar(Request $request)
    {
        $b = trim((string) $request->q);

        return Cliente::where('activo', true)
            ->where(fn ($q) => $q->where('nombre', 'like', "%{$b}%")->orWhere('numero_documento', 'like', "%{$b}%"))
            ->orderBy('nombre')->limit(15)->get(['id', 'nombre', 'tipo_documento', 'numero_documento']);
    }

    public function store(Request $request)
    {
        $cliente = Cliente::create($this->validar($request));

        return $request->input('volver') === 'pedido'
            ? redirect()->route('admin.pedidos.create', ['cliente' => $cliente->id])->with('success', 'Cliente registrado. Ya puedes crear su pedido.')
            : redirect()->route('admin.clientes.show', $cliente)->with('success', 'Cliente registrado correctamente.');
    }

    public function show(Cliente $cliente)
    {
        $pedidos = $cliente->pedidos()->with('estado')->latest()->paginate(10);
        $validos = $cliente->pedidos()->whereHas('estado', fn ($q) => $q->where('devuelve_stock', false));

        return view('admin.clientes.show', [
            'cliente' => $cliente,
            'pedidos' => $pedidos,
            'stats' => [
                'pedidos' => (clone $validos)->count(),
                'total' => (float) (clone $validos)->sum('total'),
                'ultimo' => $cliente->pedidos()->max('created_at'),
                'reclamos' => $cliente->devoluciones()->count(),
            ],
        ]);
    }

    public function update(Request $request, Cliente $cliente)
    {
        $cliente->update($this->validar($request, $cliente));

        return back()->with('success', 'Cliente actualizado.');
    }

    public function destroy(Cliente $cliente)
    {
        if ($cliente->pedidos()->exists() || $cliente->devoluciones()->exists()) {
            $cliente->update(['activo' => false]);

            return redirect()->route('admin.clientes.index')->with('success', 'El cliente tiene pedidos, así que se desactivó en lugar de eliminarse.');
        }
        $cliente->delete();

        return redirect()->route('admin.clientes.index')->with('success', 'Cliente eliminado.');
    }

    private function validar(Request $request, ?Cliente $cliente = null): array
    {
        $digitos = ['DNI' => 'digits:8', 'RUC' => 'digits:11'][$request->tipo_documento] ?? 'max:20';
        $data = $request->validate([
            'tipo_documento' => 'required|in:'.implode(',', array_keys(Cliente::TIPOS_DOCUMENTO)),
            'numero_documento' => ['nullable', 'string', $digitos,
                Rule::unique('clientes')->where('tipo_documento', $request->tipo_documento)->ignore($cliente?->id)],
            'nombre' => 'required|string|max:200',
            'email' => 'nullable|email|max:150',
            'telefono' => 'nullable|string|max:30',
            'direccion' => 'nullable|string|max:255',
            'departamento' => 'nullable|string|max:60',
            'provincia' => 'nullable|string|max:60',
            'distrito' => 'nullable|string|max:60',
            'notas' => 'nullable|string|max:1000',
        ]);
        $data['activo'] = $request->has('activo') ? $request->boolean('activo') : ($cliente?->activo ?? true);

        return $data;
    }
}
