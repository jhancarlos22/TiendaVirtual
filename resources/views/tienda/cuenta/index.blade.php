@extends('tienda.layout')

@section('titulo', 'Mi cuenta')

@section('contenido')
    <div class="container tp-pagina">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div>
                <h1 class="tp-h1 mb-0">Hola, {{ \Illuminate\Support\Str::of($cliente->nombre)->explode(' ')->first() }}</h1>
                <p class="text-muted mb-0">{{ $cliente->email }} · {{ $cliente->documento }}</p>
            </div>
            <form method="POST" action="{{ route('tienda.salir') }}">@csrf<button class="btn btn-default btn-sm"><i class="fas fa-sign-out-alt mr-1"></i> Cerrar sesión</button></form>
        </div>

        <div class="row">
            <div class="col-lg-8 mb-4">
                <div class="card">
                    <div class="card-body pb-0"><h2 class="h5">Mis pedidos</h2></div>
                    @if ($pedidos->isEmpty())
                        <div class="tp-vacio py-4"><i class="fas fa-receipt"></i><p>Aún no tienes pedidos.</p><a href="{{ route('tienda.catalogo') }}" class="btn btn-primary btn-sm">Ir al catálogo</a></div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead><tr><th>Pedido</th><th>Fecha</th><th class="text-center">Productos</th><th class="text-right">Total</th><th>Estado</th></tr></thead>
                                <tbody>
                                    @foreach ($pedidos as $p)
                                        <tr>
                                            <td><a href="{{ route('tienda.pedido', $p->codigo) }}" class="font-weight-bold">{{ $p->codigo }}</a></td>
                                            <td>{{ $p->created_at->format('d/m/Y') }}</td>
                                            <td class="text-center">{{ $p->items_count }}</td>
                                            <td class="text-right">S/ {{ number_format($p->total, 2) }}</td>
                                            <td><span class="badge badge-{{ $p->estado->color }}">{{ $p->estado->nombre }}</span></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="p-3">{{ $pedidos->links() }}</div>
                    @endif
                </div>
            </div>

            <div class="col-lg-4">
                <form method="POST" action="{{ route('tienda.cuenta.actualizar') }}" class="card mb-3"><div class="card-body">
                    @csrf @method('PUT')
                    <h2 class="h6 mb-3">Mis datos de entrega</h2>
                    <div class="form-group">
                        <label for="telefono">Celular</label>
                        <input id="telefono" name="telefono" value="{{ old('telefono', $cliente->telefono) }}" class="form-control @error('telefono') is-invalid @enderror" required>
                    </div>
                    <div class="form-group">
                        <label for="direccion">Dirección</label>
                        <input id="direccion" name="direccion" value="{{ old('direccion', $cliente->direccion) }}" class="form-control">
                    </div>
                    <div class="form-row">
                        <div class="form-group col-6"><label for="distrito">Distrito</label><input id="distrito" name="distrito" value="{{ old('distrito', $cliente->distrito) }}" class="form-control"></div>
                        <div class="form-group col-6"><label for="provincia">Provincia</label><input id="provincia" name="provincia" value="{{ old('provincia', $cliente->provincia) }}" class="form-control"></div>
                    </div>
                    <div class="form-group"><label for="departamento">Departamento</label><input id="departamento" name="departamento" value="{{ old('departamento', $cliente->departamento) }}" class="form-control"></div>
                    <button class="btn btn-primary btn-sm">Guardar</button>
                </div></form>

                <form method="POST" action="{{ route('tienda.cuenta.contrasena') }}" class="card"><div class="card-body">
                    @csrf @method('PUT')
                    <h2 class="h6 mb-3">Cambiar contraseña</h2>
                    <div class="form-group">
                        <label for="actual">Contraseña actual</label>
                        <input id="actual" type="password" name="actual" class="form-control @error('actual') is-invalid @enderror" autocomplete="current-password" required>
                        @error('actual')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group">
                        <label for="password">Nueva contraseña</label>
                        <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password" required>
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group">
                        <label for="password_confirmation">Repite la nueva contraseña</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" autocomplete="new-password" required>
                    </div>
                    <button class="btn btn-default btn-sm">Actualizar contraseña</button>
                </div></form>
            </div>
        </div>
    </div>
@endsection
