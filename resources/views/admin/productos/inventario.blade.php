@extends('layouts.admin')

@section('title', 'Inventario')

@section('content_header')
    <x-admin.encabezado titulo="Inventario / Stock" icono="fas fa-warehouse" :migas="['Productos' => route('admin.productos.index'), 'Inventario' => null]" />
@endsection

@section('contenido')
    <div class="row">
        <div class="col-6 col-md-3"><x-adminlte-small-box :title="$resumen['total']" text="Productos" icon="fas fa-box" theme="info" :url="route('admin.productos.inventario.index')" url-text="Ver todos" /></div>
        <div class="col-6 col-md-3"><x-adminlte-small-box :title="$resumen['bajo']" text="Stock bajo" icon="fas fa-exclamation-triangle" theme="warning" :url="route('admin.productos.inventario.index', ['filtro' => 'bajo'])" url-text="Ver" /></div>
        <div class="col-6 col-md-3"><x-adminlte-small-box :title="$resumen['agotado']" text="Agotados" icon="fas fa-times-circle" theme="danger" :url="route('admin.productos.inventario.index', ['filtro' => 'agotado'])" url-text="Ver" /></div>
        <div class="col-6 col-md-3"><x-adminlte-small-box :title="'S/ '.number_format($resumen['valor'], 0)" text="Valor del inventario (costo)" icon="fas fa-coins" theme="success" /></div>
    </div>

    <div class="card card-outline card-primary">
        <div class="card-header">
            <form method="GET" class="form-row">
                <input type="hidden" name="filtro" value="{{ request('filtro') }}">
                <div class="col-md-5 mb-1"><input type="search" name="buscar" value="{{ request('buscar') }}" class="form-control form-control-sm" placeholder="Buscar por nombre o SKU"></div>
                <div class="col-md-3 mb-1">
                    <select name="categoria" class="form-control form-control-sm">
                        <option value="">Todas las categorías</option>
                        @foreach ($categorias as $id => $n)<option value="{{ $id }}" @selected(request('categoria') == $id)>{{ $n }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-4 mb-1 text-right">
                    <button class="btn btn-sm btn-default"><i class="fas fa-filter"></i> Filtrar</button>
                    <button type="button" class="btn btn-sm btn-primary" data-toggle="modal" data-target="#modalMovimiento"><i class="fas fa-exchange-alt"></i> Registrar movimiento</button>
                </div>
            </form>
        </div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead class="thead-light"><tr><th class="pl-3">Producto</th><th>Categoría</th><th class="text-center">Stock</th><th class="text-center">Mínimo</th><th class="text-right">Costo unit.</th><th class="text-right pr-3">Acciones</th></tr></thead>
                <tbody>
                    @forelse ($productos as $p)
                        <tr>
                            <td class="pl-3"><a href="{{ route('admin.productos.show', $p) }}" class="font-weight-bold">{{ $p->nombre }}</a><div class="small text-muted">{{ $p->sku }}</div>
                                @foreach ($p->variantes as $v)
                                    <span class="badge badge-{{ $v->stock > 0 ? 'light' : 'danger' }} border">{{ $v->nombre }}: {{ $v->stock }}</span>
                                @endforeach
                            </td>
                            <td>{{ $p->categoria?->nombre }}</td>
                            <td class="text-center"><span class="badge badge-{{ $p->stock <= 0 ? 'danger' : ($p->stock <= $p->stock_minimo ? 'warning' : 'success') }} p-2">{{ $p->stock }}</span></td>
                            <td class="text-center text-muted">{{ $p->stock_minimo }}</td>
                            <td class="text-right">S/ {{ number_format($p->precio_compra, 2) }}</td>
                            <td class="text-right pr-3 text-nowrap">
                                <button class="btn btn-xs btn-primary" onclick="movimiento({{ $p->id }})" title="Movimiento"><i class="fas fa-exchange-alt"></i></button>
                                <a href="{{ route('admin.productos.inventario.kardex', $p) }}" class="btn btn-xs btn-default" title="Kárdex"><i class="fas fa-history"></i></a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No hay productos con ese filtro.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($productos->hasPages())<div class="card-footer">{{ $productos->links() }}</div>@endif
    </div>

    <div class="modal fade" id="modalMovimiento" tabindex="-1">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('admin.productos.inventario.ajustar') }}" class="modal-content">
                @csrf
                <input type="hidden" name="_modal" value="modalMovimiento">
                <div class="modal-header"><h5 class="modal-title"><i class="fas fa-exchange-alt"></i> Movimiento de inventario</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
                <div class="modal-body">
                    <div class="form-group">
                        <label>Producto <span class="text-danger">*</span></label>
                        <select name="producto_id" id="movProducto" class="form-control" required>
                            <option value="">— Seleccionar —</option>
                            @foreach ($listaProductos as $p)
                                <option value="{{ $p->id }}" data-variantes='@json($p->variantes->map(fn ($v) => ['id' => $v->id, 'texto' => $v->nombre.' (stock '.$v->stock.')']))' @selected(old('producto_id') == $p->id)>{{ $p->nombre }} — stock {{ $p->stock }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group d-none" id="grupoVariante">
                        <label>Variante <span class="text-danger">*</span></label>
                        <select name="producto_variante_id" id="movVariante" class="form-control"></select>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-6">
                            <label>Tipo</label>
                            <select name="tipo" class="form-control">
                                <option value="entrada" @selected(old('tipo') === 'entrada')>Entrada (suma)</option>
                                <option value="salida" @selected(old('tipo') === 'salida')>Salida (resta)</option>
                                <option value="ajuste" @selected(old('tipo') === 'ajuste')>Ajuste (fijar stock exacto)</option>
                            </select>
                        </div>
                        <div class="form-group col-6"><label>Cantidad <span class="text-danger">*</span></label><input type="number" min="0" name="cantidad" value="{{ old('cantidad') }}" class="form-control" required></div>
                    </div>
                    <div class="form-group"><label>Motivo <span class="text-danger">*</span></label><input name="motivo" value="{{ old('motivo') }}" class="form-control" placeholder="Ej.: Compra a proveedor, merma, conteo físico" required></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button><button class="btn btn-primary">Registrar</button></div>
            </form>
        </div>
    </div>
@endsection

@push('js')
<script>
    function cargarVariantes() {
        const opcion = $('#movProducto option:selected');
        const variantes = opcion.data('variantes') || [];
        $('#movVariante').empty();
        variantes.forEach(v => $('#movVariante').append(new Option(v.texto, v.id)));
        $('#grupoVariante').toggleClass('d-none', variantes.length === 0);
        $('#movVariante').prop('required', variantes.length > 0);
    }
    function movimiento(id) { $('#movProducto').val(id); cargarVariantes(); $('#modalMovimiento').modal('show'); }
    $('#movProducto').on('change', cargarVariantes);
    $(cargarVariantes);
</script>
@endpush
