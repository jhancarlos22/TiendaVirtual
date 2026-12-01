<?php

namespace App\Http\Controllers\Admin\Usuarios;

use App\Http\Controllers\Controller;
use App\Models\Pedido;
use App\Models\Personal;
use App\Models\User;
use App\Support\Archivos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

/** Personal y usuarios: cada trabajador tiene su ficha (personals) y su cuenta de acceso (users) con roles. */
class UsuarioController extends Controller
{
    public const TIPOS_DOCUMENTO = ['DNI' => 'DNI', 'CE' => 'Carné de extranjería', 'PASAPORTE' => 'Pasaporte', 'RUC' => 'RUC'];

    public function index(Request $request)
    {
        $personal = Personal::with('usuario.roles')
            ->when($request->buscar, fn ($q, $b) => $q->where(fn ($q) => $q->where('nombres', 'like', "%{$b}%")
                ->orWhere('apellidos', 'like', "%{$b}%")->orWhere('numero_documento', 'like', "%{$b}%")
                ->orWhereHas('usuario', fn ($u) => $u->where('email', 'like', "%{$b}%"))))
            ->when($request->rol, fn ($q, $r) => $q->whereHas('usuario.roles', fn ($x) => $x->where('name', $r)))
            ->orderByDesc('estado')->orderBy('apellidos')->paginate(20)->withQueryString();

        return view('admin.usuarios.index', [
            'personal' => $personal,
            'roles' => Role::orderBy('name')->pluck('name'),
            'sinFicha' => User::doesntHave('personal')->with('roles')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validar($request);

        DB::transaction(function () use ($request, $data) {
            $usuario = User::create([
                'name' => $data['nombres'].' '.$data['apellidos'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);
            $usuario->syncRoles($data['roles']);
            $usuario->personal()->create($this->datosPersonales($request, $data) + ['estado' => true]);
        });

        return redirect()->route('admin.usuarios.index')->with('success', 'Usuario '.$data['email'].' creado correctamente.');
    }

    public function show(Personal $personal)
    {
        $personal->load('usuario.roles');
        $pedidos = $personal->usuario ? Pedido::where('user_id', $personal->usuario_id) : null;

        return view('admin.usuarios.show', [
            'personal' => $personal,
            'roles' => Role::orderBy('name')->pluck('name'),
            'ventas' => $pedidos ? ['pedidos' => (clone $pedidos)->count(), 'total' => (float) (clone $pedidos)->sum('total')] : null,
        ]);
    }

    public function update(Request $request, Personal $personal)
    {
        $data = $this->validar($request, $personal);
        if ($personal->usuario_id === auth()->id() && ! in_array('ADMINISTRADOR', $data['roles']) && auth()->user()->hasRole('ADMINISTRADOR')) {
            return back()->withInput()->with('error', 'No puedes quitarte a ti mismo el rol ADMINISTRADOR.');
        }

        DB::transaction(function () use ($request, $data, $personal) {
            $usuario = $personal->usuario;
            $usuario->update(['name' => $data['nombres'].' '.$data['apellidos'], 'email' => $data['email']]);
            if (! empty($data['password'])) {
                $usuario->update(['password' => $data['password']]);
            }
            $usuario->syncRoles($data['roles']);
            $personal->update($this->datosPersonales($request, $data, $personal));
        });

        return back()->with('success', 'Datos de '.$personal->nombre_completo.' actualizados.');
    }

    /** Activar / desactivar el acceso al sistema. */
    public function estado(Personal $personal)
    {
        if ($personal->usuario_id === auth()->id()) {
            return back()->with('error', 'No puedes desactivar tu propio usuario.');
        }
        $personal->update(['estado' => ! $personal->estado]);

        return back()->with('success', $personal->nombre_completo.($personal->estado ? ' fue activado.' : ' fue desactivado y ya no podrá ingresar.'));
    }

    public function destroy(Personal $personal)
    {
        if ($personal->usuario_id === auth()->id()) {
            return back()->with('error', 'No puedes eliminar tu propio usuario.');
        }
        if (Pedido::where('user_id', $personal->usuario_id)->exists()) {
            $personal->update(['estado' => false]);

            return redirect()->route('admin.usuarios.index')->with('success', 'Tiene pedidos registrados, así que se desactivó en lugar de eliminarse.');
        }
        Archivos::borrar($personal->foto);
        $personal->usuario?->delete(); // elimina también la ficha (cascada)
        $personal->delete();

        return redirect()->route('admin.usuarios.index')->with('success', 'Usuario eliminado.');
    }

    /* ----------------------------------------------------------------- */

    private function validar(Request $request, ?Personal $personal = null): array
    {
        return $request->validate([
            'nombres' => 'required|string|max:255',
            'apellidos' => 'required|string|max:255',
            'tipo_documento' => 'required|in:'.implode(',', array_keys(self::TIPOS_DOCUMENTO)),
            'numero_documento' => ['required', 'string', 'max:20', $request->tipo_documento === 'DNI' ? 'digits:8' : 'alpha_num',
                Rule::unique('personals', 'numero_documento')->ignore($personal?->id)],
            'fecha_nacimiento' => 'nullable|date|before:today',
            'genero' => 'nullable|in:Masculino,Femenino,Otro',
            'estado_civil' => 'nullable|string|max:50',
            'nacionalidad' => 'nullable|string|max:100',
            'telefono' => 'nullable|string|max:30',
            'telefono_secundario' => 'nullable|string|max:30',
            'direccion' => 'nullable|string|max:255',
            'referencia_direccion' => 'nullable|string|max:255',
            'pais' => 'nullable|string|max:100',
            'departamento' => 'nullable|string|max:100',
            'provincia' => 'nullable|string|max:100',
            'distrito' => 'nullable|string|max:100',
            'codigo_postal' => 'nullable|string|max:20',
            'profesion' => 'nullable|string|max:255',
            'ocupacion' => 'nullable|string|max:255',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'descripcion' => 'nullable|string|max:2000',
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($personal?->usuario_id)],
            'password' => [$personal ? 'nullable' : 'required', 'confirmed', Password::min(8)],
            'roles' => 'required|array|min:1',
            'roles.*' => 'exists:roles,name',
        ], [], ['roles' => 'rol']);
    }

    private function datosPersonales(Request $request, array $data, ?Personal $personal = null): array
    {
        $campos = collect($data)->except(['email', 'password', 'roles', 'foto'])->all();
        if ($request->hasFile('foto')) {
            $campos['foto'] = Archivos::reemplazar($personal?->foto, $request->file('foto'), 'personal');
        }

        return $campos;
    }
}
