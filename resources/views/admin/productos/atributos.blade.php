@extends('layouts.admin')

@section('title', 'Atributos y variantes')

@section('content_header')
    <x-admin.encabezado titulo="Atributos y variantes" icono="fas fa-sliders-h" :migas="['Productos' => route('admin.productos.index'), 'Atributos' => null]" />
@endsection

@section('contenido')
    <div class="callout callout-info py-2">
        <p class="mb-0 small">Crea los atributos (Talla, Color, Material...) y sus valores. Luego, en el detalle de cada producto, usa <b>Generar variantes</b> para crear las combinaciones con su propio SKU, precio y stock.</p>
    </div>
    <div class="row">
        @foreach ($atributos as $a)
            <div class="col-md-6 col-xl-4">
                <div class="card card-outline card-primary">
                    <div class="card-header">
                        <h3 class="card-title font-weight-bold">{{ $a->nombre }} <small class="text-muted">({{ $a->tipo === 'color' ? 'color' : 'texto' }})</small></h3>
                        <div class="card-tools">
                            <button class="btn btn-tool" data-toggle="modal" data-target="#modalAtributo{{ $a->id }}" title="Editar"><i class="fas fa-edit"></i></button>
                            <button class="btn btn-tool text-danger" data-eliminar="{{ route('admin.productos.atributos.destroy', $a) }}" data-nombre="{{ $a->nombre }}" title="Eliminar"><i class="fas fa-trash"></i></button>
                        </div>
                    </div>
                    <div class="card-body">
                        @forelse ($a->valores as $val)
                            <span class="badge badge-light border p-2 mb-1">
                                @if ($val->color)<span class="badge-color" style="background: {{ $val->color }}"></span>@endif
                                {{ $val->valor }} <small class="text-muted">({{ $val->variantes_count }})</small>
                                <a href="#" class="text-danger ml-1" data-eliminar="{{ route('admin.productos.atributos.valores.destroy', $val) }}" data-nombre="{{ $val->valor }}">&times;</a>
                            </span>
                        @empty
                            <p class="text-muted small">Sin valores todavía.</p>
                        @endforelse
                        <form method="POST" action="{{ route('admin.productos.atributos.valores.store', $a) }}" class="input-group input-group-sm mt-2">
                            @csrf
                            <input name="valor" class="form-control" placeholder="Nuevo valor" required>
                            @if ($a->tipo === 'color')<input type="color" name="color" value="#000000" class="form-control" style="max-width: 50px">@endif
                            <div class="input-group-append"><button class="btn btn-primary"><i class="fas fa-plus"></i></button></div>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
        <div class="col-md-6 col-xl-4">
            <div class="card card-outline card-success">
                <div class="card-header"><h3 class="card-title">Nuevo atributo</h3></div>
                <form method="POST" action="{{ route('admin.productos.atributos.store') }}" class="card-body">
                    @csrf
                    <div class="form-group"><label>Nombre</label><input name="nombre" class="form-control" placeholder="Ej.: Talla" required></div>
                    <div class="form-group"><label>Tipo</label>
                        <select name="tipo" class="form-control"><option value="texto">Texto (S, M, L...)</option><option value="color">Color (con muestra)</option></select>
                    </div>
                    <button class="btn btn-success btn-block"><i class="fas fa-plus"></i> Crear atributo</button>
                </form>
            </div>
        </div>
    </div>

    @foreach ($atributos as $a)
        <div class="modal fade" id="modalAtributo{{ $a->id }}" tabindex="-1">
            <div class="modal-dialog modal-sm">
                <form method="POST" action="{{ route('admin.productos.atributos.update', $a) }}" class="modal-content">
                    @csrf @method('PUT')
                    <div class="modal-header"><h5 class="modal-title">Editar atributo</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
                    <div class="modal-body">
                        <div class="form-group"><label>Nombre</label><input name="nombre" value="{{ $a->nombre }}" class="form-control" required></div>
                        <div class="form-group"><label>Tipo</label>
                            <select name="tipo" class="form-control"><option value="texto" @selected($a->tipo === 'texto')>Texto</option><option value="color" @selected($a->tipo === 'color')>Color</option></select>
                        </div>
                    </div>
                    <div class="modal-footer"><button class="btn btn-primary">Guardar</button></div>
                </form>
            </div>
        </div>
    @endforeach
@endsection
