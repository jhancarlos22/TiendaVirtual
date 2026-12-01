<?php

use App\Http\Middleware\ModoMantenimiento;
use App\Http\Middleware\TiendaAbierta;
use App\Http\Middleware\TokenApi;
use App\Http\Middleware\UsuarioActivo;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'usuario.activo' => UsuarioActivo::class,
            'mantenimiento' => ModoMantenimiento::class,
            'tienda.abierta' => TiendaAbierta::class,
            'token.api' => TokenApi::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
        ]);
        // La cookie del modo oscuro la escribe el navegador (public/js/tienda.js), por eso no va cifrada
        $middleware->encryptCookies(except: ['tv_tema']);
        // Invitados: el cliente de la tienda va a su login y el personal al login del panel
        $middleware->redirectGuestsTo(fn ($request) => $request->routeIs('tienda.*') ? route('tienda.ingresar') : route('login'));
        $middleware->redirectUsersTo(fn ($request) => $request->routeIs('tienda.*') ? route('tienda.cuenta') : route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
