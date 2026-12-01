<?php

namespace App\Http\Controllers\Tienda;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use App\Models\Marca;
use App\Models\Producto;
use App\Support\PreciosTienda;
use Illuminate\Http\Request;

/** Catálogo con filtros y ficha de producto. */
class CatalogoController extends Controller
{
    public const ORDENES = [
        'recientes' => 'Más recientes',
        'precio_asc' => 'Precio: menor a mayor',
        'precio_desc' => 'Precio: mayor a menor',
        'nombre' => 'Nombre (A-Z)',
    ];

    public function index(Request $request)
    {
        $categoria = $request->categoria ? Categoria::where('slug', $request->categoria)->where('activo', true)->first() : null;
        $buscar = trim((string) $request->buscar);

        $productos = Producto::visiblesEnTienda()->paraTarjeta()
            ->when($categoria, fn ($q) => $q->whereIn('categoria_id', $categoria->hijas()->where('activo', true)->pluck('id')->push($categoria->id)))
            ->when($request->marca, fn ($q, $m) => $q->where('marca_id', $m))
            ->when($buscar !== '', fn ($q) => $q->where(fn ($q) => $q->where('nombre', 'like', "%{$buscar}%")
                ->orWhere('sku', 'like', "%{$buscar}%")->orWhere('descripcion', 'like', "%{$buscar}%")))
            ->when(is_numeric($request->min), fn ($q) => $q->where('precio', '>=', (float) $request->min))
            ->when(is_numeric($request->max), fn ($q) => $q->where('precio', '<=', (float) $request->max))
            ->when($request->boolean('disponibles'), fn ($q) => $q->where('stock', '>', 0));

        match ($request->orden) {
            'precio_asc' => $productos->orderBy('precio'),
            'precio_desc' => $productos->orderByDesc('precio'),
            'nombre' => $productos->orderBy('nombre'),
            default => $productos->orderByDesc('destacado')->latest(),
        };

        return view('tienda.catalogo', [
            'productos' => $productos->orderByDesc('id')->paginate(12)->withQueryString(),
            'categoria' => $categoria,
            'buscar' => $buscar,
            'arbol' => Categoria::where('activo', true)->whereNull('parent_id')->orderBy('orden')->orderBy('nombre')
                ->with(['hijas' => fn ($q) => $q->where('activo', true)->orderBy('orden')->orderBy('nombre')])->get(),
            'marcas' => Marca::where('activo', true)->whereHas('productos', fn ($q) => $q->visiblesEnTienda())->orderBy('nombre')->pluck('nombre', 'id'),
        ]);
    }

    public function producto(Producto $producto, PreciosTienda $precios)
    {
        abort_unless($producto->activo && $producto->categoria?->activo, 404);

        $producto->load(['categoria.padre', 'marca', 'unidad', 'variantes' => fn ($q) => $q->where('activo', true)->with('valores.atributo')]);

        // Opciones para elegir variante: atributo => valores usados por alguna variante
        $atributos = [];
        $variantes = [];
        foreach ($producto->variantes as $v) {
            $variantes[] = [
                'id' => $v->id,
                'valores' => $v->valores->pluck('id')->all(),
                'stock' => (int) $v->stock,
                'precio' => $precios->precio($producto, $v->precio_venta),
                'antes' => $v->precio_venta,
            ];
            foreach ($v->valores as $valor) {
                $atributos[$valor->atributo_id] ??= ['nombre' => $valor->atributo->nombre, 'tipo' => $valor->atributo->tipo, 'valores' => []];
                $atributos[$valor->atributo_id]['valores'][$valor->id] = ['valor' => $valor->valor, 'color' => $valor->color];
            }
        }

        return view('tienda.producto', [
            'producto' => $producto,
            'atributos' => $atributos,
            'variantes' => $variantes,
            'relacionados' => Producto::visiblesEnTienda()->paraTarjeta()->where('categoria_id', $producto->categoria_id)
                ->whereKeyNot($producto->id)->inRandomOrder()->limit(4)->get(),
        ]);
    }
}
