<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Imágenes subidas desde el panel. Se guardan en public/uploads/{carpeta}
 * para que funcionen sin ejecutar "php artisan storage:link".
 */
class Archivos
{
    public static function guardar(UploadedFile $archivo, string $carpeta): string
    {
        $nombre = Str::random(20).'.'.($archivo->guessExtension() ?: 'jpg');
        $archivo->move(public_path("uploads/{$carpeta}"), $nombre);

        return "uploads/{$carpeta}/{$nombre}";
    }

    public static function reemplazar(?string $anterior, UploadedFile $archivo, string $carpeta): string
    {
        self::borrar($anterior);

        return self::guardar($archivo, $carpeta);
    }

    public static function borrar(?string $ruta): void
    {
        if ($ruta && str_starts_with($ruta, 'uploads/')) {
            File::delete(public_path($ruta));
        }
    }

    public static function url(?string $ruta): ?string
    {
        if (! $ruta) {
            return null;
        }

        return str_starts_with($ruta, 'uploads/') || str_starts_with($ruta, 'http') ? asset($ruta) : asset('storage/'.$ruta);
    }
}
