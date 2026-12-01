@extends('layouts.admin')

@section('title', 'Productos')

@section('content_header')
    <x-admin.encabezado titulo="Productos" icono="fas fa-box" :migas="['Productos' => null]" />
@endsection

@section('contenido')
    <div class="card card-outline card-primary">
        <div class="card-header">
            <form method="GET" class="form-row align-items-center">
                <div class="col-md mb-1" style="min-width: 200px"><input type="search" name="buscar" value="{{ request('buscar') }}" class="form-control form-control-sm" placeholder="Buscar por nombre o SKU"></div>
                <div class="col-md-2 mb-1">
                    <select name="categoria" class="form-control form-control-sm">
                        <option value="">Todas las categorías</option>
                        @foreach ($categorias as $id => $nombre)<option value="{{ $id }}" @selected(request('categoria') == $id)>{{ $nombre }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-2 mb-1">
                    <select name="marca" class="form-control form-control-sm">
                        <option value="">Todas las marcas</option>
                        @foreach ($marcas as $id => $nombre)<option value="{{ $id }}" @selected(request('marca') == $id)>{{ $nombre }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-2 mb-1">
                    <select name="estado" class="form-control form-control-sm">
                        <option value="">Activos e inactivos</option>
                        <option value="activos" @selected(request('estado') === 'activos')>Solo activos</option>
                        <option value="inactivos" @selected(request('estado') === 'inactivos')>Solo inactivos</option>
                    </select>
                </div>
                <div class="col-md-auto mb-1 text-right text-nowrap">
                    <button class="btn btn-sm btn-default"><i class="fas fa-filter"></i> Filtrar</button>
                    <a href="{{ route('admin.productos.exportar', request()->query()) }}" class="btn btn-sm btn-default" title="Descargar el listado filtrado para Excel"><i class="fas fa-file-excel text-success"></i> Excel</a>
                    <a href="{{ route('admin.productos.create') }}" class="btn btn-sm btn-primary"><i class="fas fa-plus"></i> Nuevo</a>
                </div>
            </form>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-hover table-sm mb-0">
                <thead class="thead-light">
                    <tr>
                        <th class="pl-3" style="width: 56px"></th><th>Producto</th><th>Categoría</th><th class="text-right">Precio</th>
                        <th class="text-center">Stock</th><th class="text-center">Estado</th><th class="text-right pr-3">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($productos as $p)
                        <tr>
                            <td class="pl-3">
                                @if ($p->imagen_url)<img src="{{ $p->imagen_url }}" class="thumb" alt="">
                                @else<div class="thumb d-flex align-items-center justify-content-center text-muted"><i class="fas fa-image"></i></div>@endif
                            </td>
                            <td>
                                <a href="{{ route('admin.productos.show', $p) }}" class="font-weight-bold">{{ $p->nombre }}</a>
                                @if ($p->destacado)<i class="fas fa-star text-warning" title="Destacado"></i>@endif
                                <div class="small text-muted">{{ $p->sku }} {{ $p->marca ? '· '.$p->marca->nombre : '' }} {{ $p->variantes_count ? '· '.$p->variantes_count.' variantes' : '' }}</div>
                            </td>
                            <td>{{ $p->categoria?->nombre }}</td>
                            <td class="text-right">S/ {{ number_format($p->precio, 2) }}</td>
                            <td class="text-center">
                                <span class="badge badge-{{ $p->stock <= 0 ? 'danger' : ($p->stock <= $p->stock_minimo ? 'warning' : 'success') }}">{{ $p->stock }}</span>
                            </td>
                            <td class="text-center"><span class="badge badge-{{ $p->activo ? 'success' : 'secondary' }}">{{ $p->activo ? 'Activo' : 'Inactivo' }}</span></td>
                            <td class="text-right pr-3 text-nowrap">
                                <a href="{{ route('admin.productos.show', $p) }}" class="btn btn-xs btn-info" title="Ver"><i class="fas fa-eye"></i></a>
                                <a href="{{ route('admin.productos.edit', $p) }}" class="btn btn-xs btn-warning" title="Editar"><i class="fas fa-edit"></i></a>
                                <button class="btn btn-xs btn-danger" title="Eliminar" data-eliminar="{{ route('admin.productos.destroy', $p) }}" data-nombre="{{ $p->nombre }}"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No hay productos. <a href="{{ route('admin.productos.create') }}">Registra el primero</a>.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($productos->hasPages())<div class="card-footer">{{ $productos->links() }}</div>@endif
    </div>
@endsection
