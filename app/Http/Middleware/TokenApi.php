<?php

namespace App\Http\Middleware;

use App\Support\Ajustes;
use Closure;
use Illuminate\Http\Request;

/** Configuración > Integraciones / API: valida "Authorization: Bearer TOKEN". */
class TokenApi
{
    public function handle(Request $request, Closure $next)
    {
        $token = (string) Ajustes::get('integraciones.api_token');
        if (! Ajustes::bool('integraciones.api_activa') || $token === '') {
            return response()->json(['error' => 'La API está desactivada.'], 503);
        }
        if (! hash_equals($token, (string) $request->bearerToken())) {
            return response()->json(['error' => 'Token inválido.'], 401);
        }

        return $next($request);
    }
}
