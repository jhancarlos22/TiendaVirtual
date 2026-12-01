@php($nombre = \App\Support\Ajustes::get('tienda.nombre'))
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $nombre }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome-free/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/adminlte/dist/css/adminlte.min.css') }}">
    @include('partials.tema')
    <link rel="stylesheet" href="{{ asset('css/tienda-publica.css') }}">
</head>
<body class="tp tp-cerrada">
    <div class="tp-caja-centro text-center">
        <span class="tp-marca-icono tp-marca-grande"><img src="{{ asset('img/logo.svg') }}" alt=""></span>
        <h1 class="tp-h1 mt-3">{{ $nombre }}</h1>
        <p class="lead text-muted">{{ $mensaje }}</p>
        <p class="text-muted small">Vuelve en unos minutos. ¡Gracias por tu paciencia!</p>
    </div>
</body>
</html>
