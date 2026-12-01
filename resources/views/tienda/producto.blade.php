@extends('tienda.layout')

@section('titulo', $producto->nombre)
@section('descripcion', \Illuminate\Support\Str::limit(strip_tags((string) $producto->descripcion), 155))

@php
    $precios = app(\App\Support\PreciosTienda::class);
    $precio = $precios->precio($producto);
    $off = $precios->porcentaje($producto);
    $conOpciones = ! empty($variantes);
    $stock = (int) $producto->stock;
@endphp

@section('contenido')
    <div class="container tp-pagina">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb tp-migas">
                <li class="breadcrumb-item"><a href="{{ route('tienda.inicio') }}">Inicio</a></li>
                @if ($producto->categoria->padre)<li class="breadcrumb-item"><a href="{{ route('tienda.catalogo', ['categoria' => $producto->categoria->padre->slug]) }}">{{ $producto->categoria->padre->nombre }}</a></li>@endif
                <li class="breadcrumb-item"><a href="{{ route('tienda.catalogo', ['categoria' => $producto->categoria->slug]) }}">{{ $producto->categoria->nombre }}</a></li>
                <li class="breadcrumb-item active text-truncate">{{ $producto->nombre }}</li>
            </ol>
        </nav>

        <div class="row">
            <div class="col-md-6 mb-4">
                <div class="tp-galeria">
                    @if ($producto->imagen_url)
                        <img src="{{ $producto->imagen_url }}" alt="{{ $producto->nombre }}">
                    @else
                        <span class="tp-sin-img"><i class="fas fa-image"></i></span>
                    @endif
                    @if ($off)<span class="tp-etiqueta tp-etiqueta-oferta">-{{ $off }}%</span>@endif
                </div>
            </div>

            <div class="col-md-6 mb-4">
                <div class="tp-ficha">
                    @if ($producto->marca)<div class="tp-card-cat">{{ $producto->marca->nombre }}</div>@endif
                    <h1 class="tp-h1">{{ $producto->nombre }}</h1>
                    <div class="small text-muted mb-3">SKU: <span data-sku>{{ $producto->sku }}</span></div>

                    <div class="tp-ficha-precio">
                        <strong data-precio>S/ {{ number_format($precio, 2) }}</strong>
                        <del data-antes @if ($precio >= (float) $producto->precio) hidden @endif>S/ {{ number_format($producto->precio, 2) }}</del>
                        @if ($off)<span class="badge badge-danger">Ahorras {{ $off }}%</span>@endif
                    </div>

                    <form method="POST" action="{{ route('tienda.carrito.agregar') }}" id="formComprar" class="mt-4">
                        @csrf
                        <input type="hidden" name="producto_id" value="{{ $producto->id }}">
                        <input type="hidden" name="producto_variante_id" value="" data-variante>

                        @foreach ($atributos as $atributoId => $atr)
                            <fieldset class="tp-opcion" data-atributo="{{ $atributoId }}">
                                <legend>{{ $atr['nombre'] }}: <span class="font-weight-normal text-muted" data-elegido>elige una opción</span></legend>
                                @foreach ($atr['valores'] as $valorId => $v)
                                    <label class="tp-chip {{ $atr['tipo'] === 'color' && $v['color'] ? 'tp-chip-color' : '' }}" title="{{ $v['valor'] }}">
                                        <input type="radio" name="opcion_{{ $atributoId }}" value="{{ $valorId }}" data-texto="{{ $v['valor'] }}">
                                        @if ($atr['tipo'] === 'color' && $v['color'])<span class="tp-chip-muestra" style="background: {{ $v['color'] }}"></span>@endif
                                        <span>{{ $v['valor'] }}</span>
                                    </label>
                                @endforeach
                            </fieldset>
                        @endforeach

                        <p class="tp-stock" data-stock>
                            @if ($conOpciones)
                                <span class="text-muted"><i class="fas fa-info-circle"></i> Elige las opciones para ver la disponibilidad.</span>
                            @elseif ($stock > 0)
                                <span class="text-success"><i class="fas fa-check-circle"></i> En stock</span>@if ($stock <= 5) <span class="text-warning">— ¡quedan {{ $stock }}!</span>@endif
                            @else
                                <span class="text-danger"><i class="fas fa-times-circle"></i> Agotado</span>
                            @endif
                        </p>

                        <div class="d-flex flex-wrap align-items-center tp-comprar">
                            <div class="tp-cantidad mr-2 mb-2">
                                <button type="button" data-menos aria-label="Menos">−</button>
                                <input type="number" name="cantidad" value="1" min="1" max="{{ max(1, min(99, $stock)) }}" aria-label="Cantidad">
                                <button type="button" data-mas aria-label="Más">+</button>
                            </div>
                            <button class="btn btn-primary btn-lg mr-2 mb-2 flex-grow-1" data-boton-agregar @disabled($conOpciones || $stock <= 0)>
                                <i class="fas fa-cart-plus mr-1"></i> Agregar al carrito
                            </button>
                            <button class="btn btn-outline-primary btn-lg mb-2" name="comprar" value="1" data-boton-agregar @disabled($conOpciones || $stock <= 0)>Comprar ya</button>
                        </div>
                    </form>

                    <ul class="tp-ficha-extras">
                        <li><i class="fas fa-truck"></i> Envío a domicilio o recojo en tienda</li>
                        <li><i class="fas fa-mobile-alt"></i> Paga con Yape, Plin, transferencia o al recibir</li>
                        <li><i class="fas fa-map-marker-alt"></i> Sigue tu pedido en línea</li>
                    </ul>

                    @if ($producto->descripcion)
                        <div class="tp-descripcion">
                            <h2 class="h6">Descripción</h2>
                            {!! nl2br(e($producto->descripcion)) !!}
                        </div>
                    @endif
                </div>
            </div>
        </div>

        @if ($relacionados->isNotEmpty())
            <section class="tp-seccion">
                <div class="tp-seccion-titulo"><h2>También te puede interesar</h2></div>
                <div class="tp-grilla">
                    @foreach ($relacionados as $p)
                        @include('tienda.partials.producto', ['p' => $p])
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection

@if ($conOpciones)
    @push('js')
    <script>
        // Elegir variante: cuando todas las opciones están marcadas se busca la variante que las tiene
        (function () {
            const variantes = @json($variantes);
            const $form = $('#formComprar');
            const total = $form.find('[data-atributo]').length;
            const soles = n => 'S/ ' + Number(n).toFixed(2);

            $form.on('change', 'input[type=radio]', function () {
                $(this).closest('fieldset').find('[data-elegido]').text($(this).data('texto')).removeClass('text-muted');
                $(this).closest('fieldset').find('.tp-chip').removeClass('activo');
                $(this).closest('.tp-chip').addClass('activo');

                const elegidos = $form.find('input[type=radio]:checked').map((i, el) => Number(el.value)).get();
                if (elegidos.length < total) return;

                const v = variantes.find(v => elegidos.every(id => v.valores.includes(id)));
                const $stock = $form.find('[data-stock]');
                const $botones = $form.find('[data-boton-agregar]');
                if (!v) {
                    $form.find('[data-variante]').val('');
                    $stock.html('<span class="text-danger"><i class="fas fa-times-circle"></i> Esta combinación no está disponible.</span>');
                    $botones.prop('disabled', true);
                    return;
                }
                $form.find('[data-variante]').val(v.id);
                $('[data-precio]').text(soles(v.precio));
                $('[data-antes]').text(soles(v.antes)).prop('hidden', v.precio >= v.antes);
                $form.find('input[name=cantidad]').attr('max', Math.max(1, Math.min(99, v.stock)));
                if (v.stock > 0) {
                    $stock.html('<span class="text-success"><i class="fas fa-check-circle"></i> En stock</span>' + (v.stock <= 5 ? ' <span class="text-warning">— ¡quedan ' + v.stock + '!</span>' : ''));
                    $botones.prop('disabled', false);
                } else {
                    $stock.html('<span class="text-danger"><i class="fas fa-times-circle"></i> Agotado en esta opción</span>');
                    $botones.prop('disabled', true);
                }
            });
        })();
    </script>
    @endpush
@endif
