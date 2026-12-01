@props(['titulo', 'valor', 'icono', 'color' => 'primary', 'url' => null, 'extra' => null, 'variacion' => null])
{{--
    Tarjeta de indicador del dashboard.
    <x-admin.kpi titulo="Ventas del mes" valor="S/ 1,200.00" icono="fas fa-coins" color="success" :url="..." :variacion="12.5" extra="vs. mes anterior" />
    variacion: porcentaje (+/-) que se pinta en verde o rojo. null = no se muestra.
--}}
@php($tag = $url ? 'a' : 'div')
<{{ $tag }} @if ($url) href="{{ $url }}" @endif {{ $attributes->merge(['class' => "card tv-kpi tv-kpi-{$color}"]) }}>
    <div class="tv-kpi-icono"><i class="{{ $icono }}"></i></div>
    <div class="min-w-0">
        <div class="tv-kpi-titulo">{{ $titulo }}</div>
        <div class="tv-kpi-valor">{{ $valor }}</div>
        @if (! is_null($variacion) || $extra)
            <div class="tv-kpi-extra text-muted">
                @if (! is_null($variacion))
                    <span class="font-weight-bold {{ $variacion >= 0 ? 'text-success' : 'text-danger' }}">
                        <i class="fas fa-arrow-{{ $variacion >= 0 ? 'up' : 'down' }}"></i> {{ number_format(abs($variacion), 1) }}%
                    </span>
                @endif
                {{ $extra }}
            </div>
        @endif
    </div>
</{{ $tag }}>
