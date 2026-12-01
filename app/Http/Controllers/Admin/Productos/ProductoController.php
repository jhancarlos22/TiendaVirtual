<?php

namespace App\Http\Controllers\Admin\Productos;

use App\Http\Controllers\Controller;
use App\Models\Atributo;
use App\Models\Categoria;
use App\Models\Marca;
use App\Models\PedidoItem;
use App\Models\Producto;
use App\Models\Unidad;
use App\Services\Inventario;
use App\Support\Archivos;
use App\Support\ExportarCsv;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductoController extends Controller
{
    public function index(Request $request)
    {
        $productos = $this->consulta($request)->withCount('variantes')->paginate(15)->withQueryString();

        return view('admin.productos.index', [
            'productos' => $productos,
            'categorias' => Categoria::orderBy('nombre')->pluck('nombre', 'id'),
            'marcas' => Marca::orderBy('nombre')->pluck('nombre', 'id'),
        ]);
    }

    /** Descarga el listado (con los filtros aplicados) para abrirlo en Excel. */
    public function exportar(Request $request)
    {
        return ExportarCsv::descargar('productos',
            ['SKU', 'Producto', 'Categoría', 'Marca', 'Precio', 'Precio de compra', 'Stock', 'Stock mínimo', 'Destacado', 'Activo', 'Registrado'],
            $this->consulta($request)->lazy(200),
            fn (Producto $p) => [$p->sku, $p->nombre, $p->categoria?->nombre, $p->marca?->nombre, (float) $p->precio, (float) $p->precio_compra,
                (int) $p->stock, (int) $p->stock_minimo, (bool) $p->destacado, (bool) $p->activo, $p->created_at?->format('d/m/Y H:i')]);
    }

    /** Filtros del listado (los usan el listado y la exportación). */
    private function consulta(Request $request)
    {
        return Producto::with(['categoria', 'marca'])
            ->when($request->buscar, fn ($q, $b) => $q->where(fn ($q) => $q->where('nombre', 'like', "%{$b}%")->orWhere('sku', 'like', "%{$b}%")))
            ->when($request->categoria, fn ($q, $c) => $q->where('categoria_id', $c))
            ->when($request->marca, fn ($q, $m) => $q->where('marca_id', $m))
            ->when($request->estado === 'activos', fn ($q) => $q->where('activo', true))
            ->when($request->estado === 'inactivos', fn ($q) => $q->where('activo', false))
            ->latest()->orderByDesc('id');
    }

    public function create()
    {
        return view('admin.productos.form', $this->datosFormulario(new Producto([
            'activo' => true, 'stock_minimo' => 5, 'sku' => $this->siguienteSku(), 'unidad_id' => Unidad::where('codigo', 'NIU')->value('id'),
        ])));
    }

    public function store(Request $request, Inventario $inventario)
    {
        $data = $this->validar($request);
        $stockInicial = (int) $data['stock'];
        $data['stock'] = 0;
        $data['slug'] = $this->slug($data['nombre']);
        if ($request->hasFile('imagen')) {
            $data['imagen'] = Archivos::guardar($request->file('imagen'), 'productos');
        }
        $producto = Producto::create($data);
        if ($stockInicial > 0) {
            $inventario->mover($producto, null, $stockInicial, 'entrada', 'Stock inicial');
        }

        return redirect()->route('admin.productos.show', $producto)->with('success', 'Producto registrado correctamente.');
    }

    public function show(Producto $producto)
    {
        $producto->load(['categoria', 'marca', 'unidad', 'variantes.valores', 'movimientos' => fn ($q) => $q->with('usuario')->limit(10)]);

        return view('admin.productos.show', [
            'producto' => $producto,
            'atributos' => Atributo::with('valores')->has('valores')->orderBy('nombre')->get(),
            'descuento' => $producto->descuentoVigente(),
        ]);
    }

    public function edit(Producto $producto)
    {
        return view('admin.productos.form', $this->datosFormulario($producto));
    }

    public function update(Request $request, Producto $producto)
    {
        $data = $this->validar($request, $producto);
        unset($data['stock']); // el stock solo cambia por movimientos de inventario
        if ($data['nombre'] !== $producto->nombre) {
            $data['slug'] = $this->slug($data['nombre'], $producto->id);
        }
        if ($request->hasFile('imagen')) {
            $data['imagen'] = Archivos::reemplazar($producto->imagen, $request->file('imagen'), 'productos');
        } elseif ($request->boolean('quitar_imagen')) {
            Archivos::borrar($producto->imagen);
            $data['imagen'] = null;
        }
        $producto->update($data);

        return redirect()->route('admin.productos.show', $producto)->with('success', 'Producto actualizado correctamente.');
    }

    public function destroy(Producto $producto)
    {
        if (PedidoItem::where('producto_id', $producto->id)->exists()) {
            $producto->update(['activo' => false]);

            return redirect()->route('admin.productos.index')->with('success', 'El producto tiene ventas registradas, así que se desactivó en lugar de eliminarse.');
        }
        Archivos::borrar($producto->imagen);
        $producto->delete();

        return redirect()->route('admin.productos.index')->with('success', 'Producto eliminado.');
    }

    /* ----------------------------------------------------------------- */

    private function datosFormulario(Producto $producto): array
    {
        return [
            'producto' => $producto,
            'categorias' => Categoria::with('padre')->where('activo', true)->orderBy('nombre')->get()->mapWithKeys(fn ($c) => [$c->id => $c->ruta]),
            'marcas' => Marca::where('activo', true)->orderBy('nombre')->pluck('nombre', 'id'),
            'unidades' => Unidad::where('activo', true)->orderBy('nombre')->get()->mapWithKeys(fn ($u) => [$u->id => $u->nombre.' ('.$u->codigo.')']),
        ];
    }

    private function validar(Request $request, ?Producto $producto = null): array
    {
        $data = $request->validate([
            'categoria_id' => 'required|exists:categorias,id',
            'marca_id' => 'nullable|exists:marcas,id',
            'unidad_id' => 'nullable|exists:unidades,id',
            'sku' => ['required', 'string', 'max:40', Rule::unique('productos', 'sku')->ignore($producto?->id)],
            'nombre' => 'required|string|max:200',
            'descripcion' => 'nullable|string|max:5000',
            'precio' => 'required|numeric|min:0',
            'precio_compra' => 'nullable|numeric|min:0',
            'stock' => $producto ? 'nullable' : 'required|integer|min:0',
            'stock_minimo' => 'required|integer|min:0',
            'imagen' => 'nullable|image|max:2048',
        ]);
        $data['sku'] = Str::upper($data['sku']);
        $data['precio_compra'] = $data['precio_compra'] ?? 0;
        $data['activo'] = $request->boolean('activo');
        $data['destacado'] = $request->boolean('destacado');
        unset($data['imagen']);

        return $data;
    }

    private function slug(string $nombre, ?int $ignorar = null): string
    {
        $base = Str::slug($nombre) ?: 'producto';
        $slug = $base;
        $i = 2;
        while (Producto::where('slug', $slug)->when($ignorar, fn ($q) => $q->whereKeyNot($ignorar))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    private function siguienteSku(): string
    {
        $n = (int) Producto::max('id') + 1;
        do {
            $sku = 'PRD-'.str_pad((string) $n++, 5, '0', STR_PAD_LEFT);
        } while (Producto::where('sku', $sku)->exists());

        return $sku;
    }
}
