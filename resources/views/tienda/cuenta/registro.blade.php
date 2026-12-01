@extends('tienda.layout')

@section('titulo', 'Crear cuenta')

@section('contenido')
    <div class="container tp-pagina">
        <div class="tp-caja-centro tp-caja-media">
            <div class="text-center mb-4">
                <h1 class="tp-h1">Crea tu cuenta</h1>
                <p class="text-muted">Si ya compraste antes con tu documento, verás también esos pedidos.</p>
            </div>
            <form method="POST" action="{{ route('tienda.registrar') }}" class="card"><div class="card-body">
                @csrf
                <div class="form-group">
                    <label for="nombre">Nombre completo o razón social</label>
                    <input id="nombre" name="nombre" value="{{ old('nombre') }}" class="form-control @error('nombre') is-invalid @enderror" autocomplete="name" required>
                    @error('nombre')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-row">
                    <div class="form-group col-5">
                        <label for="tipo_documento">Documento</label>
                        <select id="tipo_documento" name="tipo_documento" class="custom-select">
                            @foreach (\App\Models\Cliente::TIPOS_DOCUMENTO as $k => $t)<option value="{{ $k }}" @selected(old('tipo_documento', 'DNI') === $k)>{{ $k === 'CE' ? 'C. extranjería' : $t }}</option>@endforeach
                        </select>
                    </div>
                    <div class="form-group col-7">
                        <label for="numero_documento">Número</label>
                        <input id="numero_documento" name="numero_documento" value="{{ old('numero_documento') }}" inputmode="numeric" class="form-control @error('numero_documento') is-invalid @enderror" required>
                        @error('numero_documento')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-7">
                        <label for="email">Correo</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" autocomplete="email" required>
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group col-md-5">
                        <label for="telefono">Celular</label>
                        <input id="telefono" type="tel" name="telefono" value="{{ old('telefono') }}" class="form-control @error('telefono') is-invalid @enderror" autocomplete="tel" required>
                        @error('telefono')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group col-md-6">
                        <label for="password">Contraseña</label>
                        <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password" required>
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <small class="form-text text-muted">Mínimo 8 caracteres.</small>
                    </div>
                    <div class="form-group col-md-6">
                        <label for="password_confirmation">Repite la contraseña</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" autocomplete="new-password" required>
                    </div>
                </div>
                <button class="btn btn-primary btn-block">Crear cuenta</button>
            </div></form>
            <p class="text-center mt-3">¿Ya tienes cuenta? <a href="{{ route('tienda.ingresar') }}">Ingresa</a></p>
        </div>
    </div>
@endsection
