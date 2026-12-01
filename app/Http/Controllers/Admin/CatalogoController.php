<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Archivos;
use App\Support\Catalogos;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Controlador único para los catálogos definidos en App\Support\Catalogos
 * (categorías, marcas, zonas, transportistas, tarifas, cupones, banners, monedas...).
 */
class CatalogoController extends Controller
{
    public function index(Request $request)
    {
        [$slug, $def] = $this->catalogo($request);
        [$col, $dir] = $def['orden'];

        $consulta = $def['modelo']::query()->with($def['con'] ?? [])->orderBy($col, $dir)->orderBy('id');
        if (isset($def['contar'])) {
            $consulta->withCount($def['contar']);
        }
        if ($buscar = trim((string) $request->buscar)) {
            $textos = collect($def['campos'])->filter(fn ($c) => in_array($c[0], ['text', 'email']))->keys();
            $consulta->where(fn ($q) => $textos->each(fn ($c) => $q->orWhere($c, 'like', "%{$buscar}%")));
        }

        return view('admin.catalogo', [
            'slug' => $slug,
            'def' => $def,
            'registros' => $consulta->paginate(25)->withQueryString(),
            'opciones' => $this->opcionesModelos($def),
        ]);
    }

    public function store(Request $request)
    {
        [$slug, $def] = $this->catalogo($request);
        $modelo = new $def['modelo'];
        $modelo->fill($this->validar($request, $def))->save();
        $this->unicoVerdadero($def, $modelo);

        return redirect()->route(Catalogos::ruta($slug))->with('success', $this->mensaje($def, 'registrad'));
    }

    public function update(Request $request)
    {
        [$slug, $def] = $this->catalogo($request);
        $modelo = $def['modelo']::findOrFail((int) $request->route('id'));
        $modelo->update($this->validar($request, $def, $modelo));
        $this->unicoVerdadero($def, $modelo);

        return redirect()->route(Catalogos::ruta($slug), $request->only('page'))->with('success', $this->mensaje($def, 'actualizad'));
    }

    public function destroy(Request $request)
    {
        [$slug, $def] = $this->catalogo($request);
        $modelo = $def['modelo']::findOrFail((int) $request->route('id'));

        if (isset($def['contar']) && $modelo->{$def['contar']}()->exists()) {
            return back()->with('error', 'No se puede eliminar: tiene registros asociados. Puedes desactivarlo en su lugar.');
        }
        try {
            $modelo->delete();
        } catch (QueryException) {
            return back()->with('error', 'No se puede eliminar porque está en uso. Puedes desactivarlo en su lugar.');
        }
        foreach ($def['campos'] as $campo => $c) {
            if ($c[0] === 'imagen') {
                Archivos::borrar($modelo->$campo);
            }
        }

        return back()->with('success', $this->mensaje($def, 'eliminad'));
    }

    /* ----------------------------------------------------------------- */

    private function catalogo(Request $request): array
    {
        $slug = $request->route('catalogo');

        return [$slug, Catalogos::get($slug) ?? abort(404)];
    }

    private function mensaje(array $def, string $raiz): string
    {
        return Str::ucfirst($def['singular']).' '.$raiz.(empty($def['femenino']) ? 'o' : 'a').' correctamente.';
    }

    private function opcionesModelos(array $def): array
    {
        $opciones = [];
        foreach ($def['campos'] as $campo => $c) {
            if ($c[0] === 'modelo') {
                $opciones[$campo] = $c[3]['modelo']::orderBy($c[3]['mostrar'])->pluck($c[3]['mostrar'], 'id')->all();
            }
        }

        return $opciones;
    }

    private function validar(Request $request, array $def, ?Model $modelo = null): array
    {
        $reglas = [];
        $nombres = [];
        foreach ($def['campos'] as $campo => $c) {
            $nombres[$campo] = Str::lower($c[1]);
            if (in_array($c[0], ['checkbox', 'solo_lectura'])) {
                continue;
            }
            if (! empty($c[3]['mayusculas']) && $request->filled($campo)) {
                $request->merge([$campo => Str::upper(trim($request->$campo))]);
            }
            $regla = str_replace('{id}', (string) ($modelo?->id ?? 'NULL'), $c[2]);
            if ($c[0] === 'imagen') {
                $regla = ((! $modelo || ! $modelo->$campo) && ! empty($c[3]['obligatoria']) ? 'required|' : 'nullable|').$regla;
            }
            $reglas[$campo] = $regla;
        }
        $data = $request->validate($reglas, [], $nombres);

        foreach ($def['campos'] as $campo => $c) {
            match ($c[0]) {
                'checkbox' => $data[$campo] = $request->boolean($campo),
                'secreto' => $request->filled($campo) ? null : $data = array_diff_key($data, [$campo => 1]),
                'imagen' => $request->hasFile($campo)
                    ? $data[$campo] = Archivos::reemplazar($modelo?->$campo, $request->file($campo), $c[3]['carpeta'] ?? 'catalogos')
                    : $data = array_diff_key($data, [$campo => 1]),
                default => null,
            };
        }

        // Evita guardar el id de la categoría/producto que no corresponde al "aplica a" elegido
        if (array_key_exists('aplica_a', $data)) {
            $data['categoria_id'] = $data['aplica_a'] === 'categoria' ? $data['categoria_id'] : null;
            $data['producto_id'] = $data['aplica_a'] === 'producto' ? $data['producto_id'] : null;
        }
        if (isset($data['parent_id']) && $modelo && (int) $data['parent_id'] === $modelo->id) {
            $data['parent_id'] = null; // una categoría no puede ser su propia padre
        }
        if (isset($def['slug'])) {
            $data['slug'] = $this->slugUnico($def['modelo'], $data[$def['slug']], $modelo?->id);
        }

        return $data;
    }

    private function slugUnico(string $clase, string $texto, ?int $ignorar): string
    {
        $base = Str::slug($texto) ?: 'item';
        $slug = $base;
        $i = 2;
        while ($clase::where('slug', $slug)->when($ignorar, fn ($q) => $q->whereKeyNot($ignorar))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    /** Para campos como "moneda principal": al marcar uno, se desmarca el resto. */
    private function unicoVerdadero(array $def, Model $modelo): void
    {
        if (($campo = $def['unico_verdadero'] ?? null) && $modelo->$campo) {
            $def['modelo']::whereKeyNot($modelo->id)->update([$campo => false]);
        }
    }
}
