@extends('layouts.admin')

@section('title', 'Copias de seguridad')

@section('content_header')
    <x-admin.encabezado titulo="Copias de seguridad" icono="fas fa-database" :migas="['Configuración' => route('admin.configuracion.index'), 'Copias de seguridad' => null]" />
@endsection

@section('contenido')
    <div class="card card-outline card-primary">
        <div class="card-header">
            <h3 class="card-title">Copias guardadas en <code>storage/app/copias</code></h3>
            <div class="card-tools"><form method="POST" action="{{ route('admin.configuracion.backups.store') }}">@csrf<button class="btn btn-sm btn-primary"><i class="fas fa-plus"></i> Crear copia ahora</button></form></div>
        </div>
        <div class="card-body p-0">
            <p class="small text-muted px-3 pt-3">
                @if ($motor === 'sqlite')
                    Base de datos SQLite: la copia es el archivo completo (.sqlite). Para restaurarla, reemplaza <code>database/database.sqlite</code> por la copia.
                @else
                    Base de datos {{ strtoupper($motor) }}: la copia es un archivo .sql con los datos de todas las tablas. Para restaurarla, impórtalo en la misma estructura (después de <code>php artisan migrate</code>).
                @endif
                También puedes programarlas en <a href="{{ route('admin.configuracion.tareas.index') }}">Tareas programadas</a>.
            </p>
            <table class="table table-sm mb-0">
                <thead class="thead-light"><tr><th class="pl-3">Archivo</th><th>Fecha</th><th class="text-right">Tamaño</th><th class="text-right pr-3">Acciones</th></tr></thead>
                <tbody>
                    @forelse ($copias as $c)
                        <tr>
                            <td class="pl-3"><i class="fas fa-file-archive text-muted mr-1"></i>{{ $c['nombre'] }}</td>
                            <td>{{ \App\Support\Ajustes::fecha($c['fecha'], true) }}</td>
                            <td class="text-right">{{ number_format($c['tamano'] / 1024, 1) }} KB</td>
                            <td class="text-right pr-3 text-nowrap">
                                <a href="{{ route('admin.configuracion.backups.descargar', $c['nombre']) }}" class="btn btn-xs btn-success"><i class="fas fa-download"></i> Descargar</a>
                                <button class="btn btn-xs btn-danger" data-eliminar="{{ route('admin.configuracion.backups.destroy', $c['nombre']) }}" data-nombre="{{ $c['nombre'] }}"><i class="fas fa-trash"></i></button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted py-4">Aún no hay copias.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
