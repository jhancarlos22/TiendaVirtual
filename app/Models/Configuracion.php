<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/** Ajustes clave => valor. Leer con App\Support\Ajustes::get('tienda.nombre'). */
class Configuracion extends Model
{
    protected $table = 'configuraciones';

    protected $guarded = [];

    private static ?array $cache = null;

    public static function todos(): array
    {
        if (self::$cache === null) {
            try {
                self::$cache = Schema::hasTable('configuraciones') ? self::pluck('valor', 'clave')->all() : [];
            } catch (\Throwable) {
                self::$cache = [];
            }
        }

        return self::$cache;
    }

    public static function guardar(array $valores): void
    {
        foreach ($valores as $clave => $valor) {
            self::updateOrCreate(['clave' => $clave], ['valor' => $valor]);
        }
        self::$cache = null;
    }

    public static function limpiarCache(): void
    {
        self::$cache = null;
    }
}
