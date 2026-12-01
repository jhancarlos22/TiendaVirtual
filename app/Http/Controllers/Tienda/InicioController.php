<?php

namespace App\Http\Controllers\Tienda;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Categoria;
use App\Models\Descuento;
use App\Models\Producto;
use App\Support\Ajustes;

/** Portada de la tienda: banners, categorías, destacados, ofertas y novedades. */
class InicioController extends Controller
{
    public function __invoke()
    {
        $banners = Banner::where('activo', true)->orderBy('orden')->get()->filter->visible;

        $categorias = Categoria::where('activo', true)->whereNull('parent_id')->orderBy('orden')->orderBy('nombre')
            ->withCount(['productos' => fn ($q) => $q->visiblesEnTienda()])
            ->get()
            ->filter(fn ($c) => $c->productos_count > 0 || Categoria::where('parent_id', $c->id)->exists())
            ->take(8)
            ->each(fn ($c) => $c->setAttribute('portada', Producto::visiblesEnTienda()
                ->whereIn('categoria_id', Categoria::where('parent_id', $c->id)->pluck('id')->push($c->id))
                ->whereNotNull('imagen')->latest()->value('imagen')));

        $base = fn () => Producto::visiblesEnTienda()->paraTarjeta();

        return view('tienda.inicio', [
            'carrusel' => $banners->where('ubicacion', 'principal')->values(),
            'secundarios' => $banners->where('ubicacion', 'secundario')->take(2)->values(),
            'popup' => $banners->firstWhere('ubicacion', 'popup'),
            'categorias' => $categorias,
            'destacados' => $base()->where('destacado', true)->latest()->limit(8)->get(),
            'ofertas' => $this->ofertas($base()),
            'novedades' => $base()->latest()->limit(8)->get(),
            'titulo' => Ajustes::get('tienda-online.titulo_portada'),
            'subtitulo' => Ajustes::get('tienda-online.subtitulo_portada'),
        ]);
    }

    public function terminos()
    {
        return view('tienda.terminos', ['texto' => Ajustes::get('tienda-online.terminos')]);
    }

    /** Productos alcanzados por algún descuento vigente. */
    private function ofertas($consulta)
    {
        $vigentes = Descuento::vigentes()->get();
        if ($vigentes->isEmpty()) {
            return collect();
        }
        if (! $vigentes->contains('aplica_a', 'todos')) {
            $consulta->where(fn ($q) => $q
                ->whereIn('id', $vigentes->where('aplica_a', 'producto')->pluck('producto_id'))
                ->orWhereIn('categoria_id', $vigentes->where('aplica_a', 'categoria')->pluck('categoria_id')));
        }

        return $consulta->inRandomOrder()->limit(8)->get();
    }
}
