@extends('layouts.admin')

@section('title', $cliente->nombre)

@section('content_header')
    <x-admin.encabezado :titulo="$cliente->nombre" icono="fas fa-user" :migas="['Clientes' => route('admin.clientes.index'), $cliente->nombre => null]" />
@endsection

@section('contenido')
    <div class="row">
        <div class="col-6 col-md-3"><x-adminlte-info-box title="Pedidos" :text="$stats['pedidos']" icon="fas fa-shopping-cart" icon-theme="primary" /></div>
        <div class="col-6 col-md-3"><x-adminlte-info-box title="Total comprado" :text="'S/ '.number_format($stats['total'], 2)" icon="fas fa-coins" icon-theme="success" /></div>
        <div class="col-6 col-md-3"><x-adminlte-info-box title="Última compra" :text="\App\Support\Ajustes::fecha($stats['ultimo'])" icon="fas fa-calendar" icon-theme="info" /></div>
        <div class="col-6 col-md-3"><x-adminlte-info-box title="Reclamos" :text="$stats['reclamos']" icon="fas fa-undo" icon-theme="danger" /></div>
    </div>
    <div class="row">
        <div class="col-lg-4">
            <div class="card card-outline card-primary">
                <div class="card-body">
                    <dl class="mb-0">
                        <dt>Documento</dt><dd>{{ $cliente->documento }}</dd>
                        <dt>Correo</dt><dd>{{ $cliente->email ?? '—' }}</dd>
                        <dt>Teléfono</dt><dd>{{ $cliente->telefono ?? '—' }}</dd>
                        <dt>Dirección</dt><dd>{{ collect([$cliente->direccion, $cliente->distrito, $cliente->provincia, $cliente->departamento])->filter()->implode(', ') ?: '—' }}</dd>
                        @if ($cliente->notas)<dt>Notas</dt><dd style="white-space: pre-line">{{ $cliente->notas }}</dd>@endif
                        <dt>Estado</dt><dd><span class="badge badge-{{ $cliente->activo ? 'success' : 'secondary' }}">{{ $cliente->activo ? 'Activo' : 'Inactivo' }}</span></dd>
                    </dl>
                </div>
                <div class="card-footer">
                    <a href="{{ route('admin.pedidos.create', ['cliente' => $cliente->id]) }}" class="btn btn-success btn-block"><i class="fas fa-cart-plus"></i> Nuevo pedido</a>
                    <button class="btn btn-warning btn-block" data-toggle="modal" data-target="#modalEditar"><i class="fas fa-edit"></i> Editar</button>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card card-outline card-secondary">
                <div class="card-header"><h3 class="card-title">Historial de pedidos</h3></div>
                <div class="card-body p-0">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="thead-light"><tr><th class="pl-3">Pedido</th><th>Fecha</th><th class="text-right">Total</th><th class="text-center pr-3">Estado</th></tr></thead>
                        <tbody>
                            @forelse ($pedidos as $p)
                                <tr>
                                    <td class="pl-3"><a href="{{ route('admin.pedidos.show', $p) }}">{{ $p->codigo }}</a></td>
                                    <td>{{ \App\Support\Ajustes::fecha($p->created_at, true) }}</td>
                                    <td class="text-right">S/ {{ number_format($p->total, 2) }}</td>
                                    <td class="text-center pr-3"><span class="badge badge-{{ $p->estado->color }}">{{ $p->estado->nombre }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">Todavía no tiene pedidos.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($pedidos->hasPages())<div class="card-footer">{{ $pedidos->links() }}</div>@endif
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalEditar" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <form method="POST" action="{{ route('admin.clientes.update', $cliente) }}" class="modal-content">
                @csrf @method('PUT')
                <input type="hidden" name="_modal" value="modalEditar">
                <div class="modal-header"><h5 class="modal-title">Editar cliente</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
                <div class="modal-body">@include('admin.clientes._form', ['usarOld' => old('_modal') === 'modalEditar'])</div>
                <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button><button class="btn btn-primary">Guardar</button></div>
            </form>
        </div>
    </div>
@endsection
