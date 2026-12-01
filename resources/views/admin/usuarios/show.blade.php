@extends('layouts.admin')

@section('title', $personal->nombre_completo)

@section('content_header')
    <x-admin.encabezado :titulo="$personal->nombre_completo" icono="fas fa-id-card" :migas="['Usuarios' => route('admin.usuarios.index'), $personal->nombre_completo => null]" />
@endsection

@section('contenido')
    <div class="row">
        <div class="col-lg-3">
            <div class="card card-primary card-outline">
                <div class="card-body box-profile text-center">
                    <img class="profile-user-img img-fluid img-circle" style="width: 110px; height: 110px; object-fit: cover" src="{{ $personal->foto_url ?? $personal->usuario?->adminlte_image() }}" alt="">
                    <h3 class="profile-username">{{ $personal->nombre_completo }}</h3>
                    <p class="text-muted mb-1">{{ $personal->ocupacion ?? 'Sin cargo' }}</p>
                    @foreach ($personal->usuario?->roles ?? [] as $r)<span class="badge badge-info">{{ $r->name }}</span>@endforeach
                    <ul class="list-group list-group-unbordered my-3 text-left">
                        <li class="list-group-item">Estado <span class="float-right badge badge-{{ $personal->estado ? 'success' : 'secondary' }}">{{ $personal->estado ? 'Activo' : 'Inactivo' }}</span></li>
                        @if ($ventas)
                            <li class="list-group-item">Pedidos registrados <b class="float-right">{{ $ventas['pedidos'] }}</b></li>
                            <li class="list-group-item">Total vendido <b class="float-right">S/ {{ number_format($ventas['total'], 2) }}</b></li>
                        @endif
                        <li class="list-group-item">Registrado <b class="float-right">{{ \App\Support\Ajustes::fecha($personal->created_at) }}</b></li>
                    </ul>
                    <form method="POST" action="{{ route('admin.usuarios.estado', $personal) }}">@csrf @method('PATCH')
                        <button class="btn btn-block btn-{{ $personal->estado ? 'outline-secondary' : 'success' }}">{{ $personal->estado ? 'Desactivar acceso' : 'Activar acceso' }}</button></form>
                </div>
            </div>
        </div>
        <div class="col-lg-9">
            <form method="POST" action="{{ route('admin.usuarios.update', $personal) }}" enctype="multipart/form-data" class="card card-outline card-warning">
                @csrf @method('PUT')
                <input type="hidden" name="_modal" value="editar">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-edit"></i> Editar datos</h3></div>
                <div class="card-body">@include('admin.usuarios._form', ['p' => $personal, 'usarOld' => old('_modal') === 'editar'])</div>
                <div class="card-footer text-right"><button class="btn btn-warning"><i class="fas fa-save"></i> Guardar cambios</button></div>
            </form>
        </div>
    </div>
@endsection
