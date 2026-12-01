<?php

use App\Http\Controllers\Api\ApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API de solo lectura (Configuración > Integraciones / API)
|--------------------------------------------------------------------------
| Prefijo /api. Requiere el token configurado: Authorization: Bearer TOKEN
*/
Route::middleware(['token.api', 'throttle:60,1'])->prefix('v1')->group(function () {
    Route::get('productos', [ApiController::class, 'productos']);
    Route::get('categorias', [ApiController::class, 'categorias']);
    Route::get('pedidos/{codigo}', [ApiController::class, 'pedido']);
});
