@extends('layouts.admin')

@section('title', 'Pedidos')

@section('content_header')
    <x-admin.encabezado titulo="Pedidos" icono="fas fa-shopping-cart" :migas="['Pedidos' => null]" />
@endsection

@section('contenido')
    {{-- Accesos por estado --}}
    <div class="mb-3">
        <a href="{{ route('admin.pedidos.index') }}" class="btn btn-sm {{ request('estado') ? 'btn-default' : 'btn-primary' }} mb-1">Todos</a>
        @foreach ($estados as $e)
            <a href="{{ route('admin.pedidos.index', ['estado' => $e->id]) }}" class="btn btn-sm mb-1 {{ request('estado') == $e->id ? 'btn-'.$e->color : 'btn-default' }}">
                {{ $e->nombre }} <span class="badge badge-{{ $e->color }} {{ request('estado') == $e->id ? 'badge-light' : '' }}">{{ $e->pedidos_count }}</span>
            </a>
        @endforeach
    </div>

    <div class="card card-outline card-primary">
        <div class="card-header">
            <form method="GET" class="form-row align-items-end">
                <input type="hidden" name="estado" value="{{ request('estado') }}">
                <div class="col-md mb-1" style="min-width: 200px"><input type="search" name="buscar" value="{{ request('buscar') }}" class="form-control form-control-sm" placeholder="Código, comprobante, cliente o documento"></div>
                <div class="col-md-2 mb-1">
                    <select name="plataforma" class="form-control form-control-sm">
                        <option value="">Todas las plataformas</option>
                        @foreach ($plataformas as $id => $n)<option value="{{ $id }}" @selected(request('plataforma') == $id)>{{ $n }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-2 mb-1"><input type="date" name="desde" value="{{ request('desde') }}" class="form-control form-control-sm" title="Desde"></div>
                <div class="col-md-2 mb-1"><input type="date" name="hasta" value="{{ request('hasta') }}" class="form-control form-control-sm" title="Hasta"></div>
                <div class="col-md-auto mb-1 text-right text-nowrap">
                    <button class="btn btn-sm btn-default"><i class="fas fa-filter"></i></button>
                    <a href="{{ route('admin.pedidos.exportar', request()->query()) }}" class="btn btn-sm btn-default" title="Descargar el listado filtrado para Excel"><i class="fas fa-file-excel text-success"></i> Excel</a>
                    <a href="{{ route('admin.pedidos.create') }}" class="btn btn-sm btn-primary"><i class="fas fa-plus"></i> Nuevo pedido</a>
                </div>
            </form>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-hover table-sm mb-0">
                <thead class="thead-light">
                    <tr><th class="pl-3">Pedido</th><th>Fecha</th><th>Cliente</th><th>Plataforma</th><th class="text-center">Ítems</th><th class="text-right">Total</th><th class="text-center">Estado</th><th class="pr-3"></th></tr>
                </thead>
                <tbody>
                    @forelse ($pedidos as $p)
                        <tr>
                            <td class="pl-3"><a href="{{ route('admin.pedidos.show', $p) }}" class="font-weight-bold">{{ $p->codigo }}</a>
                                @if ($p->comprobante)<div class="small text-muted">{{ $p->comprobante }}</div>@endif</td>
                            <td class="small">{{ \App\Support\Ajustes::fecha($p->created_at, true) }}</td>
                            <td>{{ $p->cliente?->nombre }}</td>
                            <td class="small">{{ $p->plataforma?->nombre ?? '—' }}</td>
                            <td class="text-center">{{ $p->items_count }}</td>
                            <td class="text-right font-weight-bold">S/ {{ number_format($p->total, 2) }}</td>
                            <td class="text-center"><span class="badge badge-{{ $p->estado->color }}">{{ $p->estado->nombre }}</span></td>
                            <td class="pr-3 text-right"><a href="{{ route('admin.pedidos.show', $p) }}" class="btn btn-xs btn-info"><i class="fas fa-eye"></i></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No hay pedidos con estos filtros.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($pedidos->hasPages())<div class="card-footer">{{ $pedidos->links() }}</div>@endif
    </div>
@endsection
