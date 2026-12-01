<?php

namespace App\Http\Middleware;

use App\Support\Ajustes;
use Closure;
use Illuminate\Http\Request;

/** Configuración > Modo mantenimiento: solo el rol ADMINISTRADOR puede usar el panel. */
class ModoMantenimiento
{
    public function handle(Request $request, Closure $next)
    {
        if (Ajustes::bool('mantenimiento.activo') && ! $request->user()?->hasRole('ADMINISTRADOR')) {
            return response()->view('admin.mantenimiento', ['mensaje' => Ajustes::get('mantenimiento.mensaje')], 503);
        }

        return $next($request);
    }
}
