<?php

namespace App\Http\Middleware;

use App\Support\Ajustes;
use Closure;
use Illuminate\Http\Request;

/**
 * Cierra la tienda pública si está desactivada (Configuración > Tienda online)
 * o en modo mantenimiento. Los usuarios del panel con rol ADMINISTRADOR la siguen viendo.
 */
class TiendaAbierta
{
    public function handle(Request $request, Closure $next)
    {
        $cerrada = ! Ajustes::bool('tienda-online.activa') || Ajustes::bool('mantenimiento.activo');

        if ($cerrada && ! auth('web')->user()?->hasRole('ADMINISTRADOR')) {
            return response()->view('tienda.cerrada', [
                'mensaje' => Ajustes::bool('mantenimiento.activo') ? Ajustes::get('mantenimiento.mensaje') : 'Nuestra tienda en línea no está disponible en este momento.',
            ], 503);
        }

        return $next($request);
    }
}
