@extends('layouts.admin')

@section('title', 'Roles y permisos')

@section('content_header')
    <x-admin.encabezado titulo="Roles y permisos" icono="fas fa-user-shield" :migas="['Usuarios' => route('admin.usuarios.index'), 'Roles y permisos' => null]" />
@endsection

@section('contenido')
    <div class="callout callout-info py-2"><p class="mb-0 small">Marca los módulos del menú a los que accede cada rol. <b>ADMINISTRADOR</b> siempre tiene acceso a todo. Un usuario con varios roles suma los permisos de todos.</p></div>
    <div class="card card-outline card-primary">
        <div class="card-body p-0 table-responsive">
            <table class="table table-sm table-bordered mb-0 text-center">
                <thead class="thead-light">
                    <tr>
                        <th class="text-left pl-3">Módulo</th>
                        @foreach ($roles as $rol)
                            <th>{{ $rol->name }}<div class="small text-muted font-weight-normal">{{ $rol->users_count }} usuario(s)</div></th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($modulos as $permiso => $texto)
                        <tr>
                            <td class="text-left pl-3">{{ $texto }}</td>
                            @foreach ($roles as $rol)
                                <td>
                                    @if ($rol->name === 'ADMINISTRADOR')
                                        <i class="fas fa-check text-success"></i>
                                    @else
                                        <input type="checkbox" form="rol{{ $rol->id }}" name="permisos[]" value="{{ $permiso }}" @checked($rol->permissions->contains('name', $permiso)) style="width: 18px; height: 18px">
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                    <tr class="bg-light">
                        <td class="text-left pl-3"><b>Acciones</b></td>
                        @foreach ($roles as $rol)
                            <td class="text-nowrap">
                                @if ($rol->name !== 'ADMINISTRADOR')
                                    <form id="rol{{ $rol->id }}" method="POST" action="{{ route('admin.usuarios.roles.update', $rol) }}" class="d-inline">@csrf @method('PUT')
                                        <input type="hidden" name="name" value="{{ $rol->name }}">
                                        <button class="btn btn-xs btn-primary"><i class="fas fa-save"></i> Guardar</button></form>
                                    <button class="btn btn-xs btn-danger" data-eliminar="{{ route('admin.usuarios.roles.destroy', $rol) }}" data-nombre="{{ $rol->name }}"><i class="fas fa-trash"></i></button>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card card-outline card-success" style="max-width: 520px">
        <div class="card-header"><h3 class="card-title">Nuevo rol</h3></div>
        <form method="POST" action="{{ route('admin.usuarios.roles.store') }}" class="card-body">
            @csrf
            <div class="form-group"><label>Nombre del rol</label><input name="name" class="form-control text-uppercase" placeholder="Ej.: SUPERVISOR" required></div>
            <label>Módulos</label>
            @foreach ($modulos as $permiso => $texto)
                <div class="custom-control custom-checkbox"><input type="checkbox" class="custom-control-input" id="n{{ $loop->index }}" name="permisos[]" value="{{ $permiso }}"><label class="custom-control-label" for="n{{ $loop->index }}">{{ $texto }}</label></div>
            @endforeach
            <button class="btn btn-success mt-3"><i class="fas fa-plus"></i> Crear rol</button>
        </form>
    </div>
@endsection
