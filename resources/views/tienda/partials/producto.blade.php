{{-- Tarjeta de producto. Requiere: $p (Producto cargado con ->paraTarjeta()) --}}
@php
    $precios = app(\App\Support\PreciosTienda::class);
    $precio = $precios->precio($p);
    $off = $precios->porcentaje($p);
    $agotado = $p->stock <= 0;
    $conOpciones = ($p->variantes_activas ?? 0) > 0;
@endphp
<article class="tp-card {{ $agotado ? 'tp-agotado' : '' }}">
    <a href="{{ route('tienda.producto', $p) }}" class="tp-card-img">
        @if ($p->imagen_url)
            <img src="{{ $p->imagen_url }}" alt="{{ $p->nombre }}" loading="lazy">
        @else
            <span class="tp-sin-img"><i class="fas fa-image"></i></span>
        @endif
        @if ($off)<span class="tp-etiqueta tp-etiqueta-oferta">-{{ $off }}%</span>@endif
        @if ($agotado)<span class="tp-etiqueta tp-etiqueta-agotado">Agotado</span>@elseif ($p->destacado)<span class="tp-etiqueta tp-etiqueta-destacado"><i class="fas fa-star"></i></span>@endif
    </a>
    <div class="tp-card-body">
        <div class="tp-card-cat">{{ $p->categoria?->nombre }}</div>
        <h3 class="tp-card-titulo"><a href="{{ route('tienda.producto', $p) }}">{{ $p->nombre }}</a></h3>
        <div class="tp-card-pie">
            <div class="tp-precio">
                @if ($conOpciones)<small class="text-muted">desde</small>@endif
                <strong>S/ {{ number_format($precio, 2) }}</strong>
                @if ($precio < (float) $p->precio)<del>S/ {{ number_format($p->precio, 2) }}</del>@endif
            </div>
            @if ($agotado)
                <a href="{{ route('tienda.producto', $p) }}" class="btn btn-sm btn-light" aria-label="Ver {{ $p->nombre }}"><i class="fas fa-eye"></i></a>
            @elseif ($conOpciones)
                <a href="{{ route('tienda.producto', $p) }}" class="btn btn-sm btn-outline-primary" title="Elegir opciones">Opciones</a>
            @else
                <form method="POST" action="{{ route('tienda.carrito.agregar') }}" data-agregar>
                    @csrf
                    <input type="hidden" name="producto_id" value="{{ $p->id }}">
                    <button class="btn btn-sm btn-primary tp-btn-agregar" aria-label="Agregar {{ $p->nombre }} al carrito"><i class="fas fa-cart-plus"></i></button>
                </form>
            @endif
        </div>
    </div>
</article>
