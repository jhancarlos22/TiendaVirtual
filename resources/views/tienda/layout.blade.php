{{--
    Layout de la tienda pública.
      @extends('tienda.layout')
      @section('titulo', 'Catálogo')
      @section('contenido') ... @endsection
      @push('js') ... @endpush
    Estilos: public/css/tienda.css (tema común) + public/css/tienda-publica.css
--}}
@php
    use App\Support\Ajustes;
    $nombreTienda = Ajustes::get('tienda.nombre');
    $logo = Ajustes::get('tienda.logo');
    $whatsapp = preg_replace('/\D/', '', (string) Ajustes::get('tienda.whatsapp'));
    $aviso = Ajustes::get('tienda-online.aviso_superior');
    $cliente = auth('cliente')->user();
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('titulo')@yield('titulo') | @endif{{ $nombreTienda }}</title>
    <meta name="description" content="@yield('descripcion', Ajustes::get('tienda-online.subtitulo_portada'))">
    <link rel="icon" href="{{ $logo ? \App\Support\Archivos::url($logo) : asset('img/logo.svg') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome-free/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/adminlte/dist/css/adminlte.min.css') }}">
    @include('partials.tema')
    <link rel="stylesheet" href="{{ asset('css/tienda-publica.css') }}?v={{ @filemtime(public_path('css/tienda-publica.css')) }}">
    @stack('css')
</head>
<body class="tp" data-carrito="{{ route('tienda.carrito') }}">
    <a href="#principal" class="sr-only sr-only-focusable">Ir al contenido</a>

    {{-- Barra superior --}}
    <div class="tp-topbar">
        <div class="container d-flex justify-content-between align-items-center">
            <span class="text-truncate">@if ($aviso)<i class="fas fa-truck mr-1"></i> {{ $aviso }}@else<i class="fas fa-shield-alt mr-1"></i> Compra segura · Pagos con Yape, Plin, transferencia y más @endif</span>
            <span class="d-none d-md-inline">
                <a href="{{ route('tienda.seguimiento') }}"><i class="fas fa-map-marker-alt mr-1"></i>Sigue tu pedido</a>
                @if ($whatsapp)<a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener" class="ml-3"><i class="fab fa-whatsapp mr-1"></i>{{ Ajustes::get('tienda.whatsapp') }}</a>@endif
            </span>
        </div>
    </div>

    {{-- Cabecera --}}
    <header class="tp-header">
        <div class="container d-flex align-items-center">
            <button class="btn tp-icono d-lg-none mr-1" type="button" data-toggle="collapse" data-target="#tpMenu" aria-label="Menú"><i class="fas fa-bars"></i></button>
            <a href="{{ route('tienda.inicio') }}" class="tp-marca">
                @if ($logo)
                    <img src="{{ \App\Support\Archivos::url($logo) }}" alt="{{ $nombreTienda }}">
                @else
                    <span class="tp-marca-icono"><img src="{{ asset('img/logo.svg') }}" alt=""></span>
                @endif
                <span class="tp-marca-nombre">{{ $nombreTienda }}</span>
            </a>
            <form action="{{ route('tienda.catalogo') }}" class="tp-buscar d-none d-md-flex" role="search">
                <input type="search" name="buscar" value="{{ request('buscar') }}" placeholder="¿Qué estás buscando?" aria-label="Buscar productos">
                <button aria-label="Buscar"><i class="fas fa-search"></i></button>
            </form>
            <nav class="tp-acciones ml-auto">
                @auth('web')
                    {{-- Solo lo ve el personal con sesión en el panel --}}
                    <a href="{{ route('dashboard') }}" class="tp-icono tp-ir-panel" title="Ir al panel de administración"><i class="fas fa-tachometer-alt"></i><span class="d-none d-sm-inline">Panel</span></a>
                @endauth
                @if ($cliente)
                    <a href="{{ route('tienda.cuenta') }}" class="tp-icono" title="Mi cuenta"><i class="far fa-user-circle"></i><span class="d-none d-lg-inline">{{ \Illuminate\Support\Str::of($cliente->nombre)->explode(' ')->first() }}</span></a>
                @else
                    <a href="{{ route('tienda.ingresar') }}" class="tp-icono" title="Ingresar"><i class="far fa-user"></i><span class="d-none d-lg-inline">Ingresar</span></a>
                @endif
                <a href="{{ route('tienda.carrito') }}" class="tp-icono tp-carrito" title="Carrito">
                    <i class="fas fa-shopping-bag"></i><span class="d-none d-lg-inline">Carrito</span>
                    <span class="tp-carrito-n" data-carrito-n @if (! $enCarrito) hidden @endif>{{ $enCarrito }}</span>
                </a>
            </nav>
        </div>
        <form action="{{ route('tienda.catalogo') }}" class="tp-buscar tp-buscar-movil d-md-none container" role="search">
            <input type="search" name="buscar" value="{{ request('buscar') }}" placeholder="Buscar productos" aria-label="Buscar productos">
            <button aria-label="Buscar"><i class="fas fa-search"></i></button>
        </form>
        <div class="tp-nav">
            <div class="container">
                <div class="collapse d-lg-block" id="tpMenu">
                    <ul class="tp-nav-lista">
                        <li><a href="{{ route('tienda.catalogo') }}" class="{{ request()->routeIs('tienda.catalogo') && ! request('categoria') ? 'activo' : '' }}"><i class="fas fa-th-large mr-1"></i> Todo</a></li>
                        @foreach ($menuCategorias as $cat)
                            <li class="{{ $cat->hijas->isNotEmpty() ? 'tp-con-sub' : '' }}">
                                <a href="{{ route('tienda.catalogo', ['categoria' => $cat->slug]) }}" class="{{ request('categoria') === $cat->slug ? 'activo' : '' }}">{{ $cat->nombre }}</a>
                                @if ($cat->hijas->isNotEmpty())
                                    <ul class="tp-sub">
                                        @foreach ($cat->hijas as $hija)
                                            <li><a href="{{ route('tienda.catalogo', ['categoria' => $hija->slug]) }}">{{ $hija->nombre }}</a></li>
                                        @endforeach
                                    </ul>
                                @endif
                            </li>
                        @endforeach
                        <li class="d-lg-none"><a href="{{ route('tienda.seguimiento') }}"><i class="fas fa-map-marker-alt mr-1"></i> Sigue tu pedido</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </header>

    {{-- Mensajes --}}
    <div class="tp-avisos" aria-live="polite">
        @foreach (['success' => 'check-circle', 'error' => 'exclamation-circle'] as $tipo => $icono)
            @if (session($tipo))
                <div class="alert alert-{{ $tipo === 'success' ? 'success' : 'danger' }} alert-dismissible fade show">
                    <button type="button" class="close" data-dismiss="alert" aria-label="Cerrar">&times;</button>
                    <i class="fas fa-{{ $icono }} mr-1"></i> {{ session($tipo) }}
                    @if ($tipo === 'success' && session('ver_carrito'))
                        <a href="{{ route('tienda.carrito') }}" class="alert-link d-block mt-1">Ver carrito y pagar <i class="fas fa-arrow-right"></i></a>
                    @endif
                </div>
            @endif
        @endforeach
    </div>

    <main id="principal">
        @yield('contenido')
    </main>

    {{-- Pie --}}
    <footer class="tp-pie">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <div class="tp-marca mb-3">
                        <span class="tp-marca-icono"><img src="{{ $logo ? \App\Support\Archivos::url($logo) : asset('img/logo.svg') }}" alt=""></span>
                        <span class="tp-marca-nombre">{{ $nombreTienda }}</span>
                    </div>
                    <p class="mb-1">{{ Ajustes::get('tienda-online.subtitulo_portada') }}</p>
                    @if (Ajustes::get('tienda.razon_social') || Ajustes::get('tienda.ruc'))
                        <p class="small mb-0">{{ Ajustes::get('tienda.razon_social') }} @if (Ajustes::get('tienda.ruc'))· RUC {{ Ajustes::get('tienda.ruc') }}@endif</p>
                    @endif
                </div>
                <div class="col-6 col-lg-2 mb-4">
                    <h6>Tienda</h6>
                    <ul>
                        <li><a href="{{ route('tienda.catalogo') }}">Catálogo</a></li>
                        @foreach ($menuCategorias->take(4) as $cat)<li><a href="{{ route('tienda.catalogo', ['categoria' => $cat->slug]) }}">{{ $cat->nombre }}</a></li>@endforeach
                    </ul>
                </div>
                <div class="col-6 col-lg-2 mb-4">
                    <h6>Ayuda</h6>
                    <ul>
                        <li><a href="{{ route('tienda.seguimiento') }}">Sigue tu pedido</a></li>
                        <li><a href="{{ $cliente ? route('tienda.cuenta') : route('tienda.ingresar') }}">Mi cuenta</a></li>
                        @if (Ajustes::get('tienda-online.terminos'))<li><a href="{{ route('tienda.terminos') }}">Términos y cambios</a></li>@endif
                    </ul>
                </div>
                @if (Ajustes::get('tienda.direccion') || Ajustes::get('tienda.telefono') || $whatsapp || Ajustes::get('tienda.email'))
                <div class="col-lg-4 mb-4">
                    <h6>Contacto</h6>
                    <ul>
                        @if (Ajustes::get('tienda.direccion'))<li><i class="fas fa-map-marker-alt fa-fw"></i> {{ Ajustes::get('tienda.direccion') }}</li>@endif
                        @if (Ajustes::get('tienda.telefono'))<li><i class="fas fa-phone fa-fw"></i> {{ Ajustes::get('tienda.telefono') }}</li>@endif
                        @if ($whatsapp)<li><a href="https://wa.me/{{ $whatsapp }}" target="_blank" rel="noopener"><i class="fab fa-whatsapp fa-fw"></i> {{ Ajustes::get('tienda.whatsapp') }}</a></li>@endif
                        @if (Ajustes::get('tienda.email'))<li><a href="mailto:{{ Ajustes::get('tienda.email') }}"><i class="far fa-envelope fa-fw"></i> {{ Ajustes::get('tienda.email') }}</a></li>@endif
                    </ul>
                </div>
                @endif
            </div>
            <div class="tp-pie-final">© {{ date('Y') }} {{ $nombreTienda }}. Todos los derechos reservados.</div>
        </div>
    </footer>

    @if ($whatsapp)
        <a href="https://wa.me/{{ $whatsapp }}?text={{ rawurlencode('Hola, tengo una consulta sobre la tienda.') }}" class="tp-wsp" target="_blank" rel="noopener" aria-label="Escríbenos por WhatsApp"><i class="fab fa-whatsapp"></i></a>
    @endif

    <script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('js/tienda-publica.js') }}?v={{ @filemtime(public_path('js/tienda-publica.js')) }}"></script>
    @stack('js')
</body>
</html>
