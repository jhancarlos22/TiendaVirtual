{{--
    Layout base del panel. Todas las pantallas extienden este layout:
      @extends('layouts.admin')
      @section('title', 'Título')
      @section('content_header') <x-admin.encabezado ... /> @endsection
      @section('contenido') ... @endsection
      @push('js') ... @endpush   (AdminLTE imprime la pila 'js' después de jQuery)

    Estilos: public/css/tienda.css   ·   Comportamiento común: public/js/tienda.js
--}}
@extends('adminlte::page')

@section('content')
    @include('admin.partials.alertas')
    @yield('contenido')

    {{-- Formulario único para eliminar (se usa con data-eliminar="URL") --}}
    <form id="formEliminar" method="POST" class="d-none">@csrf @method('DELETE')</form>

    {{-- Ventana de confirmación (la abre tienda.js) --}}
    <div class="modal fade" id="modalConfirmar" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-body text-center pt-4">
                    <div class="tv-kpi-icono mx-auto mb-3" style="background: rgba(220,38,38,.12); color: var(--tv-danger); width: 52px;"><i class="fas fa-trash-alt"></i></div>
                    <h5 class="mb-1" data-titulo>¿Eliminar?</h5>
                    <p class="text-muted small mb-0" data-mensaje>Esta acción no se puede deshacer.</p>
                </div>
                <div class="modal-footer border-0 justify-content-center pb-4">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-danger" data-aceptar>Sí, eliminar</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('css')
    @include('partials.tema')
@endsection

@section('js')
    <script src="{{ asset('js/tienda.js') }}?v={{ @filemtime(public_path('js/tienda.js')) }}"></script>
    @if ($errors->any() && old('_modal'))
        {{-- Si hubo errores de validación, se vuelve a abrir el modal que se estaba usando --}}
        <script>$(function () { $('#{{ old('_modal') }}').modal('show'); });</script>
    @endif
@endsection
