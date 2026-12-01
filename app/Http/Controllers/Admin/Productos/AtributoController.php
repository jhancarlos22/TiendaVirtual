<?php

namespace App\Http\Controllers\Admin\Productos;

use App\Http\Controllers\Controller;
use App\Models\Atributo;
use App\Models\AtributoValor;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Atributos (Talla, Color...) y sus valores, usados para crear variantes. */
class AtributoController extends Controller
{
    public function index()
    {
        $atributos = Atributo::with(['valores' => fn ($q) => $q->withCount('variantes')])->orderBy('nombre')->get();

        return view('admin.productos.atributos', compact('atributos'));
    }

    public function store(Request $request)
    {
        Atributo::create($this->validar($request));

        return back()->with('success', 'Atributo creado. Ahora agrega sus valores.');
    }

    public function update(Request $request, Atributo $atributo)
    {
        $atributo->update($this->validar($request, $atributo));

        return back()->with('success', 'Atributo actualizado.');
    }

    public function destroy(Atributo $atributo)
    {
        if ($atributo->valores()->has('variantes')->exists()) {
            return back()->with('error', 'No se puede eliminar: hay variantes de productos que usan este atributo.');
        }
        $atributo->delete();

        return back()->with('success', 'Atributo eliminado.');
    }

    public function storeValor(Request $request, Atributo $atributo)
    {
        $data = $request->validate([
            'valor' => ['required', 'string', 'max:60', Rule::unique('atributo_valores', 'valor')->where('atributo_id', $atributo->id)],
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);
        $atributo->valores()->create(['valor' => trim($data['valor']), 'color' => $atributo->tipo === 'color' ? $data['color'] : null]);

        return back()->with('success', 'Valor agregado a '.$atributo->nombre.'.');
    }

    public function destroyValor(AtributoValor $valor)
    {
        if ($valor->variantes()->exists()) {
            return back()->with('error', 'No se puede eliminar "'.$valor->valor.'": lo usan variantes de productos.');
        }
        $valor->delete();

        return back()->with('success', 'Valor eliminado.');
    }

    private function validar(Request $request, ?Atributo $atributo = null): array
    {
        return $request->validate([
            'nombre' => ['required', 'string', 'max:60', Rule::unique('atributos', 'nombre')->ignore($atributo?->id)],
            'tipo' => 'required|in:texto,color',
        ]);
    }
}
