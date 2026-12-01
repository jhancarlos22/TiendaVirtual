@extends('layouts.admin')

@section('title', 'Configuración')

@section('content_header')
    <x-admin.encabezado titulo="Configuración" icono="fas fa-cog" :migas="['Configuración' => null]" />
@endsection

@section('contenido')
    <div class="row">
        @foreach ($bloques as $titulo => [$icono, $items])
            <div class="col-md-6 col-xl-4">
                <div class="card card-outline card-primary">
                    <div class="card-header bg-light"><h3 class="card-title font-weight-bold"><i class="{{ $icono }} mr-1 text-primary"></i> {{ $titulo }}</h3></div>
                    <div class="card-body py-2">
                        <ul class="list-unstyled mb-0">
                            @foreach ($items as $texto => $url)
                                <li class="py-1"><i class="fas fa-angle-right text-primary mr-2"></i><a href="{{ $url }}" class="text-dark">{{ $texto }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endsection
