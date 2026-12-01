<?php

namespace App\Http\Controllers\Admin\Usuarios;

use App\Http\Controllers\Controller;
use App\Support\Archivos;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Mi perfil: cada usuario actualiza sus datos de contacto, foto y contraseña. */
class PerfilController extends Controller
{
    public function edit(Request $request)
    {
        return view('admin.usuarios.perfil', ['usuario' => $request->user()->load(['personal', 'roles'])]);
    }

    public function update(Request $request)
    {
        $usuario = $request->user();
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($usuario->id)],
            'telefono' => 'nullable|string|max:30',
            'direccion' => 'nullable|string|max:255',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);
        $usuario->update(['name' => $data['name'], 'email' => $data['email']]);

        if ($usuario->personal) {
            $personal = ['telefono' => $data['telefono'], 'direccion' => $data['direccion']];
            if ($request->hasFile('foto')) {
                $personal['foto'] = Archivos::reemplazar($usuario->personal->foto, $request->file('foto'), 'personal');
            }
            $usuario->personal->update($personal);
        }

        return back()->with('success', 'Tus datos fueron actualizados.');
    }

    public function contrasena(Request $request)
    {
        $data = $request->validate([
            'current_password' => 'required|current_password',
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);
        $request->user()->update(['password' => $data['password']]);

        return back()->with('success', 'Tu contraseña fue cambiada.');
    }
}
