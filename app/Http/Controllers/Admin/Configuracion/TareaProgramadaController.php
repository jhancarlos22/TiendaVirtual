<?php

namespace App\Http\Controllers\Admin\Configuracion;

use App\Http\Controllers\Controller;
use App\Models\TareaProgramada;
use App\Services\TareasProgramadas;
use Illuminate\Http\Request;

class TareaProgramadaController extends Controller
{
    public function index()
    {
        return view('admin.configuracion.tareas', [
            'tareas' => TareaProgramada::orderBy('nombre')->get(),
            'acciones' => TareasProgramadas::ACCIONES,
        ]);
    }

    public function store(Request $request)
    {
        TareaProgramada::create($this->validar($request));

        return back()->with('success', 'Tarea programada registrada.');
    }

    public function update(Request $request, TareaProgramada $tarea)
    {
        $tarea->update($this->validar($request));

        return back()->with('success', 'Tarea actualizada.');
    }

    public function destroy(TareaProgramada $tarea)
    {
        $tarea->delete();

        return back()->with('success', 'Tarea eliminada.');
    }

    public function ejecutar(TareaProgramada $tarea, TareasProgramadas $servicio)
    {
        return back()->with('success', $tarea->nombre.': '.$servicio->ejecutar($tarea));
    }

    private function validar(Request $request): array
    {
        $data = $request->validate([
            'nombre' => 'required|string|max:150',
            'accion' => 'required|in:'.implode(',', array_keys(TareasProgramadas::ACCIONES)),
            'parametro' => 'nullable|integer|min:1|max:365',
            'frecuencia' => 'required|in:'.implode(',', array_keys(TareaProgramada::FRECUENCIAS)),
            'hora' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'dia_semana' => 'required|integer|between:1,7',
        ], [], ['accion' => 'acción', 'dia_semana' => 'día']);
        $data['activo'] = $request->boolean('activo');

        return $data;
    }
}
