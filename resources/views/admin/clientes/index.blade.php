@extends('layouts.admin')

@section('title', 'Clientes')

@section('content_header')
    <x-admin.encabezado titulo="Clientes" icono="fas fa-users" :migas="['Clientes' => null]" />
@endsection

@section('contenido')
    <div class="card card-outline card-primary">
        <div class="card-header">
            <form method="GET" class="form-inline float-left">
                <input type="search" name="buscar" value="{{ request('buscar') }}" class="form-control form-control-sm mr-1" placeholder="Nombre, documento, correo o teléfono" style="min-width: 260px">
                <select name="estado" class="form-control form-control-sm mr-1">
                    <option value="">Activos</option><option value="inactivos" @selected(request('estado') === 'inactivos')>Inactivos</option><option value="todos" @selected(request('estado') === 'todos')>Todos</option>
                </select>
                <button class="btn btn-sm btn-default"><i class="fas fa-search"></i></button>
            </form>
            <div class="card-tools"><a href="{{ route('admin.clientes.exportar', request()->query()) }}" class="btn btn-sm btn-default" title="Descargar el listado filtrado para Excel"><i class="fas fa-file-excel text-success"></i> Excel</a>
                    <button class="btn btn-sm btn-primary" data-toggle="modal" data-target="#modalNuevo"><i class="fas fa-user-plus"></i> Nuevo cliente</button></div>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead class="thead-light"><tr><th class="pl-3">Cliente</th><th>Documento</th><th>Contacto</th><th>Distrito</th><th class="text-center">Pedidos</th><th class="text-right">Comprado</th><th class="text-right pr-3">Acciones</th></tr></thead>
                <tbody>
                    @forelse ($clientes as $c)
                        <tr class="{{ $c->activo ? '' : 'text-muted' }}">
                            <td class="pl-3"><a href="{{ route('admin.clientes.show', $c) }}" class="font-weight-bold">{{ $c->nombre }}</a> @unless ($c->activo)<span class="badge badge-secondary">Inactivo</span>@endunless</td>
                            <td>{{ $c->documento }}</td>
                            <td class="small">{{ $c->email }}<br>{{ $c->telefono }}</td>
                            <td>{{ $c->distrito ?? '—' }}</td>
                            <td class="text-center">{{ $c->pedidos_count }}</td>
                            <td class="text-right">S/ {{ number_format($c->pedidos_sum_total ?? 0, 2) }}</td>
                            <td class="text-right pr-3 text-nowrap">
                                <a href="{{ route('admin.pedidos.create', ['cliente' => $c->id]) }}" class="btn btn-xs btn-success" title="Nuevo pedido"><i class="fas fa-cart-plus"></i></a>
                                <button class="btn btn-xs btn-warning" data-toggle="modal" data-target="#modal{{ $c->id }}" title="Editar"><i class="fas fa-edit"></i></button>
                                <button class="btn btn-xs btn-danger" data-eliminar="{{ route('admin.clientes.destroy', $c) }}" data-nombre="{{ $c->nombre }}" title="Eliminar"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No hay clientes.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($clientes->hasPages())<div class="card-footer">{{ $clientes->links() }}</div>@endif
    </div>

    @foreach ($clientes->getCollection()->concat([new \App\Models\Cliente(['activo' => true])]) as $cliente)
        @php $idModal = $cliente->exists ? 'modal'.$cliente->id : 'modalNuevo'; $usarOld = old('_modal') === $idModal; @endphp
        <div class="modal fade" id="{{ $idModal }}" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <form method="POST" action="{{ $cliente->exists ? route('admin.clientes.update', $cliente) : route('admin.clientes.store') }}" class="modal-content">
                    @csrf
                    @if ($cliente->exists) @method('PUT') @endif
                    <input type="hidden" name="_modal" value="{{ $idModal }}">
                    @if (! $cliente->exists && request('nuevo'))<input type="hidden" name="volver" value="pedido">@endif
                    <div class="modal-header"><h5 class="modal-title"><i class="fas fa-user"></i> {{ $cliente->exists ? 'Editar cliente' : 'Nuevo cliente' }}</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
                    <div class="modal-body">@include('admin.clientes._form')</div>
                    <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button><button class="btn btn-primary"><i class="fas fa-save"></i> Guardar</button></div>
                </form>
            </div>
        </div>
    @endforeach
@endsection

@if (request('nuevo') && ! $errors->any())
    @push('js')<script>$(() => $('#modalNuevo').modal('show'));</script>@endpush
@endif
