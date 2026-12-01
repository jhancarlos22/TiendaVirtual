<?php

namespace App\Http\Controllers\Admin\Usuarios;

use App\Http\Controllers\Controller;
use Database\Seeders\RolesPermisosSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Roles y permisos: qué módulos del menú ve cada rol. */
class RolController extends Controller
{
    public function index()
    {
        return view('admin.usuarios.roles', [
            'roles' => Role::with('permissions')->withCount('users')->orderBy('name')->get(),
            'modulos' => RolesPermisosSeeder::MODULOS,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validar($request);
        $rol = Role::create(['name' => $data['name'], 'guard_name' => 'web']);
        $rol->syncPermissions($data['permisos'] ?? []);

        return back()->with('success', 'Rol '.$rol->name.' creado.');
    }

    public function update(Request $request, Role $rol)
    {
        $data = $this->validar($request, $rol);
        if ($rol->name !== 'ADMINISTRADOR') {
            $rol->update(['name' => $data['name']]);
        }
        $rol->syncPermissions($data['permisos'] ?? []);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return back()->with('success', 'Permisos del rol '.$rol->name.' actualizados.');
    }

    public function destroy(Role $rol)
    {
        if ($rol->name === 'ADMINISTRADOR') {
            return back()->with('error', 'El rol ADMINISTRADOR no se puede eliminar.');
        }
        if ($rol->users()->exists()) {
            return back()->with('error', 'No se puede eliminar: hay usuarios con el rol '.$rol->name.'.');
        }
        $rol->delete();

        return back()->with('success', 'Rol eliminado.');
    }

    private function validar(Request $request, ?Role $rol = null): array
    {
        $request->merge(['name' => Str::upper(trim((string) $request->name))]);

        return $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('roles', 'name')->ignore($rol?->id)],
            'permisos' => 'nullable|array',
            'permisos.*' => Rule::in(Permission::pluck('name')),
        ], [], ['name' => 'nombre del rol']);
    }
}
