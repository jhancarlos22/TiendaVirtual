@extends('tienda.layout')

@section('titulo', $categoria?->nombre ?? ($buscar ? 'Resultados para "'.$buscar.'"' : 'Catálogo'))

@section('contenido')
    <div class="container tp-pagina">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb tp-migas">
                <li class="breadcrumb-item"><a href="{{ route('tienda.inicio') }}">Inicio</a></li>
                <li class="breadcrumb-item"><a href="{{ route('tienda.catalogo') }}">Catálogo</a></li>
                @if ($categoria?->padre)<li class="breadcrumb-item"><a href="{{ route('tienda.catalogo', ['categoria' => $categoria->padre->slug]) }}">{{ $categoria->padre->nombre }}</a></li>@endif
                @if ($categoria)<li class="breadcrumb-item active">{{ $categoria->nombre }}</li>@endif
            </ol>
        </nav>

        <div class="d-flex flex-wrap justify-content-between align-items-end mb-3">
            <div>
                <h1 class="tp-h1 mb-1">{{ $categoria?->nombre ?? ($buscar ? 'Resultados para "'.$buscar.'"' : 'Todos los productos') }}</h1>
                <p class="text-muted mb-0">{{ $productos->total() }} {{ $productos->total() === 1 ? 'producto' : 'productos' }}@if ($categoria?->descripcion) · {{ $categoria->descripcion }}@endif</p>
            </div>
            <div class="d-flex align-items-center mt-2">
                <button class="btn btn-default btn-sm d-lg-none mr-2" type="button" data-toggle="collapse" data-target="#tpFiltros"><i class="fas fa-sliders-h"></i> Filtros</button>
                <form method="GET" class="form-inline">
                    @foreach (request()->except(['orden', 'page']) as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                    <label for="orden" class="mr-2 small text-muted d-none d-sm-inline">Ordenar</label>
                    <select id="orden" name="orden" class="custom-select custom-select-sm" onchange="this.form.submit()">
                        @foreach (\App\Http\Controllers\Tienda\CatalogoController::ORDENES as $k => $t)
                            <option value="{{ $k }}" @selected(request('orden', 'recientes') === $k)>{{ $t }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
        </div>

        <div class="row">
            {{-- Filtros --}}
            <aside class="col-lg-3 mb-4">
                <form method="GET" id="tpFiltros" class="collapse d-lg-block tp-filtros">
                    @if ($buscar)<input type="hidden" name="buscar" value="{{ $buscar }}">@endif
                    @if (request('orden'))<input type="hidden" name="orden" value="{{ request('orden') }}">@endif

                    <h6>Categorías</h6>
                    <ul class="tp-filtro-cats">
                        <li><a href="{{ route('tienda.catalogo', request()->except(['categoria', 'page'])) }}" class="{{ $categoria ? '' : 'activo' }}">Todas</a></li>
                        @foreach ($arbol as $c)
                            <li>
                                <a href="{{ route('tienda.catalogo', ['categoria' => $c->slug] + request()->except(['categoria', 'page'])) }}" class="{{ $categoria?->id === $c->id ? 'activo' : '' }}">{{ $c->nombre }}</a>
                                @if ($c->hijas->isNotEmpty() && ($categoria?->id === $c->id || $categoria?->parent_id === $c->id))
                                    <ul>
                                        @foreach ($c->hijas as $h)
                                            <li><a href="{{ route('tienda.catalogo', ['categoria' => $h->slug] + request()->except(['categoria', 'page'])) }}" class="{{ $categoria?->id === $h->id ? 'activo' : '' }}">{{ $h->nombre }}</a></li>
                                        @endforeach
                                    </ul>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                    @if ($categoria)<input type="hidden" name="categoria" value="{{ $categoria->slug }}">@endif

                    @if ($marcas->isNotEmpty())
                        <h6>Marca</h6>
                        <select name="marca" class="custom-select custom-select-sm mb-3">
                            <option value="">Todas las marcas</option>
                            @foreach ($marcas as $id => $nombre)<option value="{{ $id }}" @selected(request('marca') == $id)>{{ $nombre }}</option>@endforeach
                        </select>
                    @endif

                    <h6>Precio (S/)</h6>
                    <div class="d-flex mb-3">
                        <input type="number" name="min" value="{{ request('min') }}" min="0" step="1" class="form-control form-control-sm" placeholder="Mín." aria-label="Precio mínimo">
                        <span class="mx-2 align-self-center text-muted">–</span>
                        <input type="number" name="max" value="{{ request('max') }}" min="0" step="1" class="form-control form-control-sm" placeholder="Máx." aria-label="Precio máximo">
                    </div>

                    <div class="custom-control custom-switch mb-3">
                        <input type="checkbox" class="custom-control-input" id="disponibles" name="disponibles" value="1" @checked(request('disponibles'))>
                        <label class="custom-control-label" for="disponibles">Solo con stock</label>
                    </div>

                    <button class="btn btn-primary btn-sm btn-block">Aplicar filtros</button>
                    @if (request()->hasAny(['marca', 'min', 'max', 'disponibles']))
                        <a href="{{ route('tienda.catalogo', array_filter(['categoria' => $categoria?->slug, 'buscar' => $buscar])) }}" class="btn btn-link btn-sm btn-block">Limpiar filtros</a>
                    @endif
                </form>
            </aside>

            {{-- Resultados --}}
            <div class="col-lg-9">
                @if ($productos->isEmpty())
                    <div class="tp-vacio">
                        <i class="fas fa-search"></i>
                        <h3>No encontramos productos</h3>
                        <p>Prueba con otra búsqueda o quita algunos filtros.</p>
                        <a href="{{ route('tienda.catalogo') }}" class="btn btn-primary">Ver todo el catálogo</a>
                    </div>
                @else
                    <div class="tp-grilla tp-grilla-3">
                        @foreach ($productos as $p)
                            @include('tienda.partials.producto', ['p' => $p])
                        @endforeach
                    </div>
                    <div class="d-flex justify-content-center mt-4">{{ $productos->links() }}</div>
                @endif
            </div>
        </div>
    </div>
@endsection
