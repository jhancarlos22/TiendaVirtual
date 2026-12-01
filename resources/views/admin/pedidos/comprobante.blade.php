{{-- Comprobante imprimible (Configuración > Plantillas de boleta/factura). Se imprime o guarda como PDF desde el navegador. --}}
@php
    $m = fn ($v) => number_format((float) $v, 2);
    $logo = ($plantilla['mostrar_logo'] ?? '0') === '1';
    $c = $pedido->cliente;
    $vistaPrevia = $vistaPrevia ?? false;
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $titulo }} {{ $numero }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Arial, Helvetica, sans-serif; color: #111; background: #e9ecef; font-size: 12px; }
        .barra { position: sticky; top: 0; background: #343a40; color: #fff; padding: 8px 14px; display: flex; gap: 8px; align-items: center; z-index: 2; }
        .barra a, .barra button { background: #fff; color: #343a40; border: 0; border-radius: 4px; padding: 5px 10px; font-weight: bold; text-decoration: none; cursor: pointer; font-size: 12px; }
        .barra a.activo { background: {{ $plantilla['color'] }}; color: #fff; }
        .barra span { flex: 1; }
        .hoja { background: #fff; margin: 16px auto; box-shadow: 0 2px 12px rgba(0,0,0,.15); }
        table { width: 100%; border-collapse: collapse; }
        .der { text-align: right; } .cen { text-align: center; }
        .a4 { width: 210mm; min-height: 297mm; padding: 14mm; }
        .cab { display: flex; justify-content: space-between; gap: 16px; }
        .cab img { max-width: 90px; max-height: 70px; object-fit: contain; margin-right: 10px; }
        .caja { border: 2px solid {{ $plantilla['color'] }}; border-radius: 6px; text-align: center; min-width: 210px; padding: 8px 14px; }
        .caja .tipo { background: {{ $plantilla['color'] }}; color: #fff; font-weight: bold; padding: 4px; margin: 6px -14px; }
        .datos { margin-top: 14px; border: 1px solid #ddd; border-radius: 6px; padding: 8px 10px; display: grid; grid-template-columns: 1fr 1fr; gap: 3px 14px; }
        .det { margin-top: 14px; } .det th { background: {{ $plantilla['color'] }}; color: #fff; padding: 6px; font-size: 11px; } .det td { padding: 6px; border-bottom: 1px solid #eee; }
        .tot { width: 250px; margin: 10px 0 0 auto; } .tot td { padding: 3px 6px; } .tot .fin td { font-weight: bold; font-size: 14px; border-top: 2px solid {{ $plantilla['color'] }}; }
        .pie { margin-top: 26px; text-align: center; color: #555; border-top: 1px solid #ddd; padding-top: 8px; }
        .ticket { width: 80mm; padding: 4mm; font-family: 'Courier New', monospace; font-size: 11px; }
        .ticket img { display: block; max-width: 60%; max-height: 55px; margin: 0 auto 4px; }
        .ticket hr { border: 0; border-top: 1px dashed #000; margin: 5px 0; }
        @media print { body { background: #fff; } .barra { display: none; } .hoja { margin: 0; box-shadow: none; } }
    </style>
    <style>@page { size: {{ $formato === 'ticket' ? '80mm auto' : 'A4' }}; margin: 0; }</style>
</head>
<body>
    <div class="barra">
        <strong>{{ $vistaPrevia ? 'Vista previa' : $numero }}</strong>
        @foreach (['a4' => 'A4', 'ticket' => 'Ticket'] as $f => $t)
            <a href="{{ $vistaPrevia ? route('admin.configuracion.plantillas.preview', ['formato' => $f]) : route('admin.pedidos.comprobante', [$pedido, 'formato' => $f]) }}" class="{{ $formato === $f ? 'activo' : '' }}">{{ $t }}</a>
        @endforeach
        <span></span>
        <button onclick="window.print()">🖨 Imprimir / Guardar PDF</button>
    </div>

    @if ($formato === 'a4')
        <div class="hoja a4">
            <div class="cab">
                <div style="display: flex">
                    @if ($logo)<img src="{{ \App\Support\Ajustes::logoUrl() }}" alt="">@endif
                    <div>
                        <div style="font-size: 16px; font-weight: bold">{{ $tienda['nombre'] }}</div>
                        @if ($tienda['razon_social'])<div>{{ $tienda['razon_social'] }}</div>@endif
                        <div>{{ $tienda['direccion'] }}</div>
                        <div>{{ collect([$tienda['telefono'], $tienda['email']])->filter()->implode(' · ') }}</div>
                    </div>
                </div>
                <div class="caja">
                    <b>R.U.C. {{ $tienda['ruc'] ?: '—' }}</b>
                    <div class="tipo">{{ $titulo }}</div>
                    <b style="font-size: 15px">{{ $numero }}</b>
                </div>
            </div>
            <div class="datos">
                <div><b>Cliente:</b> {{ $c?->nombre }}</div>
                <div><b>Fecha:</b> {{ \App\Support\Ajustes::fecha($pedido->created_at, true) }}</div>
                <div><b>{{ $c?->tipo_documento ?? 'Doc.' }}:</b> {{ $c?->numero_documento ?: '—' }}</div>
                <div><b>Pedido:</b> {{ $pedido->codigo }}</div>
                <div><b>Dirección:</b> {{ $pedido->direccion_envio ?: $c?->direccion }}</div>
                <div><b>Pago:</b> {{ $pedido->metodoPago?->nombre ?? '—' }}</div>
            </div>
            <table class="det">
                <thead><tr><th class="cen" style="width: 50px">Cant.</th><th style="text-align: left">Descripción</th><th class="der" style="width: 90px">P. unit.</th><th class="der" style="width: 90px">Importe</th></tr></thead>
                <tbody>
                    @foreach ($pedido->items as $i)
                        <tr><td class="cen">{{ $i->cantidad }}</td><td>{{ $i->descripcion }}</td><td class="der">{{ $m($i->precio) }}</td><td class="der">{{ $m($i->subtotal) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
            <table class="tot">
                @if ($pedido->descuento > 0)<tr><td>Descuento</td><td class="der">-S/ {{ $m($pedido->descuento) }}</td></tr>@endif
                @if ($pedido->envio > 0)<tr><td>Envío</td><td class="der">S/ {{ $m($pedido->envio) }}</td></tr>@endif
                <tr><td>Op. gravada</td><td class="der">S/ {{ $m($desglose['gravada']) }}</td></tr>
                <tr><td>IGV ({{ rtrim(rtrim(number_format($desglose['porcentaje'], 2), '0'), '.') }}%)</td><td class="der">S/ {{ $m($desglose['igv']) }}</td></tr>
                <tr class="fin"><td>TOTAL</td><td class="der">S/ {{ $m($pedido->total) }}</td></tr>
            </table>
            <p><b>SON: {{ $enLetras }}</b></p>
            <div class="pie">{!! nl2br(e($plantilla['pie'])) !!}</div>
        </div>
    @else
        <div class="hoja ticket">
            @if ($logo)<img src="{{ \App\Support\Ajustes::logoUrl() }}" alt="">@endif
            <div class="cen"><b>{{ $tienda['nombre'] }}</b>@if ($tienda['ruc'])<br>RUC {{ $tienda['ruc'] }}@endif @if ($tienda['direccion'])<br>{{ $tienda['direccion'] }}@endif</div>
            <hr><div class="cen"><b>{{ $titulo }}<br>{{ $numero }}</b></div><hr>
            <div>Fecha: {{ \App\Support\Ajustes::fecha($pedido->created_at, true) }}</div>
            <div>Cliente: {{ $c?->nombre }}</div>
            @if ($c?->numero_documento)<div>{{ $c->tipo_documento }}: {{ $c->numero_documento }}</div>@endif
            <hr>
            <table>
                @foreach ($pedido->items as $i)
                    <tr><td colspan="2">{{ $i->descripcion }}</td></tr>
                    <tr><td>{{ $i->cantidad }} x {{ $m($i->precio) }}</td><td class="der">{{ $m($i->subtotal) }}</td></tr>
                @endforeach
            </table>
            <hr>
            <table>
                @if ($pedido->descuento > 0)<tr><td>Descuento</td><td class="der">-{{ $m($pedido->descuento) }}</td></tr>@endif
                @if ($pedido->envio > 0)<tr><td>Envío</td><td class="der">{{ $m($pedido->envio) }}</td></tr>@endif
                <tr><td>Op. gravada</td><td class="der">{{ $m($desglose['gravada']) }}</td></tr>
                <tr><td>IGV</td><td class="der">{{ $m($desglose['igv']) }}</td></tr>
                <tr><td><b>TOTAL S/</b></td><td class="der"><b>{{ $m($pedido->total) }}</b></td></tr>
            </table>
            <div>SON: {{ $enLetras }}</div>
            <hr><div class="cen">{!! nl2br(e($plantilla['pie'])) !!}</div>
        </div>
    @endif
</body>
</html>
