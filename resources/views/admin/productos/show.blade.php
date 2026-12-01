@extends('layouts.admin')

@section('title', $producto->nombre)

@section('content_header')
    <x-admin.encabezado :titulo="$producto->nombre" icono="fas fa-box" :migas="['Productos' => route('admin.productos.index'), $producto->sku => null]" />
@endsection

@section('contenido')
    <div class="row">
        <div class="col-lg-4">
            <div class="card card-outline card-primary">
                <div class="card-body">
                    @if ($producto->imagen_url)
                        <img src="{{ $producto->imagen_url }}" class="img-fluid rounded mb-3" alt="">
                    @endif
                    <h4 class="mb-1">{{ $producto->nombre }}</h4>
                    <p class="text-muted mb-2">{{ $producto->sku }} · {{ $producto->categoria?->ruta }}</p>
                    <span class="badge badge-{{ $producto->activo ? 'success' : 'secondary' }}">{{ $producto->activo ? 'Activo' : 'Inactivo' }}</span>
                    @if ($producto->destacado)<span class="badge badge-warning">Destacado</span>@endif
                    <ul class="list-group list-group-unbordered mt-3 mb-3">
                        <li class="list-group-item">Precio <b class="float-right">S/ {{ number_format($producto->precio, 2) }}</b></li>
                        @if ($descuento)
                            <li class="list-group-item text-success">Con descuento «{{ $descuento->nombre }}» <b class="float-right">S/ {{ number_format($producto->precioFinal(), 2) }}</b></li>
                        @endif
                        <li class="list-group-item">Costo <b class="float-right">S/ {{ number_format($producto->precio_compra, 2) }}</b></li>
                        <li class="list-group-item">Margen <b class="float-right">{{ $producto->margen !== null ? $producto->margen.'%' : '—' }}</b></li>
                        <li class="list-group-item">Stock <b class="float-right">{{ $producto->stock }} {{ $producto->unidad?->abreviatura }}</b></li>
                        <li class="list-group-item">Stock mínimo <b class="float-right">{{ $producto->stock_minimo }}</b></li>
                        <li class="list-group-item">Marca <b class="float-right">{{ $producto->marca?->nombre ?? '—' }}</b></li>
                    </ul>
                    <a href="{{ route('admin.productos.edit', $producto) }}" class="btn btn-warning btn-block"><i class="fas fa-edit"></i> Editar</a>
                    <a href="{{ route('admin.productos.inventario.kardex', $producto) }}" class="btn btn-default btn-block"><i class="fas fa-history"></i> Ver kárdex</a>
                </div>
            </div>
            @if ($producto->descripcion)
                <div class="card"><div class="card-body"><p class="mb-0" style="white-space: pre-line">{{ $producto->descripcion }}</p></div></div>
            @endif
        </div>

        <div class="col-lg-8">
            {{-- Variantes --}}
            <div class="card card-outline card-info">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-sliders-h"></i> Variantes</h3>
                    <div class="card-tools">
                        <button class="btn btn-sm btn-info" data-toggle="modal" data-target="#modalGenerar" @disabled($atributos->isEmpty())><i class="fas fa-magic"></i> Generar variantes</button>
                    </div>
                </div>
                <div class="card-body p-0">
                    @if ($atributos->isEmpty())
                        <p class="p-3 mb-0 text-muted">Para crear variantes primero registra atributos con valores en <a href="{{ route('admin.productos.atributos.index') }}">Atributos y variantes</a>.</p>
                    @endif
                    @if ($producto->variantes->isNotEmpty())
                        <table class="table table-sm mb-0">
                            <thead class="thead-light"><tr><th class="pl-3">Variante</th><th>SKU</th><th class="text-right">Precio</th><th class="text-center">Stock</th><th></th></tr></thead>
                            <tbody>
                                @foreach ($producto->variantes as $v)
                                    <tr class="{{ $v->activo ? '' : 'text-muted' }}">
                                        <td class="pl-3">
                                            @foreach ($v->valores as $val)
                                                <span class="badge badge-light border">@if ($val->color)<span class="badge-color" style="background: {{ $val->color }}"></span>@endif {{ $val->valor }}</span>
                                            @endforeach
                                            @unless ($v->activo)<small>(inactiva)</small>@endunless
                                        </td>
                                        <td><small>{{ $v->sku }}</small></td>
                                        <td class="text-right">S/ {{ number_format($v->precio_venta, 2) }}</td>
                                        <td class="text-center"><span class="badge badge-{{ $v->stock > 0 ? 'success' : 'danger' }}">{{ $v->stock }}</span></td>
                                        <td class="text-right pr-3 text-nowrap">
                                            <button class="btn btn-xs btn-warning" data-toggle="modal" data-target="#modalVariante{{ $v->id }}"><i class="fas fa-edit"></i></button>
                                            <button class="btn btn-xs btn-danger" data-eliminar="{{ route('admin.productos.variantes.destroy', $v) }}" data-nombre="{{ $v->sku }}"><i class="fas fa-trash"></i></button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @elseif ($atributos->isNotEmpty())
                        <p class="p-3 mb-0 text-muted">Este producto no tiene variantes; su stock se controla como un solo artículo.</p>
                    @endif
                </div>
            </div>

            {{-- Últimos movimientos --}}
            <div class="card card-outline card-secondary">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-history"></i> Últimos movimientos de stock</h3></div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0">
                        <thead class="thead-light"><tr><th class="pl-3">Fecha</th><th>Tipo</th><th>Motivo</th><th class="text-center">Cantidad</th><th class="text-center">Stock</th><th>Usuario</th></tr></thead>
                        <tbody>
                            @forelse ($producto->movimientos as $m)
                                <tr>
                                    <td class="pl-3 small">{{ \App\Support\Ajustes::fecha($m->created_at, true) }}</td>
                                    <td><span class="badge badge-{{ ['entrada' => 'success', 'salida' => 'danger', 'ajuste' => 'info'][$m->tipo] }}">{{ ucfirst($m->tipo) }}</span></td>
                                    <td class="small">{{ $m->motivo }} {{ $m->referencia ? '('.$m->referencia.')' : '' }}</td>
                                    <td class="text-center {{ $m->cantidad > 0 ? 'text-success' : 'text-danger' }}">{{ $m->cantidad > 0 ? '+' : '' }}{{ $m->cantidad }}</td>
                                    <td class="text-center">{{ $m->stock_resultante }}</td>
                                    <td class="small">{{ $m->usuario?->name ?? 'Sistema' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-3">Sin movimientos.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Generar variantes --}}
    <div class="modal fade" id="modalGenerar" tabindex="-1">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('admin.productos.variantes.generar', $producto) }}" class="modal-content">
                @csrf
                <input type="hidden" name="_modal" value="modalGenerar">
                <div class="modal-header"><h5 class="modal-title"><i class="fas fa-magic"></i> Generar variantes</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
                <div class="modal-body">
                    <p class="small text-muted">Marca los valores y se creará una variante por cada combinación (por ejemplo, 3 tallas × 2 colores = 6 variantes). Las combinaciones que ya existen no se repiten.</p>
                    @foreach ($atributos as $a)
                        <div class="form-group">
                            <label>{{ $a->nombre }}</label>
                            <div>
                                @foreach ($a->valores as $val)
                                    <div class="custom-control custom-checkbox custom-control-inline">
                                        <input type="checkbox" class="custom-control-input" id="val{{ $val->id }}" name="valores[]" value="{{ $val->id }}">
                                        <label class="custom-control-label" for="val{{ $val->id }}">@if ($val->color)<span class="badge-color" style="background: {{ $val->color }}"></span>@endif {{ $val->valor }}</label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button><button class="btn btn-info">Generar</button></div>
            </form>
        </div>
    </div>

    @foreach ($producto->variantes as $v)
        <div class="modal fade" id="modalVariante{{ $v->id }}" tabindex="-1">
            <div class="modal-dialog">
                <form method="POST" action="{{ route('admin.productos.variantes.update', $v) }}" class="modal-content">
                    @csrf @method('PUT')
                    <input type="hidden" name="_modal" value="modalVariante{{ $v->id }}">
                    <div class="modal-header"><h5 class="modal-title">Variante: {{ $v->nombre }}</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
                    <div class="modal-body">
                        <div class="form-group"><label>SKU</label><input name="sku" value="{{ $v->sku }}" class="form-control text-uppercase" required></div>
                        <div class="form-row">
                            <div class="form-group col-6"><label>Precio (S/)</label><input type="number" step="0.01" min="0" name="precio" value="{{ $v->precio }}" class="form-control" placeholder="{{ number_format($producto->precio, 2) }}"><small class="text-muted">Vacío = precio del producto.</small></div>
                            <div class="form-group col-6"><label>Stock</label><input type="number" min="0" name="stock" value="{{ $v->stock }}" class="form-control" required><small class="text-muted">Queda registrado en el kárdex.</small></div>
                        </div>
                        <div class="custom-control custom-switch"><input type="checkbox" class="custom-control-input" id="act{{ $v->id }}" name="activo" value="1" @checked($v->activo)><label class="custom-control-label" for="act{{ $v->id }}">Activa</label></div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button><button class="btn btn-primary">Guardar</button></div>
                </form>
            </div>
        </div>
    @endforeach
@endsection
