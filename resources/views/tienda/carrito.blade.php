@extends('tienda.layout')

@section('titulo', 'Carrito')

@section('contenido')
    <div class="container tp-pagina">
        <h1 class="tp-h1 mb-4">Tu carrito</h1>

        @if (! $resumen)
            <div class="tp-vacio">
                <i class="fas fa-shopping-bag"></i>
                <h3>Tu carrito está vacío</h3>
                <p>Agrega productos desde el catálogo.</p>
                <a href="{{ route('tienda.catalogo') }}" class="btn btn-primary">Ir al catálogo</a>
            </div>
        @else
            <div class="row">
                <div class="col-lg-8 mb-4">
                    <div class="card">
                        <ul class="list-group list-group-flush">
                            @foreach ($resumen['lineas'] as $l)
                                <li class="list-group-item tp-linea">
                                    <a href="{{ route('tienda.producto', $l['producto']) }}" class="tp-linea-img">
                                        @if ($l['producto']->imagen_url)<img src="{{ $l['producto']->imagen_url }}" alt="">@else<span class="tp-sin-img"><i class="fas fa-image"></i></span>@endif
                                    </a>
                                    <div class="tp-linea-info">
                                        <a href="{{ route('tienda.producto', $l['producto']) }}" class="font-weight-bold text-body">{{ $l['producto']->nombre }}</a>
                                        @if ($l['variante'])<div class="small text-muted">{{ $l['variante']->nombre }}</div>@endif
                                        <div class="small text-muted">S/ {{ number_format($l['precio'], 2) }} c/u</div>
                                        @if ($l['cantidad'] > $l['stock'])
                                            <div class="small text-danger"><i class="fas fa-exclamation-triangle"></i> Solo hay {{ $l['stock'] }} disponibles.</div>
                                        @endif
                                    </div>
                                    <form method="POST" action="{{ route('tienda.carrito.actualizar', $l['clave']) }}" class="tp-cantidad tp-cantidad-sm" data-auto>
                                        @csrf @method('PATCH')
                                        <button type="button" data-menos aria-label="Menos">−</button>
                                        <input type="number" name="cantidad" value="{{ $l['cantidad'] }}" min="0" max="{{ \App\Support\Carrito::MAXIMO_POR_LINEA }}" aria-label="Cantidad">
                                        <button type="button" data-mas aria-label="Más">+</button>
                                    </form>
                                    <div class="tp-linea-total">S/ {{ number_format($l['subtotal'], 2) }}</div>
                                    <form method="POST" action="{{ route('tienda.carrito.quitar', $l['clave']) }}">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-link text-muted p-1" title="Quitar" aria-label="Quitar {{ $l['producto']->nombre }}"><i class="far fa-trash-alt"></i></button>
                                    </form>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    <a href="{{ route('tienda.catalogo') }}" class="btn btn-link px-0 mt-2"><i class="fas fa-arrow-left"></i> Seguir comprando</a>
                </div>

                <div class="col-lg-4">
                    <div class="card tp-resumen">
                        <div class="card-body">
                            <h2 class="h5 mb-3">Resumen</h2>
                            <form method="POST" action="{{ route('tienda.carrito.cupon') }}" class="mb-3">
                                @csrf
                                @if ($resumen['cupon'])
                                    <div class="d-flex justify-content-between align-items-center tp-cupon-ok">
                                        <span><i class="fas fa-ticket-alt"></i> {{ $resumen['cupon']->codigo }}</span>
                                        <button class="btn btn-sm btn-link text-danger" name="quitar" value="1">Quitar</button>
                                    </div>
                                @else
                                    <label for="cupon" class="small">¿Tienes un cupón?</label>
                                    <div class="input-group">
                                        <input type="text" id="cupon" name="cupon" value="{{ old('cupon') }}" class="form-control text-uppercase" placeholder="CÓDIGO">
                                        <div class="input-group-append"><button class="btn btn-default">Aplicar</button></div>
                                    </div>
                                @endif
                            </form>
                            <dl class="tp-totales">
                                <dt>Subtotal</dt><dd>S/ {{ number_format($resumen['subtotal'], 2) }}</dd>
                                @if ($resumen['descuento'] > 0)<dt class="text-success">Descuento</dt><dd class="text-success">- S/ {{ number_format($resumen['descuento'], 2) }}</dd>@endif
                                <dt>Envío</dt><dd class="text-muted">Se calcula al pagar</dd>
                                <dt class="tp-total">Total</dt><dd class="tp-total">S/ {{ number_format($resumen['total'], 2) }}</dd>
                            </dl>
                            <a href="{{ route('tienda.checkout') }}" class="btn btn-primary btn-lg btn-block">Finalizar compra <i class="fas fa-arrow-right ml-1"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endsection
