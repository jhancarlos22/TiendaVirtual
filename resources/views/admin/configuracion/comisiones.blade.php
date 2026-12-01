@extends('layouts.admin')

@section('title', 'Comisiones')

@section('content_header')
    <x-admin.encabezado titulo="Comisiones de vendedores" icono="fas fa-percentage" :migas="['Configuración' => route('admin.configuracion.index'), 'Comisiones' => null]" />
@endsection

@section('contenido')
    <div class="row">
        <div class="col-lg-4">
            <form method="POST" action="{{ route('admin.configuracion.ajustes.update', 'comisiones') }}" class="card card-outline card-primary">
                @csrf @method('PUT')
                <div class="card-header"><h3 class="card-title">Ajuste</h3></div>
                <div class="card-body">
                    <p class="small text-muted">{{ $def['descripcion'] }}</p>
                    @foreach ($def['campos'] as $campo => $c)
                        <x-admin.campo :nombre="$campo" :def="$c" :valor="old($campo, $valores[$campo])" />
                    @endforeach
                </div>
                <div class="card-footer text-right"><button class="btn btn-primary"><i class="fas fa-save"></i> Guardar</button></div>
            </form>
        </div>
        <div class="col-lg-8">
            <div class="card card-outline card-success">
                <div class="card-header">
                    <h3 class="card-title">Comisión por vendedor</h3>
                    <form method="GET" class="card-tools form-inline">
                        <input type="date" name="desde" value="{{ $desde }}" class="form-control form-control-sm mr-1">
                        <input type="date" name="hasta" value="{{ $hasta }}" class="form-control form-control-sm mr-1">
                        <button class="btn btn-sm btn-default"><i class="fas fa-filter"></i></button>
                    </form>
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0">
                        <thead class="thead-light"><tr><th class="pl-3">Vendedor</th><th class="text-center">Pedidos</th><th class="text-right">Ventas ({{ $valores['base'] }})</th><th class="text-right pr-3">Comisión ({{ rtrim(rtrim($valores['porcentaje'], '0'), '.') }}%)</th></tr></thead>
                        <tbody>
                            @forelse ($vendedores as $v)
                                <tr><td class="pl-3">{{ $v->name }}</td><td class="text-center">{{ $v->pedidos }}</td><td class="text-right">S/ {{ number_format($v->base_ventas, 2) }}</td><td class="text-right pr-3 font-weight-bold text-success">S/ {{ number_format($v->comision, 2) }}</td></tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-4">No hay ventas registradas por usuarios en este periodo.</td></tr>
                            @endforelse
                        </tbody>
                        @if ($vendedores->isNotEmpty())
                            <tfoot><tr class="font-weight-bold"><td class="pl-3">Total</td><td class="text-center">{{ $vendedores->sum('pedidos') }}</td><td class="text-right">S/ {{ number_format($vendedores->sum('base_ventas'), 2) }}</td><td class="text-right pr-3">S/ {{ number_format($vendedores->sum('comision'), 2) }}</td></tr></tfoot>
                        @endif
                    </table>
                </div>
                <div class="card-footer small text-muted">Se cuentan los pedidos que no están cancelados. El vendedor es el usuario que registró el pedido.</div>
            </div>
        </div>
    </div>
@endsection
