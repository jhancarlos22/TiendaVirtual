@extends('layouts.admin')

@section('title', 'Transacciones')

@section('content_header')
    <x-admin.encabezado titulo="Transacciones" icono="fas fa-exchange-alt" :migas="['Pagos' => null, 'Transacciones' => null]" />
@endsection

@section('contenido')
    <div class="row">
        <div class="col-6 col-md-3"><x-adminlte-info-box title="Cobrado" :text="'S/ '.number_format($totales['cobrado'], 2)" icon="fas fa-arrow-down" icon-theme="success" /></div>
        <div class="col-6 col-md-3"><x-adminlte-info-box title="Reembolsado" :text="'S/ '.number_format($totales['reembolsado'], 2)" icon="fas fa-arrow-up" icon-theme="danger" /></div>
        <div class="col-6 col-md-3"><x-adminlte-info-box title="Comisiones de pasarela" :text="'S/ '.number_format($totales['comisiones'], 2)" icon="fas fa-percent" icon-theme="warning" /></div>
        <div class="col-6 col-md-3"><x-adminlte-info-box title="Pendientes de aprobar" :text="$totales['pendientes']" icon="fas fa-hourglass-half" icon-theme="info" /></div>
    </div>
    <div class="card card-outline card-primary">
        <div class="card-header">
            <form method="GET" class="form-row">
                <div class="col-md-3 mb-1"><input type="search" name="buscar" value="{{ request('buscar') }}" class="form-control form-control-sm" placeholder="Pedido o n.° de operación"></div>
                <div class="col-md-2 mb-1"><select name="metodo" class="form-control form-control-sm"><option value="">Todos los métodos</option>@foreach ($metodos as $id => $n)<option value="{{ $id }}" @selected(request('metodo') == $id)>{{ $n }}</option>@endforeach</select></div>
                <div class="col-md-2 mb-1"><select name="estado" class="form-control form-control-sm"><option value="">Todos los estados</option>@foreach (['aprobada' => 'Aprobada', 'pendiente' => 'Pendiente', 'rechazada' => 'Rechazada'] as $k => $t)<option value="{{ $k }}" @selected(request('estado') === $k)>{{ $t }}</option>@endforeach</select></div>
                <div class="col-md-2 mb-1"><input type="date" name="desde" value="{{ request('desde') }}" class="form-control form-control-sm"></div>
                <div class="col-md-2 mb-1"><input type="date" name="hasta" value="{{ request('hasta') }}" class="form-control form-control-sm"></div>
                <div class="col-md-1 mb-1"><button class="btn btn-sm btn-default btn-block"><i class="fas fa-filter"></i></button></div>
            </form>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead class="thead-light"><tr><th class="pl-3">Fecha</th><th>Pedido</th><th>Cliente</th><th>Tipo</th><th>Método / pasarela</th><th>Referencia</th><th class="text-right">Monto</th><th class="text-right">Comisión</th><th class="text-center">Estado</th><th class="pr-3"></th></tr></thead>
                <tbody>
                    @forelse ($transacciones as $t)
                        <tr>
                            <td class="pl-3 small">{{ \App\Support\Ajustes::fecha($t->created_at, true) }}</td>
                            <td><a href="{{ route('admin.pedidos.show', $t->pedido) }}">{{ $t->pedido->codigo }}</a></td>
                            <td>{{ $t->pedido->cliente?->nombre }}</td>
                            <td>{{ $t->tipo === 'cobro' ? 'Cobro' : 'Reembolso' }}</td>
                            <td class="small">{{ $t->metodoPago?->nombre ?? '—' }}{{ $t->pasarela ? ' · '.$t->pasarela->nombre : '' }}</td>
                            <td>{{ $t->referencia ?? '—' }}</td>
                            <td class="text-right {{ $t->tipo === 'reembolso' ? 'text-danger' : '' }}">{{ $t->tipo === 'reembolso' ? '-' : '' }}S/ {{ number_format($t->monto, 2) }}</td>
                            <td class="text-right text-muted">S/ {{ number_format($t->comision, 2) }}</td>
                            <td class="text-center"><span class="badge badge-{{ \App\Models\Transaccion::ESTADOS[$t->estado] }}">{{ ucfirst($t->estado) }}</span></td>
                            <td class="pr-3 text-right text-nowrap">
                                @if ($t->estado === 'pendiente')
                                    @foreach (['aprobada' => ['success', 'check'], 'rechazada' => ['danger', 'times']] as $estado => [$color, $icono])
                                        <form method="POST" action="{{ route('admin.pagos.transacciones.update', $t) }}" class="d-inline">@csrf @method('PUT')
                                            <input type="hidden" name="estado" value="{{ $estado }}"><button class="btn btn-xs btn-{{ $color }}" title="{{ ucfirst($estado) }}"><i class="fas fa-{{ $icono }}"></i></button></form>
                                    @endforeach
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="10" class="text-center text-muted py-4">No hay transacciones. Se registran desde el detalle de cada pedido.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($transacciones->hasPages())<div class="card-footer">{{ $transacciones->links() }}</div>@endif
    </div>
@endsection
