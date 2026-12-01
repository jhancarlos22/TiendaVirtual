{{-- Hoja de estilos del tema + color principal elegido en Configuración > Datos de la tienda --}}
@php($colorTienda = \App\Support\Ajustes::get('tienda.color', '#4f46e5'))
<link rel="stylesheet" href="{{ asset('css/tienda.css') }}?v={{ @filemtime(public_path('css/tienda.css')) }}">
@if (preg_match('/^#[0-9a-fA-F]{6}$/', (string) $colorTienda))
    <style>:root { --tv-primary: {{ $colorTienda }}; }</style>
@endif
