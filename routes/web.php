<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\ResetPasswordController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Autenticación (vistas de AdminLTE)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('login', [LoginController::class, 'login'])->middleware('throttle:10,1');
    Route::get('password/reset', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
    Route::post('password/email', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email')->middleware('throttle:5,1');
    Route::get('password/reset/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
    Route::post('password/reset', [ResetPasswordController::class, 'reset'])->name('password.update');
});

Route::post('logout', [LoginController::class, 'logout'])->middleware('auth:web')->name('logout');

/*
|--------------------------------------------------------------------------
| Tienda pública (catálogo, carrito, checkout y cuenta del cliente)
|--------------------------------------------------------------------------
| Vive en la raíz del sitio. Ver routes/tienda.php.
*/
require __DIR__.'/tienda.php';

/*
|--------------------------------------------------------------------------
| Panel de administración (/admin)
|--------------------------------------------------------------------------
| Cada módulo del menú tiene su propio archivo en routes/admin/ y se protege
| con el permiso "modulo.<nombre>" (ver database/seeders/RolesPermisosSeeder).
*/
Route::middleware(['auth:web', 'usuario.activo', 'mantenimiento'])->group(function () {
    Route::get('admin', DashboardController::class)->name('dashboard');

    Route::prefix('admin')->name('admin.')->group(function () {
        foreach (['perfil', 'reportes', 'productos', 'pedidos', 'clientes', 'pagos', 'envios', 'promociones', 'usuarios', 'configuracion'] as $modulo) {
            require __DIR__."/admin/{$modulo}.php";
        }
    });
});
