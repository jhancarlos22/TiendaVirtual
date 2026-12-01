@extends('layouts.admin')

@section('title', 'Devoluciones y reclamos')

@section('content_header')
    <x-admin.encabezado titulo="Devoluciones y reclamos" icono="fas fa-undo" :migas="['Pedidos' => route('admin.pedidos.index'), 'Devoluciones y reclamos' => null]" />
@endsection

@php use App\Models\Devolucion; @endphp

@section('contenido')
    <div class="mb-3">
        <a href="{{ route('admin.pedidos.devoluciones.index') }}" class="btn btn-sm {{ request('estado') ? 'btn-default' : 'btn-primary' }}">Todos</a>
        @foreach (Devolucion::ESTADOS as $k => [$texto, $color])
            <a href="{{ route('admin.pedidos.devoluciones.index', ['estado' => $k]) }}" class="btn btn-sm {{ request('estado') === $k ? 'btn-'.$color : 'btn-default' }}">{{ $texto }} <span class="badge badge-{{ $color }}">{{ $conteo[$k] ?? 0 }}</span></a>
        @endforeach
    </div>

    <div class="card card-outline card-primary">
        <div class="card-header">
            <form method="GET" class="form-inline float-left">
                <input type="hidden" name="estado" value="{{ request('estado') }}">
                <select name="tipo" class="form-control form-control-sm mr-1">
                    <option value="">Todos los tipos</option>
                    @foreach (Devolucion::TIPOS as $k => $t)<option value="{{ $k }}" @selected(request('tipo') === $k)>{{ $t }}</option>@endforeach
                </select>
                <input type="search" name="buscar" value="{{ request('buscar') }}" class="form-control form-control-sm mr-1" placeholder="Código, cliente o pedido">
                <button class="btn btn-sm btn-default"><i class="fas fa-search"></i></button>
            </form>
            <div class="card-tools"><button class="btn btn-sm btn-primary" data-toggle="modal" data-target="#modalNuevo"><i class="fas fa-plus"></i> Registrar</button></div>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead class="thead-light"><tr><th class="pl-3">Código</th><th>Fecha</th><th>Tipo</th><th>Cliente</th><th>Pedido</th><th>Motivo</th><th class="text-right">Reembolso</th><th class="text-center">Estado</th><th class="pr-3"></th></tr></thead>
                <tbody>
                    @forelse ($devoluciones as $d)
                        <tr>
                            <td class="pl-3"><a href="{{ route('admin.pedidos.devoluciones.show', $d) }}" class="font-weight-bold">{{ $d->codigo }}</a></td>
                            <td class="small">{{ \App\Support\Ajustes::fecha($d->created_at) }}</td>
                            <td>{{ Devolucion::TIPOS[$d->tipo] }}</td>
                            <td>{{ $d->cliente?->nombre }}</td>
                            <td>@if ($d->pedido)<a href="{{ route('admin.pedidos.show', $d->pedido) }}">{{ $d->pedido->codigo }}</a>@else — @endif</td>
                            <td class="small">{{ \Illuminate\Support\Str::limit($d->motivo, 40) }}</td>
                            <td class="text-right">{{ $d->monto_reembolso > 0 ? 'S/ '.number_format($d->monto_reembolso, 2) : '—' }}</td>
                            <td class="text-center"><span class="badge badge-{{ Devolucion::ESTADOS[$d->estado][1] }}">{{ Devolucion::ESTADOS[$d->estado][0] }}</span></td>
                            <td class="pr-3 text-right"><a href="{{ route('admin.pedidos.devoluciones.show', $d) }}" class="btn btn-xs btn-info"><i class="fas fa-eye"></i></a></td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted py-4">No hay casos registrados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($devoluciones->hasPages())<div class="card-footer">{{ $devoluciones->links() }}</div>@endif
    </div>

    <div class="modal fade" id="modalNuevo" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <form method="POST" action="{{ route('admin.pedidos.devoluciones.store') }}" class="modal-content">
                @csrf
                <input type="hidden" name="_modal" value="modalNuevo">
                <div class="modal-header"><h5 class="modal-title"><i class="fas fa-undo"></i> Registrar devolución, reclamo o queja</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group col-md-4"><label>Tipo</label>
                            <select name="tipo" class="form-control">@foreach (Devolucion::TIPOS as $k => $t)<option value="{{ $k }}" @selected(old('tipo') === $k)>{{ $t }}</option>@endforeach</select>
                        </div>
                        <div class="form-group col-md-8"><label>Pedido</label>
                            <select name="pedido_id" class="form-control" id="devPedido">
                                <option value="">— Sin pedido (indicar cliente) —</option>
                                @foreach ($pedidos as $p)<option value="{{ $p->id }}" @selected(old('pedido_id', $pedidoElegido) == $p->id)>{{ $p->codigo }} · {{ $p->cliente?->nombre }} · S/ {{ number_format($p->total, 2) }}</option>@endforeach
                            </select>
                        </div>
                    </div>
                    <div class="form-group" id="devCliente"><label>Cliente</label>
                        <select name="cliente_id" class="form-control">
                            <option value="">— Seleccionar —</option>
                            @foreach ($clientes as $id => $n)<option value="{{ $id }}" @selected(old('cliente_id') == $id)>{{ $n }}</option>@endforeach
                        </select>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-8"><label>Motivo <span class="text-danger">*</span></label><input name="motivo" value="{{ old('motivo') }}" class="form-control" placeholder="Ej.: Producto llegó dañado" required></div>
                        <div class="form-group col-md-4"><label>Monto a reembolsar (S/)</label><input type="number" step="0.01" min="0" name="monto_reembolso" value="{{ old('monto_reembolso') }}" class="form-control"></div>
                    </div>
                    <div class="form-group"><label>Detalle <span class="text-danger">*</span></label><textarea name="detalle" rows="4" class="form-control" required>{{ old('detalle') }}</textarea></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button><button class="btn btn-primary">Registrar</button></div>
            </form>
        </div>
    </div>
@endsection

@push('js')
<script>
    const alternar = () => $('#devCliente').toggle(!$('#devPedido').val());
    $('#devPedido').on('change', alternar); $(alternar);
    @if ($pedidoElegido && ! $errors->any()) $(() => $('#modalNuevo').modal('show')); @endif
</script>
@endpush
