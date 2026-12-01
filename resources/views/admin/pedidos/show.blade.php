@extends('layouts.admin')

@section('title', 'Pedido '.$pedido->codigo)

@section('content_header')
    <x-admin.encabezado :titulo="'Pedido '.$pedido->codigo" icono="fas fa-receipt" :migas="['Pedidos' => route('admin.pedidos.index'), $pedido->codigo => null]">
        <span class="badge badge-{{ $pedido->estado->color }} p-2">{{ $pedido->estado->nombre }}</span>
        <span class="text-muted ml-2">{{ \App\Support\Ajustes::fecha($pedido->created_at, true) }}{{ $pedido->vendedor ? ' · registrado por '.$pedido->vendedor->name : '' }}</span>
        <div class="float-right">
            <div class="btn-group">
                <a href="{{ route('admin.pedidos.comprobante', $pedido) }}" target="_blank" class="btn btn-sm btn-default"><i class="fas fa-print"></i> Comprobante{{ $pedido->comprobante ? ' '.$pedido->comprobante : '' }}</a>
                <button type="button" class="btn btn-sm btn-default dropdown-toggle dropdown-toggle-split" data-toggle="dropdown"></button>
                <div class="dropdown-menu dropdown-menu-right">
                    @unless ($pedido->comprobante)
                        <h6 class="dropdown-header">Emitir como</h6>
                        @foreach (\App\Services\Facturacion::TIPOS as $t => $texto)
                            <a class="dropdown-item" target="_blank" href="{{ route('admin.pedidos.comprobante', [$pedido, 'tipo' => $t]) }}">{{ ucfirst(mb_strtolower($texto)) }}</a>
                        @endforeach
                        <div class="dropdown-divider"></div>
                    @endunless
                    <a class="dropdown-item" target="_blank" href="{{ route('admin.pedidos.comprobante', [$pedido, 'formato' => 'a4']) }}">Formato A4</a>
                    <a class="dropdown-item" target="_blank" href="{{ route('admin.pedidos.comprobante', [$pedido, 'formato' => 'ticket']) }}">Formato ticket</a>
                </div>
            </div>
            <a href="{{ route('admin.pedidos.devoluciones.index', ['pedido' => $pedido->id]) }}" class="btn btn-sm btn-outline-danger"><i class="fas fa-undo"></i> Devolución / reclamo</a>
        </div>
    </x-admin.encabezado>
@endsection

@section('contenido')
    <div class="row">
        <div class="col-lg-8">
            <div class="card card-outline card-primary">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-boxes"></i> Productos</h3></div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0">
                        <thead class="thead-light"><tr><th class="pl-3">Descripción</th><th class="text-center">Cant.</th><th class="text-right">P. unit.</th><th class="text-right pr-3">Subtotal</th></tr></thead>
                        <tbody>
                            @foreach ($pedido->items as $i)
                                <tr>
                                    <td class="pl-3">
                                        @if ($i->producto)<a href="{{ route('admin.productos.show', $i->producto) }}">{{ $i->descripcion }}</a>@else{{ $i->descripcion }}@endif
                                    </td>
                                    <td class="text-center">{{ $i->cantidad }}</td>
                                    <td class="text-right">S/ {{ number_format($i->precio, 2) }}</td>
                                    <td class="text-right pr-3">S/ {{ number_format($i->subtotal, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr><td colspan="3" class="text-right">Subtotal</td><td class="text-right pr-3">S/ {{ number_format($pedido->subtotal, 2) }}</td></tr>
                            @if ($pedido->descuento > 0)
                                <tr class="text-success"><td colspan="3" class="text-right">Descuento {{ $pedido->cupon ? '(cupón '.$pedido->cupon->codigo.')' : '' }}</td><td class="text-right pr-3">- S/ {{ number_format($pedido->descuento, 2) }}</td></tr>
                            @endif
                            <tr><td colspan="3" class="text-right">Envío {{ $pedido->tarifaEnvio ? '('.$pedido->tarifaEnvio->zona?->nombre.' · '.$pedido->tarifaEnvio->nombre.')' : '' }}</td><td class="text-right pr-3">{{ $pedido->envio > 0 ? 'S/ '.number_format($pedido->envio, 2) : 'Gratis / sin envío' }}</td></tr>
                            <tr class="h5"><th colspan="3" class="text-right">Total</th><th class="text-right pr-3">S/ {{ number_format($pedido->total, 2) }}</th></tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            {{-- Pagos --}}
            <div class="card card-outline card-success">
                <div class="card-header">
                    <h3 class="card-title"><i class="fas fa-credit-card"></i> Pagos</h3>
                    <div class="card-tools">
                        <span class="mr-2">Pagado: <b class="text-success">S/ {{ number_format($pedido->pagado, 2) }}</b> · Saldo: <b class="{{ $pedido->saldo > 0 ? 'text-danger' : 'text-success' }}">S/ {{ number_format($pedido->saldo, 2) }}</b></span>
                        <button class="btn btn-sm btn-success" data-toggle="modal" data-target="#modalPago"><i class="fas fa-plus"></i> Registrar pago</button>
                    </div>
                </div>
                <div class="card-body p-0">
                    <table class="table table-sm mb-0">
                        <thead class="thead-light"><tr><th class="pl-3">Fecha</th><th>Tipo</th><th>Método</th><th>Referencia</th><th class="text-right">Monto</th><th class="text-right">Comisión</th><th class="text-center pr-3">Estado</th></tr></thead>
                        <tbody>
                            @forelse ($pedido->transacciones as $t)
                                <tr>
                                    <td class="pl-3 small">{{ \App\Support\Ajustes::fecha($t->created_at, true) }}</td>
                                    <td>{{ $t->tipo === 'cobro' ? 'Cobro' : 'Reembolso' }}</td>
                                    <td>{{ $t->metodoPago?->nombre ?? '—' }}</td>
                                    <td>{{ $t->referencia ?? '—' }}</td>
                                    <td class="text-right {{ $t->tipo === 'reembolso' ? 'text-danger' : '' }}">{{ $t->tipo === 'reembolso' ? '-' : '' }}S/ {{ number_format($t->monto, 2) }}</td>
                                    <td class="text-right text-muted">S/ {{ number_format($t->comision, 2) }}</td>
                                    <td class="text-center pr-3"><span class="badge badge-{{ \App\Models\Transaccion::ESTADOS[$t->estado] }}">{{ ucfirst($t->estado) }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted py-3">Aún no hay pagos registrados.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Historial --}}
            <div class="card card-outline card-secondary">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-stream"></i> Historial</h3></div>
                <div class="card-body">
                    <div class="timeline timeline-inverse mb-0">
                        @foreach ($pedido->historial as $h)
                            <div>
                                <i class="fas fa-circle bg-{{ $h->estado->color }}"></i>
                                <div class="timeline-item">
                                    <span class="time"><i class="far fa-clock"></i> {{ \App\Support\Ajustes::fecha($h->created_at, true) }}</span>
                                    <h3 class="timeline-header border-0"><b>{{ $h->estado->nombre }}</b> {{ $h->usuario ? '· '.$h->usuario->name : '' }}
                                        @if ($h->comentario)<div class="small text-muted mt-1">{{ $h->comentario }}</div>@endif</h3>
                                </div>
                            </div>
                        @endforeach
                        <div><i class="far fa-clock bg-gray"></i></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card card-outline card-info">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-user"></i> Cliente</h3></div>
                <div class="card-body">
                    <a href="{{ route('admin.clientes.show', $pedido->cliente) }}" class="h5 d-block mb-1">{{ $pedido->cliente->nombre }}</a>
                    <div class="text-muted small">{{ $pedido->cliente->documento }}</div>
                    @if ($pedido->cliente->email)<div><i class="fas fa-envelope text-muted mr-1"></i>{{ $pedido->cliente->email }}</div>@endif
                    @if ($pedido->cliente->telefono)
                        @php $tel = preg_replace('/\D/', '', $pedido->cliente->telefono); $tel = strlen($tel) === 9 ? '51'.$tel : $tel; @endphp
                        <div><i class="fas fa-phone text-muted mr-1"></i>{{ $pedido->cliente->telefono }}
                            <a href="https://wa.me/{{ $tel }}?text={{ rawurlencode('Hola '.$pedido->cliente->nombre.', te escribimos por tu pedido '.$pedido->codigo) }}" target="_blank" class="text-success ml-1" title="WhatsApp"><i class="fab fa-whatsapp"></i></a></div>
                    @endif
                    <hr class="my-2">
                    <div class="small"><b>Plataforma:</b> {{ $pedido->plataforma?->nombre ?? '—' }}</div>
                    <div class="small"><b>Método de pago:</b> {{ $pedido->metodoPago?->nombre ?? '—' }}</div>
                </div>
            </div>

            <div class="card card-outline card-warning">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-exchange-alt"></i> Cambiar estado</h3></div>
                <form method="POST" action="{{ route('admin.pedidos.estado', $pedido) }}" class="card-body">
                    @csrf @method('PUT')
                    <select name="estado_pedido_id" class="form-control mb-2">
                        @foreach ($estados as $e)
                            <option value="{{ $e->id }}" @selected($pedido->estado_pedido_id === $e->id)>{{ $e->nombre }}{{ $e->devuelve_stock ? ' (repone stock)' : '' }}{{ $e->notificar_cliente ? ' ✉' : '' }}</option>
                        @endforeach
                    </select>
                    <input name="comentario" class="form-control mb-2" placeholder="Comentario (opcional)">
                    <button class="btn btn-warning btn-block">Actualizar estado</button>
                </form>
            </div>

            <div class="card card-outline card-secondary">
                <div class="card-header"><h3 class="card-title"><i class="fas fa-truck"></i> Envío</h3></div>
                <form method="POST" action="{{ route('admin.pedidos.envio', $pedido) }}" class="card-body">
                    @csrf @method('PUT')
                    <div class="form-group">
                        <label class="small mb-0">Transportista</label>
                        <select name="transportista_id" class="form-control form-control-sm">
                            <option value="">— Propio —</option>
                            @foreach ($transportistas as $id => $n)<option value="{{ $id }}" @selected($pedido->transportista_id === $id)>{{ $n }}</option>@endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="small mb-0">Código de seguimiento</label>
                        <input name="tracking" value="{{ $pedido->tracking }}" class="form-control form-control-sm">
                        @if ($pedido->url_seguimiento)<a href="{{ $pedido->url_seguimiento }}" target="_blank" class="small"><i class="fas fa-external-link-alt"></i> Rastrear envío</a>@endif
                    </div>
                    <div class="form-group"><label class="small mb-0">Dirección</label><input name="direccion_envio" value="{{ $pedido->direccion_envio }}" class="form-control form-control-sm"></div>
                    <div class="form-group"><label class="small mb-0">Distrito</label><input name="distrito" value="{{ $pedido->distrito }}" class="form-control form-control-sm"></div>
                    <div class="form-group"><label class="small mb-0">Notas</label><textarea name="notas" rows="2" class="form-control form-control-sm">{{ $pedido->notas }}</textarea></div>
                    <button class="btn btn-secondary btn-block btn-sm">Guardar envío</button>
                </form>
            </div>

            @if ($pedido->devoluciones->isNotEmpty())
                <div class="card card-outline card-danger">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-undo"></i> Devoluciones y reclamos</h3></div>
                    <ul class="list-group list-group-flush">
                        @foreach ($pedido->devoluciones as $d)
                            <a href="{{ route('admin.pedidos.devoluciones.show', $d) }}" class="list-group-item list-group-item-action">
                                {{ $d->codigo }} · {{ \App\Models\Devolucion::TIPOS[$d->tipo] }}
                                <span class="badge badge-{{ \App\Models\Devolucion::ESTADOS[$d->estado][1] }} float-right">{{ \App\Models\Devolucion::ESTADOS[$d->estado][0] }}</span>
                            </a>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    </div>

    <div class="modal fade" id="modalPago" tabindex="-1">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('admin.pagos.transacciones.store') }}" class="modal-content">
                @csrf
                <input type="hidden" name="pedido_id" value="{{ $pedido->id }}">
                <input type="hidden" name="_modal" value="modalPago">
                <div class="modal-header"><h5 class="modal-title"><i class="fas fa-credit-card"></i> Registrar pago</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
                <div class="modal-body">
                    <div class="form-row">
                        <div class="form-group col-6"><label>Tipo</label><select name="tipo" class="form-control"><option value="cobro">Cobro</option><option value="reembolso">Reembolso</option></select></div>
                        <div class="form-group col-6"><label>Monto (S/) <span class="text-danger">*</span></label><input type="number" step="0.01" min="0.01" name="monto" value="{{ old('monto', $pedido->saldo > 0 ? $pedido->saldo : '') }}" class="form-control" required></div>
                    </div>
                    <div class="form-group"><label>Método de pago</label>
                        <select name="metodo_pago_id" class="form-control">
                            @foreach ($metodos as $id => $n)<option value="{{ $id }}" @selected($pedido->metodo_pago_id === $id)>{{ $n }}</option>@endforeach
                        </select>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-6"><label>N.° de operación</label><input name="referencia" class="form-control"></div>
                        <div class="form-group col-6"><label>Estado</label><select name="estado" class="form-control"><option value="aprobada">Aprobada</option><option value="pendiente">Pendiente de verificar</option></select></div>
                    </div>
                    <div class="form-group"><label>Notas</label><input name="notas" class="form-control"></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button><button class="btn btn-success">Registrar</button></div>
            </form>
        </div>
    </div>
@endsection
