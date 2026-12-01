@extends('tienda.layout')

@section('contenido')
    {{-- Portada: carrusel de banners o, si no hay, un encabezado con el texto configurado --}}
    @if ($carrusel->isNotEmpty())
        <section class="container mt-3">
            <div id="tpCarrusel" class="carousel slide tp-carrusel" data-ride="carousel" data-interval="6000">
                @if ($carrusel->count() > 1)
                    <ol class="carousel-indicators">
                        @foreach ($carrusel as $i => $b)<li data-target="#tpCarrusel" data-slide-to="{{ $i }}" class="{{ $i ? '' : 'active' }}"></li>@endforeach
                    </ol>
                @endif
                <div class="carousel-inner">
                    @foreach ($carrusel as $i => $b)
                        <div class="carousel-item {{ $i ? '' : 'active' }}">
                            <a href="{{ $b->enlace ?: route('tienda.catalogo') }}">
                                <img src="{{ $b->imagen_url }}" alt="{{ $b->titulo }}" class="d-block w-100">
                                <div class="tp-carrusel-texto">
                                    <h2>{{ $b->titulo }}</h2>
                                    @if ($b->subtitulo)<p>{{ $b->subtitulo }}</p>@endif
                                    <span class="btn btn-light">Ver más <i class="fas fa-arrow-right ml-1"></i></span>
                                </div>
                            </a>
                        </div>
                    @endforeach
                </div>
                @if ($carrusel->count() > 1)
                    <a class="carousel-control-prev" href="#tpCarrusel" role="button" data-slide="prev"><span class="carousel-control-prev-icon" aria-hidden="true"></span><span class="sr-only">Anterior</span></a>
                    <a class="carousel-control-next" href="#tpCarrusel" role="button" data-slide="next"><span class="carousel-control-next-icon" aria-hidden="true"></span><span class="sr-only">Siguiente</span></a>
                @endif
            </div>
        </section>
    @else
        <section class="tp-hero">
            <div class="container">
                <div class="row align-items-center">
                    <div class="col-lg-7">
                        <span class="tp-hero-chip"><i class="fas fa-bolt"></i> Compra en línea</span>
                        <h1>{{ $titulo }}</h1>
                        <p class="lead">{{ $subtitulo }}</p>
                        <a href="{{ route('tienda.catalogo') }}" class="btn btn-light btn-lg mr-2">Ver catálogo <i class="fas fa-arrow-right ml-1"></i></a>
                        <a href="{{ route('tienda.seguimiento') }}" class="btn btn-outline-light btn-lg">Sigue tu pedido</a>
                    </div>
                    <div class="col-lg-5 d-none d-lg-block text-center">
                        <div class="tp-hero-arte"><i class="fas fa-shopping-bag"></i></div>
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- Beneficios --}}
    <section class="container">
        <div class="tp-beneficios">
            <div><i class="fas fa-truck"></i><span><b>Envíos a domicilio</b>Recibe tu pedido en casa</span></div>
            <div><i class="fas fa-store"></i><span><b>Recojo en tienda</b>Sin costo adicional</span></div>
            <div><i class="fas fa-mobile-alt"></i><span><b>Paga fácil</b>Yape, Plin o transferencia</span></div>
            <div><i class="fas fa-shield-alt"></i><span><b>Compra segura</b>Te avisamos cada paso</span></div>
        </div>
    </section>

    {{-- Categorías --}}
    @if ($categorias->isNotEmpty())
        <section class="container tp-seccion">
            <div class="tp-seccion-titulo">
                <h2>Categorías</h2>
                <a href="{{ route('tienda.catalogo') }}">Ver todo <i class="fas fa-arrow-right"></i></a>
            </div>
            <div class="tp-categorias">
                @foreach ($categorias as $c)
                    <a href="{{ route('tienda.catalogo', ['categoria' => $c->slug]) }}" class="tp-categoria">
                        <span class="tp-categoria-img">
                            @if ($c->portada)<img src="{{ \App\Support\Archivos::url($c->portada) }}" alt="" loading="lazy">@else<span>{{ mb_substr($c->nombre, 0, 1) }}</span>@endif
                        </span>
                        <span class="tp-categoria-nombre">{{ $c->nombre }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    @foreach ([['Ofertas', 'fas fa-tags', $ofertas, ['orden' => 'recientes']], ['Destacados', 'fas fa-star', $destacados, []], ['Novedades', 'fas fa-sparkles', $novedades, ['orden' => 'recientes']]] as [$titulo, $icono, $lista, $params])
        @if ($lista->isNotEmpty())
            <section class="container tp-seccion">
                <div class="tp-seccion-titulo">
                    <h2>{{ $titulo }}</h2>
                    <a href="{{ route('tienda.catalogo', $params) }}">Ver más <i class="fas fa-arrow-right"></i></a>
                </div>
                <div class="tp-grilla">
                    @foreach ($lista as $p)
                        @include('tienda.partials.producto', ['p' => $p])
                    @endforeach
                </div>
            </section>
            @if ($loop->first && $secundarios->isNotEmpty())
                <section class="container tp-seccion">
                    <div class="row">
                        @foreach ($secundarios as $b)
                            <div class="col-md-{{ 12 / $secundarios->count() }} mb-3">
                                <a href="{{ $b->enlace ?: route('tienda.catalogo') }}" class="tp-banner-sec">
                                    <img src="{{ $b->imagen_url }}" alt="{{ $b->titulo }}" loading="lazy">
                                    <span><b>{{ $b->titulo }}</b>{{ $b->subtitulo }}</span>
                                </a>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif
        @endif
    @endforeach

    @if ($ofertas->isEmpty() && $destacados->isEmpty() && $novedades->isEmpty())
        <section class="container tp-seccion">
            <div class="tp-vacio"><i class="fas fa-box-open"></i><h3>Pronto tendremos productos aquí</h3><p>Estamos preparando nuestro catálogo. ¡Vuelve pronto!</p></div>
        </section>
    @endif

    {{-- Ventana emergente (banner "popup"), una vez por sesión del navegador --}}
    @if ($popup)
        <div class="modal fade" id="tpPopup" tabindex="-1" aria-hidden="true" data-popup="{{ $popup->id }}">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content overflow-hidden">
                    <button type="button" class="close tp-popup-cerrar" data-dismiss="modal" aria-label="Cerrar">&times;</button>
                    <a href="{{ $popup->enlace ?: route('tienda.catalogo') }}"><img src="{{ $popup->imagen_url }}" alt="{{ $popup->titulo }}" class="w-100"></a>
                </div>
            </div>
        </div>
    @endif
@endsection
