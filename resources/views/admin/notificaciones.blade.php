@extends('layouts.admin')

@section('title', 'Notificaciones')

@section('content_header')
    <x-admin.encabezado titulo="Notificaciones" icono="fas fa-bell" :migas="['Notificaciones' => null]" />
@endsection

@section('contenido')
    <div class="card card-outline card-primary" style="max-width: 640px">
        <div class="list-group list-group-flush">
            @forelse ($avisos as [$texto, $icono, $url, $n])
                <a href="{{ $url }}" class="list-group-item list-group-item-action"><i class="{{ $icono }} mr-2"></i> <b>{{ $n }}</b> {{ $texto }}</a>
            @empty
                <div class="list-group-item text-muted">No tienes notificaciones pendientes.</div>
            @endforelse
        </div>
        @can('modulo.configuracion')
            <div class="card-footer small"><a href="{{ route('admin.configuracion.ajustes', 'notificaciones') }}">Elegir qué avisos mostrar</a></div>
        @endcan
    </div>
@endsection
