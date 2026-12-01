{{-- Éxito: aviso flotante que se oculta solo (tienda.js). Errores: se quedan en la página. --}}
@if (session('success'))
    <div class="tv-toasts">
        <div class="alert alert-success alert-dismissible fade show" role="status">
            <button type="button" class="close" data-dismiss="alert" aria-label="Cerrar">&times;</button>
            <i class="icon fas fa-check-circle"></i> {{ session('success') }}
        </div>
    </div>
@endif
@if (session('error'))
    <div class="alert alert-danger alert-dismissible fade show">
        <button type="button" class="close" data-dismiss="alert" aria-label="Cerrar">&times;</button>
        <i class="icon fas fa-ban"></i> {{ session('error') }}
    </div>
@endif
@if ($errors->any())
    <div class="alert alert-danger alert-dismissible fade show">
        <button type="button" class="close" data-dismiss="alert" aria-label="Cerrar">&times;</button>
        <i class="icon fas fa-exclamation-triangle"></i> Revisa los datos:
        <ul class="mb-0 mt-1">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif
