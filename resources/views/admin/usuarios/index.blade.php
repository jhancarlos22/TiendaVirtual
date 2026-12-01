@extends('layouts.admin')

@section('title', 'Personal y usuarios')

@section('content_header')
    <x-admin.encabezado titulo="Personal y usuarios" icono="fas fa-id-card" :migas="['Usuarios' => null]" />
@endsection

@section('contenido')
    <div class="card card-outline card-primary">
        <div class="card-header">
            <form method="GET" class="form-inline float-left">
                <input type="search" name="buscar" value="{{ request('buscar') }}" class="form-control form-control-sm mr-1" placeholder="Nombre, documento o correo" style="min-width: 240px">
                <select name="rol" class="form-control form-control-sm mr-1"><option value="">Todos los roles</option>@foreach ($roles as $r)<option @selected(request('rol') === $r)>{{ $r }}</option>@endforeach</select>
                <button class="btn btn-sm btn-default"><i class="fas fa-search"></i></button>
            </form>
            <div class="card-tools"><button class="btn btn-sm btn-primary" data-toggle="modal" data-target="#modalNuevo"><i class="fas fa-user-plus"></i> Nuevo usuario</button></div>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-hover table-sm mb-0">
                <thead class="thead-light"><tr><th class="pl-3">Personal</th><th>Documento</th><th>Correo</th><th>Teléfono</th><th>Cargo</th><th>Roles</th><th class="text-center">Estado</th><th class="text-right pr-3">Acciones</th></tr></thead>
                <tbody>
                    @forelse ($personal as $p)
                        <tr class="{{ $p->estado ? '' : 'text-muted' }}">
                            <td class="pl-3">
                                <img src="{{ $p->foto_url ?? $p->usuario?->adminlte_image() }}" class="img-circle mr-1" style="width: 30px; height: 30px; object-fit: cover" alt="">
                                <a href="{{ route('admin.usuarios.show', $p) }}" class="font-weight-bold">{{ $p->nombre_completo }}</a>
                            </td>
                            <td>{{ $p->tipo_documento }} {{ $p->numero_documento }}</td>
                            <td>{{ $p->usuario?->email }}</td>
                            <td>{{ $p->telefono ?? '—' }}</td>
                            <td>{{ $p->ocupacion ?? '—' }}</td>
                            <td>@foreach ($p->usuario?->roles ?? [] as $r)<span class="badge badge-info">{{ $r->name }}</span> @endforeach</td>
                            <td class="text-center">
                                <form method="POST" action="{{ route('admin.usuarios.estado', $p) }}">@csrf @method('PATCH')
                                    <button class="btn btn-xs btn-{{ $p->estado ? 'success' : 'secondary' }}" title="Cambiar estado">{{ $p->estado ? 'Activo' : 'Inactivo' }}</button></form>
                            </td>
                            <td class="text-right pr-3 text-nowrap">
                                <a href="{{ route('admin.usuarios.show', $p) }}" class="btn btn-xs btn-info" title="Ver / editar"><i class="fas fa-eye"></i></a>
                                <button class="btn btn-xs btn-danger" data-eliminar="{{ route('admin.usuarios.destroy', $p) }}" data-nombre="{{ $p->nombre_completo }}" title="Eliminar"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">Aún no hay personal registrado.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($personal->hasPages())<div class="card-footer">{{ $personal->links() }}</div>@endif
    </div>

    @if ($sinFicha->isNotEmpty())
        <div class="callout callout-info py-2">
            <p class="mb-0 small"><b>Usuarios sin ficha de personal:</b>
                @foreach ($sinFicha as $u){{ $u->name }} ({{ $u->email }}{{ $u->roles->isNotEmpty() ? ' · '.$u->roles->pluck('name')->implode(', ') : '' }})@if (! $loop->last), @endif @endforeach.
                Pueden ingresar al sistema; sus datos se editan desde "Mi perfil".</p>
        </div>
    @endif

    <div class="modal fade" id="modalNuevo" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <form method="POST" action="{{ route('admin.usuarios.store') }}" enctype="multipart/form-data" class="modal-content">
                @csrf
                <input type="hidden" name="_modal" value="modalNuevo">
                <div class="modal-header"><h5 class="modal-title"><i class="fas fa-user-plus"></i> Nuevo usuario</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
                <div class="modal-body" style="max-height: 70vh; overflow-y: auto">
                    @include('admin.usuarios._form', ['p' => new \App\Models\Personal(), 'usarOld' => old('_modal') === 'modalNuevo'])
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button><button class="btn btn-primary"><i class="fas fa-save"></i> Crear usuario</button></div>
            </form>
        </div>
    </div>
@endsection
