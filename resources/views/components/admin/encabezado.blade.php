@props(['titulo', 'icono' => null, 'migas' => []])
{{-- Encabezado de página con migas de pan. migas = ['Texto' => 'url', 'Actual' => null] --}}
<div class="d-flex flex-wrap justify-content-between align-items-center">
    <h1 class="m-0 text-dark">
        @if ($icono)<i class="{{ $icono }} mr-1 text-primary"></i>@endif
        {{ $titulo }}
    </h1>
    <ol class="breadcrumb float-sm-right m-0 bg-transparent p-0">
        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}"><i class="fas fa-home"></i> Inicio</a></li>
        @foreach ($migas as $texto => $url)
            <li class="breadcrumb-item {{ $url ? '' : 'active' }}">@if ($url)<a href="{{ $url }}">{{ $texto }}</a>@else{{ $texto }}@endif</li>
        @endforeach
    </ol>
</div>
@if (trim($slot))
    <div class="mt-2">{{ $slot }}</div>
@endif
