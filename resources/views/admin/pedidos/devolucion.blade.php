@extends('layouts.admin')

@php use App\Models\Devolucion; @endphp
@section('title', $devolucion->codigo)

@section('content_header')
    <x-admin.encabezado :titulo="Devolucion::TIPOS[$devolucion->tipo].' '.$devolucion->codigo" icono="fas fa-undo"
        :migas="['Pedidos' => route('admin.pedidos.index'), 'Devoluciones' => route('admin.pedidos.devoluciones.index'), $devolucion->codigo => null]">
        <span class="badge badge-{{ Devolucion::ESTADOS[$devolucion->estado][1] }} p-2">{{ Devolucion::ESTADOS[$devolucion->estado][0] }}</span>
    </x-admin.encabezado>
@endsection

@section('contenido')
    <div class="row">
        <div class="col-lg-7">
            <div class="card card-outline card-primary">
                <div class="card-header"><h3 class="card-title">Detalle del caso</h3></div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Cliente</dt><dd class="col-sm-8"><a href="{{ route('admin.clientes.show', $devolucion->cliente) }}">{{ $devolucion->cliente->nombre }}</a> <span class="text-muted">{{ $devolucion->cliente->documento }}</span></dd>
                        <dt class="col-sm-4">Pedido</dt><dd class="col-sm-8">@if ($devolucion->pedido)<a href="{{ route('admin.pedidos.show', $devolucion->pedido) }}">{{ $devolucion->pedido->codigo }}</a> · S/ {{ number_format($devolucion->pedido->total, 2) }} · <span class="badge badge-{{ $devolucion->pedido->estado->color }}">{{ $devolucion->pedido->estado->nombre }}</span>@else — @endif</dd>
                        <dt class="col-sm-4">Registrado</dt><dd class="col-sm-8">{{ \App\Support\Ajustes::fecha($devolucion->created_at, true) }} {{ $devolucion->usuario ? 'por '.$devolucion->usuario->name : '' }}</dd>
                        <dt class="col-sm-4">Motivo</dt><dd class="col-sm-8">{{ $devolucion->motivo }}</dd>
                        <dt class="col-sm-4">Detalle</dt><dd class="col-sm-8" style="white-space: pre-line">{{ $devolucion->detalle }}</dd>
                        @if ($devolucion->respuesta)
                            <dt class="col-sm-4">Respuesta</dt><dd class="col-sm-8" style="white-space: pre-line">{{ $devolucion->respuesta }}<div class="small text-muted">{{ \App\Support\Ajustes::fecha($devolucion->respondido_en, true) }}</div></dd>
                        @endif
                        @if ($devolucion->reponer_stock)<dt class="col-sm-4">Stock</dt><dd class="col-sm-8 text-success"><i class="fas fa-check"></i> Los productos ya volvieron al inventario.</dd>@endif
                    </dl>
                </div>
            </div>
            @if ($devolucion->pedido)
                <div class="card">
                    <div class="card-header"><h3 class="card-title">Productos del pedido</h3></div>
                    <table class="table table-sm mb-0">
                        @foreach ($devolucion->pedido->items as $i)
                            <tr><td class="pl-3">{{ $i->descripcion }}</td><td class="text-center">{{ $i->cantidad }}</td><td class="text-right pr-3">S/ {{ number_format($i->subtotal, 2) }}</td></tr>
                        @endforeach
                    </table>
                </div>
            @endif
        </div>
        <div class="col-lg-5">
            <div class="card card-outline card-warning">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-reply"></i> Atender</h3></div>
                <form method="POST" action="{{ route('admin.pedidos.devoluciones.update', $devolucion) }}" class="card-body">
                    @csrf @method('PUT')
                    <div class="form-group"><label>Estado</label>
                        <select name="estado" class="form-control">@foreach (Devolucion::ESTADOS as $k => [$t]) <option value="{{ $k }}" @selected($devolucion->estado === $k)>{{ $t }}</option>@endforeach</select>
                    </div>
                    <div class="form-group"><label>Respuesta al cliente</label><textarea name="respuesta" rows="5" class="form-control">{{ old('respuesta', $devolucion->respuesta) }}</textarea>
                        <small class="text-muted">Si cambias la respuesta y el cliente tiene correo, se le envía con la plantilla "Respuesta a devolución o reclamo".</small></div>
                    <div class="form-group"><label>Monto a reembolsar (S/)</label><input type="number" step="0.01" min="0" name="monto_reembolso" value="{{ $devolucion->monto_reembolso }}" class="form-control"></div>
                    @if ($devolucion->pedido)
                        @unless ($devolucion->reponer_stock)
                            <div class="custom-control custom-checkbox"><input type="checkbox" class="custom-control-input" id="reponer" name="reponer_stock" value="1"><label class="custom-control-label" for="reponer">Reponer al inventario los productos del pedido (solo si el estado es "Aprobado")</label></div>
                        @endunless
                        <div class="custom-control custom-checkbox mb-3"><input type="checkbox" class="custom-control-input" id="reembolso" name="registrar_reembolso" value="1"><label class="custom-control-label" for="reembolso">Registrar el reembolso en los pagos del pedido</label></div>
                    @endif
                    <button class="btn btn-warning btn-block">Guardar</button>
                </form>
            </div>
        </div>
    </div>
@endsection
