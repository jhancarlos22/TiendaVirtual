@extends('layouts.admin')

@section('title', 'Kárdex: '.$producto->nombre)

@section('content_header')
    <x-admin.encabezado :titulo="'Kárdex: '.$producto->nombre" icono="fas fa-history"
        :migas="['Productos' => route('admin.productos.index'), 'Inventario' => route('admin.productos.inventario.index'), 'Kárdex' => null]" />
@endsection

@section('contenido')
    <div class="card card-outline card-primary">
        <div class="card-header">
            <form method="GET" class="form-inline">
                <label class="mr-1 small">Desde</label><input type="date" name="desde" value="{{ request('desde') }}" class="form-control form-control-sm mr-2">
                <label class="mr-1 small">Hasta</label><input type="date" name="hasta" value="{{ request('hasta') }}" class="form-control form-control-sm mr-2">
                <button class="btn btn-sm btn-default"><i class="fas fa-filter"></i></button>
            </form>
            <div class="card-tools"><span class="badge badge-primary p-2">Stock actual: {{ $producto->stock }}</span></div>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-sm table-striped mb-0">
                <thead class="thead-light"><tr><th class="pl-3">Fecha</th><th>Tipo</th><th>Variante</th><th>Motivo</th><th>Referencia</th><th class="text-center">Cantidad</th><th class="text-center">Saldo</th><th>Usuario</th></tr></thead>
                <tbody>
                    @forelse ($movimientos as $m)
                        <tr>
                            <td class="pl-3">{{ \App\Support\Ajustes::fecha($m->created_at, true) }}</td>
                            <td><span class="badge badge-{{ ['entrada' => 'success', 'salida' => 'danger', 'ajuste' => 'info'][$m->tipo] }}">{{ ucfirst($m->tipo) }}</span></td>
                            <td class="small">{{ $m->variante?->nombre ?? '—' }}</td>
                            <td>{{ $m->motivo }}</td>
                            <td>{{ $m->referencia ?? '—' }}</td>
                            <td class="text-center font-weight-bold {{ $m->cantidad > 0 ? 'text-success' : 'text-danger' }}">{{ $m->cantidad > 0 ? '+' : '' }}{{ $m->cantidad }}</td>
                            <td class="text-center">{{ $m->stock_resultante }}</td>
                            <td class="small">{{ $m->usuario?->name ?? 'Sistema' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">Sin movimientos en este periodo.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($movimientos->hasPages())<div class="card-footer">{{ $movimientos->links() }}</div>@endif
    </div>
@endsection
