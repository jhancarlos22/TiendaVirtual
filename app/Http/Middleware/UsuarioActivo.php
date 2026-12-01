<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Cierra la sesión de un usuario desactivado (Usuarios > estado inactivo). */
class UsuarioActivo
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user() && ! $request->user()->estaActivo()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => __('auth.inactive')]);
        }

        return $next($request);
    }
}
