@extends('tienda.layout')

@section('titulo', 'Ingresar')

@section('contenido')
    <div class="container tp-pagina">
        <div class="tp-caja-centro">
            <div class="text-center mb-4">
                <h1 class="tp-h1">Ingresa a tu cuenta</h1>
                <p class="text-muted">Mira tus pedidos y compra más rápido.</p>
            </div>
            <form method="POST" action="{{ route('tienda.login') }}" class="card"><div class="card-body">
                @csrf
                <div class="form-group">
                    <label for="email">Correo</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" autocomplete="email" required autofocus>
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-group">
                    <label for="password">Contraseña</label>
                    <input id="password" type="password" name="password" class="form-control" autocomplete="current-password" required>
                </div>
                <div class="custom-control custom-checkbox mb-3">
                    <input type="checkbox" class="custom-control-input" id="recordar" name="recordar" value="1">
                    <label class="custom-control-label" for="recordar">Recordarme</label>
                </div>
                <button class="btn btn-primary btn-block">Ingresar</button>
            </div></form>
            <p class="text-center mt-3">¿Aún no tienes cuenta? <a href="{{ route('tienda.registro') }}">Créala aquí</a></p>
            <p class="text-center small text-muted">¿Olvidaste tu contraseña? Escríbenos y te ayudamos a recuperarla.</p>
        </div>
    </div>
@endsection
