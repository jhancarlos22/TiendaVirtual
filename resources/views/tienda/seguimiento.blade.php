@extends('tienda.layout')

@section('titulo', 'Sigue tu pedido')

@section('contenido')
    <div class="container tp-pagina">
        <div class="tp-caja-centro">
            <div class="text-center mb-4">
                <span class="tp-gracias-icono tp-icono-suave"><i class="fas fa-map-marker-alt"></i></span>
                <h1 class="tp-h1">Sigue tu pedido</h1>
                <p class="text-muted">Ingresa el código que recibiste por correo y el documento con el que compraste.</p>
            </div>
            <form method="POST" action="{{ route('tienda.seguimiento.buscar') }}" class="card"><div class="card-body">
                @csrf
                <div class="form-group">
                    <label for="codigo">Código del pedido</label>
                    <input id="codigo" name="codigo" value="{{ old('codigo') }}" class="form-control text-uppercase @error('codigo') is-invalid @enderror" placeholder="PED-000123" required>
                    @error('codigo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                    <label for="numero_documento">N.° de documento (DNI, RUC…)</label>
                    <input id="numero_documento" name="numero_documento" value="{{ old('numero_documento') }}" inputmode="numeric" class="form-control @error('numero_documento') is-invalid @enderror" required>
                    @error('numero_documento')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <button class="btn btn-primary btn-block">Buscar pedido</button>
            </div></form>
            @guest('cliente')
                <p class="text-center small mt-3">¿Tienes cuenta? <a href="{{ route('tienda.ingresar') }}">Ingresa</a> y ve todos tus pedidos.</p>
            @endguest
        </div>
    </div>
@endsection
