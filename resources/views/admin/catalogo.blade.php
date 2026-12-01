{{-- Pantalla genérica para los catálogos definidos en App\Support\Catalogos --}}
@extends('layouts.admin')

@php
    use App\Support\Catalogos;
    $modulos = ['productos' => 'Productos', 'pedidos' => 'Pedidos', 'pagos' => 'Pagos', 'envios' => 'Envíos', 'promociones' => 'Promociones', 'configuracion' => 'Configuración'];
    $columnas = collect($def['campos'])->reject(fn ($c) => in_array($c[0], ['textarea', 'secreto']) || ! empty($c[3]['oculto_tabla']));
    $tieneImagen = collect($def['campos'])->contains(fn ($c) => $c[0] === 'imagen');
    $migas = $def['modulo'] === 'configuracion'
        ? ['Configuración' => route('admin.configuracion.index'), $def['titulo'] => null]
        : [$modulos[$def['modulo']] => null, $def['titulo'] => null];
@endphp

@section('title', $def['titulo'])

@section('content_header')
    <x-admin.encabezado :titulo="$def['titulo']" :icono="$def['icono']" :migas="$migas" />
@endsection

@section('contenido')
    <div class="card card-outline card-primary">
        <div class="card-header">
            <form method="GET" class="form-inline float-left">
                <div class="input-group input-group-sm">
                    <input type="search" name="buscar" value="{{ request('buscar') }}" class="form-control" placeholder="Buscar...">
                    <div class="input-group-append"><button class="btn btn-default"><i class="fas fa-search"></i></button></div>
                </div>
            </form>
            <div class="card-tools">
                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#modalNuevo">
                    <i class="fas fa-plus"></i> Nuevo
                </button>
            </div>
        </div>
        <div class="card-body p-0">
            <p class="text-muted small px-3 pt-3 mb-2"><i class="fas fa-info-circle"></i> {{ $def['descripcion'] }}</p>
            <div class="table-responsive">
                <table class="table table-hover table-striped table-sm mb-0">
                    <thead class="thead-light">
                        <tr>
                            <th class="pl-3" style="width: 50px">#</th>
                            @foreach ($columnas as $campo => $c)
                                <th class="{{ in_array($c[0], ['checkbox', 'number', 'decimal', 'solo_lectura']) ? 'text-center' : '' }}">{{ \Illuminate\Support\Str::before($c[1], ' (') }}</th>
                            @endforeach
                            @isset($def['contar'])<th class="text-center">En uso</th>@endisset
                            <th class="text-right pr-3" style="width: 120px">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($registros as $r)
                            <tr>
                                <td class="pl-3 text-muted">{{ $registros->firstItem() + $loop->index }}</td>
                                @foreach ($columnas as $campo => $c)
                                    @php $v = $r->$campo; $extra = $c[3] ?? []; @endphp
                                    <td class="{{ in_array($c[0], ['checkbox', 'number', 'decimal', 'solo_lectura']) ? 'text-center' : '' }} {{ $loop->first && $c[0] !== 'imagen' ? 'font-weight-bold' : '' }}">
                                        @switch($c[0])
                                            @case('checkbox')
                                                @if ($campo === 'activo')
                                                    <span class="badge badge-{{ $v ? 'success' : 'secondary' }}">{{ $v ? 'Sí' : 'No' }}</span>
                                                @else
                                                    <i class="fas {{ $v ? 'fa-check text-success' : 'fa-minus text-muted' }}"></i>
                                                @endif
                                                @break
                                            @case('select')
                                                @if (! empty($extra['insignia']))
                                                    <span class="badge badge-{{ $v }}">{{ $extra['opciones'][$v] ?? $v }}</span>
                                                @else
                                                    {{ $extra['opciones'][$v] ?? $v }}
                                                @endif
                                                @break
                                            @case('modelo')
                                                {{ isset($extra['relacion']) ? $r->{$extra['relacion']}?->{$extra['mostrar']} : ($opciones[$campo][$v] ?? '') }}
                                                @if (! $v)<span class="text-muted">—</span>@endif
                                                @break
                                            @case('imagen') <img src="{{ \App\Support\Archivos::url($v) }}" class="thumb" alt=""> @break
                                            @case('decimal') {{ $v === null ? '—' : number_format($v, 2) }} @break
                                            @case('date') {{ $v ? \Illuminate\Support\Carbon::parse($v)->format('d/m/Y') : '—' }} @break
                                            @case('datetime') {{ $v ? \Illuminate\Support\Carbon::parse($v)->format('d/m/Y H:i') : '—' }} @break
                                            @case('color') <span class="badge-color" style="background: {{ $v }}"></span> {{ $v }} @break
                                            @default {{ $v === null || $v === '' ? '—' : $v }}
                                        @endswitch
                                    </td>
                                @endforeach
                                @isset($def['contar'])<td class="text-center"><span class="badge badge-light">{{ $r->{$def['contar'].'_count'} }}</span></td>@endisset
                                <td class="text-right pr-3 text-nowrap">
                                    <button type="button" class="btn btn-xs btn-warning" data-toggle="modal" data-target="#modal{{ $r->id }}" title="Editar"><i class="fas fa-edit"></i></button>
                                    <button type="button" class="btn btn-xs btn-danger" title="Eliminar"
                                        data-eliminar="{{ route(Catalogos::ruta($slug, 'destroy'), $r->id) }}" data-nombre="{{ $r->{array_key_first($def['campos'])} instanceof \Illuminate\Support\Carbon ? '' : $r->{array_key_first($def['campos'])} }}">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="20" class="text-center text-muted py-4">No hay registros{{ request('buscar') ? ' para "'.request('buscar').'"' : '' }}.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($registros->hasPages())
            <div class="card-footer clearfix">{{ $registros->links() }}</div>
        @endif
    </div>

    {{-- Modales de nuevo y edición --}}
    @php $nuevo = new ($def['modelo'])(['activo' => true, 'orden' => 0, 'comision' => 0, 'comision_porcentaje' => 0, 'comision_fija' => 0, 'minimo_compra' => 0, 'tipo_cambio' => 1, 'dias_min' => 1, 'dias_max' => 3]); @endphp
    @foreach ($registros->getCollection()->concat([$nuevo]) as $r)
        @php $idModal = $r->exists ? 'modal'.$r->id : 'modalNuevo'; $usarOld = old('_modal') === $idModal; @endphp
        <div class="modal fade" id="{{ $idModal }}" tabindex="-1">
            <div class="modal-dialog {{ count($def['campos']) > 6 ? 'modal-lg' : '' }}">
                <form method="POST" enctype="{{ $tieneImagen ? 'multipart/form-data' : 'application/x-www-form-urlencoded' }}"
                    action="{{ $r->exists ? route(Catalogos::ruta($slug, 'update'), [$r->id, 'page' => request('page')]) : route(Catalogos::ruta($slug, 'store')) }}" class="modal-content">
                    @csrf
                    @if ($r->exists) @method('PUT') @endif
                    <input type="hidden" name="_modal" value="{{ $idModal }}">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="{{ $def['icono'] }} mr-1"></i>
                            {{ $r->exists ? 'Editar' : (empty($def['femenino']) ? 'Nuevo' : 'Nueva') }} {{ $def['singular'] }}</h5>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body">
                        <div class="row">
                            @foreach ($def['campos'] as $campo => $c)
                                @php
                                    $ancho = count($def['campos']) > 6 && ! in_array($c[0], ['textarea', 'imagen']) ? 'col-md-6' : 'col-12';
                                    $valor = $usarOld && ! in_array($c[0], ['imagen', 'secreto', 'solo_lectura']) ? old($campo) : $r->$campo;
                                @endphp
                                <div class="{{ $ancho }}">
                                    <x-admin.campo :nombre="$campo" :def="$c" :valor="$valor" :opciones="$opciones[$campo] ?? []" :prefijo="$idModal.'_'" />
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> {{ $r->exists ? 'Actualizar' : 'Guardar' }}</button>
                    </div>
                </form>
            </div>
        </div>
    @endforeach
@endsection
