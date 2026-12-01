@extends('layouts.admin')

@section('title', 'Nuevo pedido')

@section('content_header')
    <x-admin.encabezado titulo="Nuevo pedido" icono="fas fa-cart-plus" :migas="['Pedidos' => route('admin.pedidos.index'), 'Nuevo' => null]" />
@endsection

@php
    // Catálogo para el formulario (precio con descuento vigente incluido)
    $catalogo = $productos->map(fn ($p) => [
        'id' => $p->id,
        'nombre' => $p->nombre.' ('.$p->sku.')',
        'stock' => $p->stock,
        'precio' => $p->precioFinal(),
        'variantes' => $p->variantes->where('activo', true)->values()->map(fn ($v) => ['id' => $v->id, 'nombre' => $v->nombre, 'stock' => $v->stock]),
    ]);
    $viejos = old('items', [['producto_id' => '', 'producto_variante_id' => '', 'cantidad' => 1]]);
@endphp

@section('contenido')
    <form method="POST" action="{{ route('admin.pedidos.store') }}" id="formPedido">
        @csrf
        <div class="row">
            <div class="col-lg-8">
                <div class="card card-outline card-primary">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-user"></i> Cliente</h3>
                        <div class="card-tools"><a href="{{ route('admin.clientes.index', ['nuevo' => 1]) }}" class="btn btn-tool" title="Registrar cliente"><i class="fas fa-user-plus"></i> Nuevo cliente</a></div>
                    </div>
                    <div class="card-body">
                        <select name="cliente_id" id="cliente" class="form-control" required>
                            <option value="">— Seleccionar cliente —</option>
                            @foreach ($clientes as $c)
                                <option value="{{ $c->id }}" data-direccion="{{ $c->direccion }}" data-distrito="{{ $c->distrito }}" @selected(old('cliente_id', $clienteElegido) == $c->id)>{{ $c->nombre }} — {{ $c->documento }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="card card-outline card-primary">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-boxes"></i> Productos</h3></div>
                    <div class="card-body p-0">
                        <table class="table table-sm mb-0" id="tablaItems">
                            <thead class="thead-light"><tr><th class="pl-3">Producto</th><th style="width: 220px">Variante</th><th style="width: 90px">Cant.</th><th class="text-right" style="width: 110px">Subtotal</th><th style="width: 40px"></th></tr></thead>
                            <tbody></tbody>
                        </table>
                        <div class="p-2"><button type="button" class="btn btn-sm btn-outline-primary" id="agregar"><i class="fas fa-plus"></i> Agregar producto</button></div>
                    </div>
                </div>

                <div class="card card-outline card-secondary">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-truck"></i> Entrega</h3></div>
                    <div class="card-body">
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label>Tarifa de envío</label>
                                <select name="tarifa_envio_id" id="tarifa" class="form-control">
                                    <option value="">Sin envío (recojo en tienda)</option>
                                    @foreach ($tarifas as $t)<option value="{{ $t->id }}" @selected(old('tarifa_envio_id') == $t->id)>{{ $t->descripcion }}{{ $t->gratis_desde !== null ? ' · gratis desde S/ '.number_format($t->gratis_desde, 0) : '' }}</option>@endforeach
                                </select>
                            </div>
                            <div class="form-group col-md-6">
                                <label>Distrito</label>
                                <input name="distrito" id="distrito" value="{{ old('distrito') }}" class="form-control">
                            </div>
                        </div>
                        <div class="form-group"><label>Dirección de entrega</label><input name="direccion_envio" id="direccion" value="{{ old('direccion_envio') }}" class="form-control"></div>
                        <div class="form-group"><label>Notas</label><textarea name="notas" rows="2" class="form-control">{{ old('notas') }}</textarea></div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card card-outline card-success" style="position: sticky; top: 70px;">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-receipt"></i> Resumen</h3></div>
                    <div class="card-body">
                        <div class="form-group">
                            <label>Plataforma de venta</label>
                            <select name="plataforma_id" class="form-control">
                                <option value="">—</option>
                                @foreach ($plataformas as $id => $n)<option value="{{ $id }}" @selected(old('plataforma_id') == $id)>{{ $n }}</option>@endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Cupón</label>
                            <input name="cupon" id="cupon" value="{{ old('cupon') }}" class="form-control text-uppercase" placeholder="Código">
                        </div>
                        <table class="table table-sm mb-2">
                            <tr><td>Subtotal</td><td class="text-right" id="rSubtotal">S/ 0.00</td></tr>
                            <tr class="text-success"><td>Descuento</td><td class="text-right" id="rDescuento">- S/ 0.00</td></tr>
                            <tr><td>Envío</td><td class="text-right" id="rEnvio">S/ 0.00</td></tr>
                            <tr class="h5"><th>Total</th><th class="text-right" id="rTotal">S/ 0.00</th></tr>
                        </table>
                        <div class="alert alert-warning py-1 px-2 small d-none" id="aviso"></div>
                        <div class="form-group">
                            <label>Método de pago</label>
                            <select name="metodo_pago_id" id="metodo" class="form-control">
                                <option value="">—</option>
                                @foreach ($metodos as $id => $n)<option value="{{ $id }}" @selected(old('metodo_pago_id') == $id)>{{ $n }}</option>@endforeach
                            </select>
                        </div>
                        <div class="custom-control custom-checkbox mb-2">
                            <input type="checkbox" class="custom-control-input" id="registrar_pago" name="registrar_pago" value="1" @checked(old('registrar_pago'))>
                            <label class="custom-control-label" for="registrar_pago">El cliente ya pagó (registrar el cobro)</label>
                        </div>
                        <input name="referencia_pago" value="{{ old('referencia_pago') }}" class="form-control form-control-sm mb-3" placeholder="N.° de operación (opcional)">
                        <button class="btn btn-success btn-block btn-lg"><i class="fas fa-check"></i> Registrar pedido</button>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('js')
<script>
    const catalogo = @json($catalogo);
    const viejos = @json(array_values($viejos));
    const urlCotizar = @json(route('admin.pedidos.cotizar'));
    let fila = 0;
    const soles = n => 'S/ ' + Number(n).toFixed(2);

    function agregarFila(datos = {}) {
        const i = fila++;
        const opciones = catalogo.map(p => `<option value="${p.id}">${$('<i>').text(p.nombre).html()} — stock ${p.stock}</option>`).join('');
        const tr = $(`<tr data-i="${i}">
            <td class="pl-3"><select name="items[${i}][producto_id]" class="form-control form-control-sm producto" required><option value="">— Producto —</option>${opciones}</select></td>
            <td><select name="items[${i}][producto_variante_id]" class="form-control form-control-sm variante"></select></td>
            <td><input type="number" min="1" name="items[${i}][cantidad]" value="${datos.cantidad || 1}" class="form-control form-control-sm cantidad" required></td>
            <td class="text-right subtotal">—</td>
            <td><button type="button" class="btn btn-xs btn-outline-danger quitar"><i class="fas fa-times"></i></button></td></tr>`);
        $('#tablaItems tbody').append(tr);
        tr.find('.producto').val(datos.producto_id || '');
        cargarVariantes(tr, datos.producto_variante_id);
    }

    function cargarVariantes(tr, elegida) {
        const p = catalogo.find(x => x.id == tr.find('.producto').val());
        const sel = tr.find('.variante').empty();
        if (!p || !p.variantes.length) { sel.prop('disabled', true).prop('required', false).append(new Option('—', '')); return; }
        sel.prop('disabled', false).prop('required', true).append(new Option('— Elegir —', ''));
        p.variantes.forEach(v => sel.append(new Option(v.nombre + ' (stock ' + v.stock + ')', v.id)));
        if (elegida) sel.val(elegida);
    }

    let temporizador;
    function cotizar() {
        clearTimeout(temporizador);
        if (!$('.producto').filter((i, el) => el.value).length) {
            $('#aviso').addClass('d-none');
            ['#rSubtotal', '#rEnvio', '#rTotal'].forEach(s => $(s).text(soles(0))); $('#rDescuento').text('- ' + soles(0));
            return;
        }
        temporizador = setTimeout(() => {
            $.post(urlCotizar, $('#formPedido').serialize())
                .done(r => {
                    $('#aviso').addClass('d-none');
                    $('#tablaItems tbody tr').each(function (n) {
                        const l = r.lineas[n];
                        $(this).find('.subtotal').html(l ? soles(l.subtotal) + '<div class="small text-muted">' + soles(l.precio) + ' c/u</div>' : '—');
                    });
                    $('#rSubtotal').text(soles(r.subtotal)); $('#rDescuento').text('- ' + soles(r.descuento));
                    $('#rEnvio').text(r.envio > 0 ? soles(r.envio) : (r.subtotal > 0 && $('#tarifa').val() ? 'Gratis' : soles(0)));
                    $('#rTotal').text(soles(r.total));
                })
                .fail(x => {
                    $('#aviso').removeClass('d-none').text(x.responseJSON?.error || 'Completa los productos.');
                    $('#rTotal').text('—');
                });
        }, 250);
    }

    $('#agregar').on('click', () => { agregarFila(); cotizar(); });
    $(document).on('change', '.producto', function () { cargarVariantes($(this).closest('tr')); cotizar(); });
    $(document).on('change input', '.variante, .cantidad, #tarifa, #cupon', cotizar);
    $(document).on('click', '.quitar', function () { if ($('#tablaItems tbody tr').length > 1) { $(this).closest('tr').remove(); cotizar(); } });
    $('#cliente').on('change', function () {
        const o = $(this).find(':selected');
        if (!$('#direccion').val()) $('#direccion').val(o.data('direccion') || '');
        if (!$('#distrito').val()) $('#distrito').val(o.data('distrito') || '');
    });
    $(function () { viejos.forEach(agregarFila); cotizar(); });
</script>
@endpush
