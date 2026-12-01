@extends('layouts.admin')

@section('title', $def['titulo'])

@section('content_header')
    <x-admin.encabezado :titulo="$def['titulo']" :icono="$def['icono']" :migas="['Configuración' => route('admin.configuracion.index'), $def['titulo'] => null]" />
@endsection

@section('contenido')
    <div class="row">
        <div class="col-lg-8">
            <form method="POST" action="{{ route('admin.configuracion.ajustes.update', $grupo) }}" enctype="multipart/form-data" class="card card-outline card-primary">
                @csrf @method('PUT')
                <div class="card-body">
                    <p class="text-muted">{{ $def['descripcion'] }}</p>
                    <div class="row">
                        @foreach ($def['campos'] as $campo => $c)
                            <div class="{{ in_array($c[0], ['textarea', 'imagen', 'checkbox']) || count($def['campos']) < 3 ? 'col-12' : 'col-md-6' }}">
                                <x-admin.campo :nombre="$campo" :def="$c" :valor="old($campo, $valores[$campo])" />
                                @if ($c[0] === 'imagen' && $valores[$campo])
                                    <div class="custom-control custom-checkbox mb-3" style="margin-top: -.5rem">
                                        <input type="checkbox" class="custom-control-input" id="quitar_{{ $campo }}" name="quitar_{{ $campo }}" value="1">
                                        <label class="custom-control-label small" for="quitar_{{ $campo }}">Quitar imagen</label>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="card-footer d-flex justify-content-between">
                    <a href="{{ route('admin.configuracion.index') }}" class="btn btn-default">Volver</a>
                    <div>
                        @isset($def['vista_previa'])
                            <a href="{{ route('admin.configuracion.plantillas.preview') }}" target="_blank" class="btn btn-default"><i class="fas fa-eye"></i> Vista previa</a>
                        @endisset
                        <button class="btn btn-primary"><i class="fas fa-save"></i> Guardar</button>
                    </div>
                </div>
            </form>
        </div>

        <div class="col-lg-4">
            @isset($def['integraciones'])
                <div class="card card-outline card-info">
                    <div class="card-header"><h3 class="card-title"><i class="fas fa-code"></i> Endpoints de la API</h3></div>
                    <div class="card-body small">
                        <p class="mb-1">Cabecera: <code>Authorization: Bearer TU_TOKEN</code></p>
                        <ul class="pl-3 mb-2">
                            <li><code>GET {{ url('api/v1/productos') }}</code></li>
                            <li><code>GET {{ url('api/v1/categorias') }}</code></li>
                            <li><code>GET {{ url('api/v1/pedidos/{codigo}') }}</code></li>
                        </ul>
                        <button type="button" class="btn btn-sm btn-outline-info" onclick="document.querySelector('[name=api_token]').value = Array.from(crypto.getRandomValues(new Uint8Array(24)), b => b.toString(16).padStart(2, '0')).join('')">
                            <i class="fas fa-key"></i> Generar token aleatorio</button>
                    </div>
                </div>
            @else
                <div class="callout callout-info">
                    <h5><i class="fas fa-info-circle"></i> Dónde se aplica</h5>
                    <p class="small mb-0">
                        @switch($grupo)
                            @case('tienda') El nombre y el logo cambian en el menú lateral, la pestaña del navegador, el login y los comprobantes. @break
                            @case('idioma') El idioma cambia los menús de AdminLTE y los mensajes. El formato de fecha se usa en listados y comprobantes. @break
                            @case('zona-horaria') Se aplica a las fechas de pedidos, reportes, copias de seguridad y tareas programadas. @break
                            @case('facturacion') En el detalle del pedido, el botón "Comprobante" asigna la siguiente numeración la primera vez que se imprime. @break
                            @case('notificaciones') La campana de la barra superior cuenta estos avisos según los permisos de cada usuario. @break
                            @case('plantillas-pdf') Abre un pedido y usa el botón "Comprobante". Desde el navegador puedes imprimirlo o guardarlo como PDF. @break
                            @case('mantenimiento') Los usuarios que no son ADMINISTRADOR verán una pantalla de mantenimiento hasta que lo desactives. @break
                        @endswitch
                    </p>
                </div>
            @endisset
        </div>
    </div>
@endsection
