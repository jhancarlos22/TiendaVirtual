{{--
    Campo de formulario genérico (usado por catálogos y ajustes).
    <x-admin.campo nombre="precio" :def="['decimal', 'Precio', 'required']" :valor="$x" :opciones="[...]" />
--}}
@props(['nombre', 'def', 'valor' => null, 'opciones' => [], 'prefijo' => ''])
@php
    [$tipo, $etiqueta] = $def;
    $extra = $def[3] ?? [];
    $reglas = is_string($def[2] ?? null) ? $def[2] : '';
    $requerido = str_contains($reglas, 'required') && ! str_contains($reglas, 'required_if');
    $id = $prefijo.$nombre;
@endphp
<div class="form-group">
    @if ($tipo === 'checkbox')
        <input type="hidden" name="{{ $nombre }}" value="0">
        <div class="custom-control custom-switch">
            <input type="checkbox" class="custom-control-input" id="{{ $id }}" name="{{ $nombre }}" value="1" @checked((bool) $valor)>
            <label class="custom-control-label font-weight-normal" for="{{ $id }}">{{ $etiqueta }}</label>
        </div>
    @else
        <label for="{{ $id }}">{{ $etiqueta }} @if ($requerido)<span class="text-danger">*</span>@endif</label>
        @switch($tipo)
            @case('select')
                <select id="{{ $id }}" name="{{ $nombre }}" class="form-control">
                    @foreach ($extra['opciones'] as $k => $texto)
                        <option value="{{ $k }}" @selected((string) $valor === (string) $k)>{{ $texto }}</option>
                    @endforeach
                </select>
                @break
            @case('modelo')
                <select id="{{ $id }}" name="{{ $nombre }}" class="form-control">
                    @if (! $requerido)<option value="">{{ $extra['vacio'] ?? '— Seleccionar —' }}</option>@endif
                    @foreach ($opciones as $k => $texto)
                        <option value="{{ $k }}" @selected((string) $valor === (string) $k)>{{ $texto }}</option>
                    @endforeach
                </select>
                @break
            @case('textarea')
                <textarea id="{{ $id }}" name="{{ $nombre }}" rows="{{ $extra['filas'] ?? 3 }}" class="form-control">{{ $valor }}</textarea>
                @break
            @case('color')
                <input type="color" id="{{ $id }}" name="{{ $nombre }}" value="{{ $valor ?: '#007bff' }}" class="form-control" style="max-width: 90px; height: 38px;">
                @break
            @case('imagen')
                @if ($valor)
                    <div class="mb-2"><img src="{{ \App\Support\Archivos::url($valor) }}" alt="" style="max-height: 80px; max-width: 220px;" class="img-thumbnail"></div>
                @endif
                <div class="custom-file">
                    <input type="file" id="{{ $id }}" name="{{ $nombre }}" accept="image/*" class="custom-file-input">
                    <label class="custom-file-label" for="{{ $id }}">{{ $valor ? 'Cambiar imagen' : 'Elegir imagen' }}</label>
                </div>
                @break
            @case('secreto')
                <input type="password" id="{{ $id }}" name="{{ $nombre }}" value="" autocomplete="new-password" class="form-control" placeholder="{{ $valor ? '•••••••• (guardada)' : '' }}">
                @break
            @case('solo_lectura')
                <input type="text" id="{{ $id }}" value="{{ $valor ?? 0 }}" class="form-control" readonly>
                @break
            @default
                @php
                    $html = match ($tipo) { 'decimal' => 'number', 'datetime' => 'datetime-local', default => $tipo };
                    if ($tipo === 'datetime' && $valor) { $valor = \Illuminate\Support\Carbon::parse($valor)->format('Y-m-d\TH:i'); }
                    if ($tipo === 'date' && $valor) { $valor = \Illuminate\Support\Carbon::parse($valor)->format('Y-m-d'); }
                @endphp
                <input type="{{ $html }}" id="{{ $id }}" name="{{ $nombre }}" value="{{ $valor }}" class="form-control"
                    @if ($tipo === 'decimal') step="0.01" @endif
                    @if (in_array($tipo, ['number', 'decimal'])) min="0" @endif
                    @if (! empty($extra['mayusculas'])) style="text-transform: uppercase" @endif
                    @isset($extra['placeholder']) placeholder="{{ $extra['placeholder'] }}" @endisset
                    @if ($requerido) required @endif>
        @endswitch
    @endif
    @isset($extra['ayuda'])<small class="form-text text-muted">{{ $extra['ayuda'] }}</small>@endisset
</div>
