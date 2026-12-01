@extends('layouts.admin')

@section('title', 'Tareas programadas')

@section('content_header')
    <x-admin.encabezado titulo="Tareas programadas" icono="fas fa-clock" :migas="['Configuración' => route('admin.configuracion.index'), 'Tareas programadas' => null]" />
@endsection

@section('contenido')
    <div class="callout callout-warning py-2 small">
        Las tareas corren solas si el programador de Laravel está activo. En el servidor agrega al <b>cron</b>:
        <code class="d-block my-1">* * * * * cd {{ base_path() }} && php artisan schedule:run >> /dev/null 2>&1</code>
        En tu PC deja abierto <code>php artisan schedule:work</code>. También puedes usar <b>Ejecutar ahora</b>.
    </div>
    <div class="card card-outline card-primary">
        <div class="card-header"><h3 class="card-title">Tareas</h3><div class="card-tools"><button class="btn btn-sm btn-primary" data-toggle="modal" data-target="#modalNueva"><i class="fas fa-plus"></i> Nueva</button></div></div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-sm table-hover mb-0">
                <thead class="thead-light"><tr><th class="pl-3">Tarea</th><th>Frecuencia</th><th>Última ejecución</th><th class="text-center">Estado</th><th class="text-right pr-3">Acciones</th></tr></thead>
                <tbody>
                    @forelse ($tareas as $t)
                        <tr>
                            <td class="pl-3"><b>{{ $t->nombre }}</b><div class="small text-muted">{{ $acciones[$t->accion][1] ?? $t->accion }} @if ($t->parametro && ($acciones[$t->accion][2] ?? null))· {{ $acciones[$t->accion][2] }}: <b>{{ $t->parametro }}</b>@endif</div></td>
                            <td class="small">{{ $t->descripcion_frecuencia }}</td>
                            <td class="small">@if ($t->ultima_ejecucion){{ \App\Support\Ajustes::fecha($t->ultima_ejecucion, true) }}<div class="text-muted">{{ $t->ultimo_resultado }}</div>@else<span class="text-muted">Nunca</span>@endif</td>
                            <td class="text-center"><span class="badge badge-{{ $t->activo ? 'success' : 'secondary' }}">{{ $t->activo ? 'Activa' : 'Inactiva' }}</span></td>
                            <td class="text-right pr-3 text-nowrap">
                                <form method="POST" action="{{ route('admin.configuracion.tareas.ejecutar', $t) }}" class="d-inline">@csrf<button class="btn btn-xs btn-primary"><i class="fas fa-play"></i> Ejecutar ahora</button></form>
                                <button class="btn btn-xs btn-warning" data-toggle="modal" data-target="#modal{{ $t->id }}"><i class="fas fa-edit"></i></button>
                                <button class="btn btn-xs btn-danger" data-eliminar="{{ route('admin.configuracion.tareas.destroy', $t) }}" data-nombre="{{ $t->nombre }}"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No hay tareas programadas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @foreach ($tareas->concat([new \App\Models\TareaProgramada(['activo' => true, 'frecuencia' => 'diaria', 'hora' => '03:00', 'dia_semana' => 1])]) as $t)
        @php $id = $t->exists ? 'modal'.$t->id : 'modalNueva'; @endphp
        <div class="modal fade" id="{{ $id }}" tabindex="-1">
            <div class="modal-dialog">
                <form method="POST" action="{{ $t->exists ? route('admin.configuracion.tareas.update', $t) : route('admin.configuracion.tareas.store') }}" class="modal-content">
                    @csrf @if ($t->exists) @method('PUT') @endif
                    <input type="hidden" name="_modal" value="{{ $id }}">
                    <div class="modal-header"><h5 class="modal-title">{{ $t->exists ? 'Editar tarea' : 'Nueva tarea' }}</h5><button type="button" class="close" data-dismiss="modal">&times;</button></div>
                    <div class="modal-body">
                        <div class="form-group"><label>Nombre</label><input name="nombre" value="{{ $t->nombre }}" class="form-control" required></div>
                        <div class="form-group"><label>Acción</label>
                            <select name="accion" class="form-control">@foreach ($acciones as $k => [$n, $d, $p])<option value="{{ $k }}" @selected($t->accion === $k)>{{ $n }}{{ $p ? ' ('.$p.')' : '' }}</option>@endforeach</select></div>
                        <div class="form-group"><label>Parámetro</label><input type="number" min="1" name="parametro" value="{{ $t->parametro }}" class="form-control"><small class="text-muted">Solo para las acciones que lo indican entre paréntesis.</small></div>
                        <div class="form-row">
                            <div class="form-group col-4"><label>Frecuencia</label><select name="frecuencia" class="form-control">@foreach (\App\Models\TareaProgramada::FRECUENCIAS as $k => $n)<option value="{{ $k }}" @selected($t->frecuencia === $k)>{{ $n }}</option>@endforeach</select></div>
                            <div class="form-group col-4"><label>Hora</label><input type="time" name="hora" value="{{ $t->hora }}" class="form-control" required></div>
                            <div class="form-group col-4"><label>Día (semanal)</label><select name="dia_semana" class="form-control">@foreach (\App\Models\TareaProgramada::DIAS as $k => $n)<option value="{{ $k }}" @selected((int) $t->dia_semana === $k)>{{ $n }}</option>@endforeach</select></div>
                        </div>
                        <div class="custom-control custom-switch"><input type="checkbox" class="custom-control-input" id="act{{ $id }}" name="activo" value="1" @checked($t->activo)><label class="custom-control-label" for="act{{ $id }}">Activa</label></div>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Cancelar</button><button class="btn btn-primary">Guardar</button></div>
                </form>
            </div>
        </div>
    @endforeach
@endsection
