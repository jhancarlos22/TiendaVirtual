@extends('tienda.layout')

@section('titulo', 'Pedido '.$pedido->codigo)

@php
    $cancelado = $pedido->estado->devuelve_stock;
    $actual = $estados->search(fn ($e) => $e->id === $pedido->estado_pedido_id);
    $pagado = $pedido->pagado >= (float) $pedido->total;
    $seguimiento = $pedido->transportista?->urlSeguimiento($pedido->tracking);
@endphp

@push('css')<meta name="robots" content="noindex">@endpush

@section('contenido')
    <div class="container tp-pagina">
        @if ($nuevo)
            <div class="tp-gracias">
                <span class="tp-gracias-icono"><i class="fas fa-check"></i></span>
                <h1 class="tp-h1">¡Gracias por tu compra!</h1>
                <p class="lead mb-1">Tu pedido <b>{{ $pedido->codigo }}</b> fue registrado.</p>
                <p class="text-muted">Te enviamos el detalle a <b>{{ $pedido->cliente->email }}</b>. Guarda este enlace para seguir tu pedido.</p>
            </div>
        @else
            <h1 class="tp-h1 mb-1">Pedido {{ $pedido->codigo }}</h1>
            <p class="text-muted">Realizado el {{ $pedido->created_at->format('d/m/Y \a \l\a\s H:i') }}</p>
        @endif

        <div class="row">
            <div class="col-lg-8 mb-4">
                {{-- Estado --}}
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h2 class="h5 mb-0">Estado del pedido</h2>
                            <span class="badge badge-{{ $pedido->estado->color }} px-3 py-2">{{ $pedido->estado->nombre }}</span>
                        </div>
                        @if ($cancelado)
                            <p class="text-danger mb-0"><i class="fas fa-times-circle"></i> Este pedido fue {{ mb_strtolower($pedido->estado->nombre) }}.</p>
                        @else
                            <ol class="tp-linea-tiempo">
                                @foreach ($estados as $i => $e)
                                    <li class="{{ $actual !== false && $i <= $actual ? 'hecho' : '' }} {{ $i === $actual ? 'actual' : '' }}">
                                        <span class="tp-lt-punto">@if ($actual !== false && $i < $actual)<i class="fas fa-check"></i>@else{{ $i + 1 }}@endif</span>
                                        <span class="tp-lt-texto">{{ $e->nombre }}</span>
                                    </li>
                                @endforeach
                            </ol>
                        @endif
                        @if ($pedido->tracking)
                            <p class="mt-3 mb-0"><i class="fas fa-truck"></i> {{ $pedido->transportista?->nombre }} · Código de seguimiento: <b>{{ $pedido->tracking }}</b>
                                @if ($seguimiento)<a href="{{ $seguimiento }}" target="_blank" rel="noopener" class="ml-1">Rastrear envío <i class="fas fa-external-link-alt"></i></a>@endif
                            </p>
                        @endif
                    </div>
                </div>

                {{-- Pago --}}
                @if (! $cancelado && ! $pagado && $pedido->metodoPago)
                    <div class="card tp-pago-pendiente">
                        <div class="card-body">
                            <h2 class="h5"><i class="fas fa-wallet mr-1"></i> Completa tu pago: {{ $pedido->metodoPago->nombre }}</h2>
                            <p class="mb-2">Monto a pagar: <b class="h5">S/ {{ number_format($pedido->total - $pedido->pagado, 2) }}</b></p>
                            @if ($pedido->metodoPago->instrucciones)
                                <div class="tp-instrucciones">{!! nl2br(e($pedido->metodoPago->instrucciones)) !!}</div>
                            @endif
                            <p class="small text-muted mt-2 mb-0">Indica el código <b>{{ $pedido->codigo }}</b> al pagar. Confirmaremos tu pago y te avisaremos.</p>
                            @if ($whatsapp)
                                <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="btn btn-success mt-3"><i class="fab fa-whatsapp mr-1"></i> Enviar comprobante por WhatsApp</a>
                            @endif
                        </div>
                    </div>
                @elseif ($pagado)
                    <div class="alert alert-success"><i class="fas fa-check-circle"></i> Pago confirmado. ¡Gracias!</div>
                @endif

                {{-- Productos --}}
                <div class="card">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Productos</h2>
                        <ul class="tp-mini-lineas mb-0">
                            @foreach ($pedido->items as $item)
                                <li>
                                    <span class="tp-mini-img">@if ($item->producto?->imagen_url)<img src="{{ $item->producto->imagen_url }}" alt="">@else<i class="fas fa-image"></i>@endif<b>{{ $item->cantidad }}</b></span>
                                    <span class="flex-grow-1">{{ $item->descripcion }}<small class="d-block text-muted">S/ {{ number_format($item->precio, 2) }} c/u</small></span>
                                    <span>S/ {{ number_format($item->subtotal, 2) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card tp-resumen">
                    <div class="card-body">
                        <h2 class="h5 mb-3">Resumen</h2>
                        <dl class="tp-totales">
                            <dt>Subtotal</dt><dd>S/ {{ number_format($pedido->subtotal, 2) }}</dd>
                            @if ($pedido->descuento > 0)<dt class="text-success">Descuento</dt><dd class="text-success">- S/ {{ number_format($pedido->descuento, 2) }}</dd>@endif
                            <dt>Envío</dt><dd>{{ $pedido->envio > 0 ? 'S/ '.number_format($pedido->envio, 2) : 'Gratis' }}</dd>
                            <dt class="tp-total">Total</dt><dd class="tp-total">S/ {{ number_format($pedido->total, 2) }}</dd>
                        </dl>
                        <hr>
                        <h3 class="h6">Entrega</h3>
                        @if ($pedido->direccion_envio)
                            <p class="small mb-3"><i class="fas fa-truck text-muted"></i> {{ $pedido->direccion_envio }}@if ($pedido->distrito), {{ $pedido->distrito }}@endif
                                @if ($pedido->tarifaEnvio)<br><span class="text-muted">{{ $pedido->tarifaEnvio->zona?->nombre }} · {{ $pedido->tarifaEnvio->dias_min }}-{{ $pedido->tarifaEnvio->dias_max }} días</span>@endif</p>
                        @else
                            <p class="small mb-3"><i class="fas fa-store text-muted"></i> Recojo en tienda @if (\App\Support\Ajustes::get('tienda.direccion'))<br><span class="text-muted">{{ \App\Support\Ajustes::get('tienda.direccion') }}</span>@endif</p>
                        @endif
                        <h3 class="h6">Cliente</h3>
                        <p class="small mb-0">{{ $pedido->cliente->nombre }}<br><span class="text-muted">{{ $pedido->cliente->documento }}</span></p>
                    </div>
                </div>
                <div class="d-flex flex-column">
                    <button type="button" class="btn btn-default btn-sm mb-2" data-copiar="{{ $enlace }}"><i class="far fa-copy mr-1"></i> Copiar enlace de seguimiento</button>
                    <a href="{{ route('tienda.catalogo') }}" class="btn btn-link btn-sm">Seguir comprando</a>
                </div>
            </div>
        </div>
    </div>
@endsection
