@extends('layouts.admin')

@php $editando = $producto->exists; @endphp
@section('title', $editando ? 'Editar producto' : 'Nuevo producto')

@section('content_header')
    <x-admin.encabezado :titulo="$editando ? 'Editar: '.$producto->nombre : 'Nuevo producto'" icono="fas fa-box"
        :migas="['Productos' => route('admin.productos.index'), ($editando ? 'Editar' : 'Nuevo') => null]" />
@endsection

@section('contenido')
    <form method="POST" enctype="multipart/form-data" action="{{ $editando ? route('admin.productos.update', $producto) : route('admin.productos.store') }}">
        @csrf
        @if ($editando) @method('PUT') @endif
        <div class="row">
            <div class="col-lg-8">
                <div class="card card-outline card-primary">
                    <div class="card-header"><h3 class="card-title">Datos del producto</h3></div>
                    <div class="card-body">
                        <div class="form-row">
                            <div class="form-group col-md-8">
                                <label>Nombre <span class="text-danger">*</span></label>
                                <input type="text" name="nombre" value="{{ old('nombre', $producto->nombre) }}" class="form-control @error('nombre') is-invalid @enderror" required>
                                @error('nombre')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            </div>
                            <div class="form-group col-md-4">
                                <label>SKU / Código <span class="text-danger">*</span></label>
                                <input type="text" name="sku" value="{{ old('sku', $producto->sku) }}" class="form-control text-uppercase @error('sku') is-invalid @enderror" required>
                                @error('sku')<span class="invalid-feedback">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group col-md-4">
                                <label>Categoría <span class="text-danger">*</span></label>
                                <select name="categoria_id" class="form-control @error('categoria_id') is-invalid @enderror" required>
                                    <option value="">— Seleccionar —</option>
                                    @foreach ($categorias as $id => $nombre)<option value="{{ $id }}" @selected(old('categoria_id', $producto->categoria_id) == $id)>{{ $nombre }}</option>@endforeach
                                </select>
                                @if ($categorias->isEmpty())<small class="text-danger">Primero <a href="{{ route('admin.productos.categorias.index') }}">crea una categoría</a>.</small>@endif
                            </div>
                            <div class="form-group col-md-4">
                                <label>Marca</label>
                                <select name="marca_id" class="form-control">
                                    <option value="">— Sin marca —</option>
                                    @foreach ($marcas as $id => $nombre)<option value="{{ $id }}" @selected(old('marca_id', $producto->marca_id) == $id)>{{ $nombre }}</option>@endforeach
                                </select>
                            </div>
                            <div class="form-group col-md-4">
                                <label>Unidad de medida</label>
                                <select name="unidad_id" class="form-control">
                                    <option value="">—</option>
                                    @foreach ($unidades as $id => $nombre)<option value="{{ $id }}" @selected(old('unidad_id', $producto->unidad_id) == $id)>{{ $nombre }}</option>@endforeach
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Descripción</label>
                            <textarea name="descripcion" rows="4" class="form-control">{{ old('descripcion', $producto->descripcion) }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="card card-outline card-success">
                    <div class="card-header"><h3 class="card-title">Precio y stock</h3></div>
                    <div class="card-body">
                        <div class="form-row">
                            <div class="form-group col-md-3">
                                <label>Precio de venta (S/) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="precio" value="{{ old('precio', $producto->precio) }}" class="form-control @error('precio') is-invalid @enderror" required>
                            </div>
                            <div class="form-group col-md-3">
                                <label>Precio de compra (S/)</label>
                                <input type="number" step="0.01" min="0" name="precio_compra" value="{{ old('precio_compra', $producto->precio_compra) }}" class="form-control">
                            </div>
                            <div class="form-group col-md-3">
                                <label>Stock {{ $editando ? 'actual' : 'inicial' }} @unless ($editando)<span class="text-danger">*</span>@endunless</label>
                                @if ($editando)
                                    <input type="number" value="{{ $producto->stock }}" class="form-control" readonly>
                                    <small class="text-muted">Se cambia en <a href="{{ route('admin.productos.inventario.index', ['buscar' => $producto->sku]) }}">Inventario</a>.</small>
                                @else
                                    <input type="number" min="0" name="stock" value="{{ old('stock', 0) }}" class="form-control" required>
                                @endif
                            </div>
                            <div class="form-group col-md-3">
                                <label>Stock mínimo <span class="text-danger">*</span></label>
                                <input type="number" min="0" name="stock_minimo" value="{{ old('stock_minimo', $producto->stock_minimo) }}" class="form-control" required>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card card-outline card-info">
                    <div class="card-header"><h3 class="card-title">Imagen y publicación</h3></div>
                    <div class="card-body">
                        @if ($producto->imagen_url)
                            <img src="{{ $producto->imagen_url }}" class="img-fluid rounded mb-2" alt="">
                            <div class="custom-control custom-checkbox mb-2">
                                <input type="checkbox" class="custom-control-input" id="quitar_imagen" name="quitar_imagen" value="1">
                                <label class="custom-control-label" for="quitar_imagen">Quitar imagen</label>
                            </div>
                        @endif
                        <div class="custom-file mb-3">
                            <input type="file" name="imagen" accept="image/*" class="custom-file-input" id="imagen">
                            <label class="custom-file-label" for="imagen">Elegir imagen</label>
                        </div>
                        <div class="custom-control custom-switch">
                            <input type="hidden" name="activo" value="0">
                            <input type="checkbox" class="custom-control-input" id="activo" name="activo" value="1" @checked(old('activo', $producto->activo))>
                            <label class="custom-control-label" for="activo">Activo (disponible para la venta)</label>
                        </div>
                        <div class="custom-control custom-switch mt-2">
                            <input type="hidden" name="destacado" value="0">
                            <input type="checkbox" class="custom-control-input" id="destacado" name="destacado" value="1" @checked(old('destacado', $producto->destacado))>
                            <label class="custom-control-label" for="destacado">Destacado</label>
                        </div>
                    </div>
                    <div class="card-footer d-flex justify-content-between">
                        <a href="{{ $editando ? route('admin.productos.show', $producto) : route('admin.productos.index') }}" class="btn btn-default">Cancelar</a>
                        <button class="btn btn-primary"><i class="fas fa-save"></i> Guardar</button>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection
