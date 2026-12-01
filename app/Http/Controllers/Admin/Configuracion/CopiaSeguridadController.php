<?php

namespace App\Http\Controllers\Admin\Configuracion;

use App\Http\Controllers\Controller;
use App\Services\CopiasSeguridad;
use Illuminate\Support\Facades\DB;

class CopiaSeguridadController extends Controller
{
    public function __construct(private CopiasSeguridad $copias) {}

    public function index()
    {
        return view('admin.configuracion.backups', [
            'copias' => $this->copias->listar(),
            'motor' => DB::connection()->getDriverName(),
        ]);
    }

    public function store()
    {
        try {
            $nombre = $this->copias->crear();
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'No se pudo crear la copia: '.$e->getMessage());
        }

        return back()->with('success', 'Copia '.$nombre.' creada.');
    }

    public function descargar(string $nombre)
    {
        return response()->download($this->copias->ruta($nombre));
    }

    public function destroy(string $nombre)
    {
        $this->copias->eliminar($nombre);

        return back()->with('success', 'Copia eliminada.');
    }
}
