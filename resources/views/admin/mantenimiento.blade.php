<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>En mantenimiento | {{ \App\Support\Ajustes::get('tienda.nombre') }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/adminlte/dist/css/adminlte.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome-free/css/all.min.css') }}">
</head>
<body class="hold-transition login-page">
    <div class="text-center" style="max-width: 460px">
        <img src="{{ \App\Support\Ajustes::logoUrl() }}" alt="" style="max-height: 80px" class="mb-3">
        <div class="card card-outline card-warning">
            <div class="card-body">
                <i class="fas fa-tools fa-3x text-warning mb-3"></i>
                <h4>Sistema en mantenimiento</h4>
                <p class="text-muted" style="white-space: pre-line">{{ $mensaje }}</p>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-default btn-sm">Cerrar sesión</button></form>
            </div>
        </div>
    </div>
</body>
</html>
