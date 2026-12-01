@extends('layouts.admin')

@section('title', 'Mi perfil')

@section('content_header')
    <x-admin.encabezado titulo="Mi perfil" icono="fas fa-user-circle" :migas="['Mi perfil' => null]" />
@endsection

@section('contenido')
    <div class="row">
        <div class="col-md-6">
            <form method="POST" action="{{ route('admin.perfil.update') }}" enctype="multipart/form-data" class="card card-outline card-primary">
                @csrf @method('PUT')
                <div class="card-header"><h3 class="card-title">Mis datos</h3></div>
                <div class="card-body">
                    <div class="text-center mb-3">
                        <img src="{{ $usuario->adminlte_image() }}" class="img-circle elevation-2" style="width: 90px; height: 90px; object-fit: cover" alt="">
                        <div class="mt-2">@foreach ($usuario->roles as $r)<span class="badge badge-info">{{ $r->name }}</span> @endforeach</div>
                    </div>
                    <div class="form-group"><label>Nombre</label><input name="name" value="{{ old('name', $usuario->name) }}" class="form-control" required></div>
                    <div class="form-group"><label>Correo</label><input type="email" name="email" value="{{ old('email', $usuario->email) }}" class="form-control" required></div>
                    @if ($usuario->personal)
                        <div class="form-group"><label>Teléfono</label><input name="telefono" value="{{ old('telefono', $usuario->personal->telefono) }}" class="form-control"></div>
                        <div class="form-group"><label>Dirección</label><input name="direccion" value="{{ old('direccion', $usuario->personal->direccion) }}" class="form-control"></div>
                        <div class="form-group"><label>Foto</label><div class="custom-file"><input type="file" name="foto" accept="image/*" class="custom-file-input" id="foto"><label class="custom-file-label" for="foto">Elegir foto</label></div></div>
                    @endif
                </div>
                <div class="card-footer text-right"><button class="btn btn-primary"><i class="fas fa-save"></i> Guardar</button></div>
            </form>
        </div>
        <div class="col-md-6">
            <form method="POST" action="{{ route('admin.perfil.contrasena') }}" class="card card-outline card-warning">
                @csrf @method('PUT')
                <div class="card-header"><h3 class="card-title">Cambiar contraseña</h3></div>
                <div class="card-body">
                    <div class="form-group"><label>Contraseña actual</label><input type="password" name="current_password" class="form-control" required autocomplete="current-password"></div>
                    <div class="form-group"><label>Nueva contraseña</label><input type="password" name="password" class="form-control" required autocomplete="new-password"></div>
                    <div class="form-group"><label>Repetir nueva contraseña</label><input type="password" name="password_confirmation" class="form-control" required autocomplete="new-password"></div>
                </div>
                <div class="card-footer text-right"><button class="btn btn-warning"><i class="fas fa-key"></i> Cambiar contraseña</button></div>
            </form>
        </div>
    </div>
@endsection
