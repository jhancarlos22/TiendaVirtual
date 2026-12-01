<?php

use App\Http\Controllers\Tienda\CarritoController;
use App\Http\Controllers\Tienda\CatalogoController;
use App\Http\Controllers\Tienda\CheckoutController;
use App\Http\Controllers\Tienda\CuentaController;
use App\Http\Controllers\Tienda\InicioController;
use App\Http\Controllers\Tienda\PedidoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| TIENDA PÚBLICA — nombres de ruta "tienda.*"
|--------------------------------------------------------------------------
| Se activa o cierra en Configuración > Tienda online.
| Los clientes usan el guard "cliente" (tabla clientes), separado del personal del panel.
*/
Route::middleware('tienda.abierta')->name('tienda.')->group(function () {
    Route::get('/', InicioController::class)->name('inicio');
    Route::get('catalogo', [CatalogoController::class, 'index'])->name('catalogo');
    Route::get('producto/{producto:slug}', [CatalogoController::class, 'producto'])->name('producto');
    Route::get('terminos', [InicioController::class, 'terminos'])->name('terminos');

    // Carrito
    Route::get('carrito', [CarritoController::class, 'index'])->name('carrito');
    Route::post('carrito', [CarritoController::class, 'agregar'])->name('carrito.agregar');
    Route::patch('carrito/{clave}', [CarritoController::class, 'actualizar'])->name('carrito.actualizar');
    Route::delete('carrito/{clave}', [CarritoController::class, 'quitar'])->name('carrito.quitar');
    Route::post('carrito/cupon', [CarritoController::class, 'cupon'])->name('carrito.cupon')->middleware('throttle:15,1');

    // Checkout
    Route::get('checkout', [CheckoutController::class, 'index'])->name('checkout');
    Route::post('checkout/cotizar', [CheckoutController::class, 'cotizar'])->name('checkout.cotizar');
    Route::post('checkout', [CheckoutController::class, 'store'])->name('checkout.store')->middleware('throttle:10,1');

    // Pedido: enlace firmado (se envía al terminar la compra) o del cliente con sesión
    Route::get('pedido/{codigo}', [PedidoController::class, 'show'])->name('pedido');
    Route::get('seguimiento', [PedidoController::class, 'seguimiento'])->name('seguimiento');
    Route::post('seguimiento', [PedidoController::class, 'buscar'])->name('seguimiento.buscar')->middleware('throttle:10,1');

    // Cuenta del cliente
    Route::middleware('guest:cliente')->group(function () {
        Route::get('cuenta/ingresar', [CuentaController::class, 'ingresar'])->name('ingresar');
        Route::post('cuenta/ingresar', [CuentaController::class, 'login'])->name('login')->middleware('throttle:10,1');
        Route::get('cuenta/registro', [CuentaController::class, 'registro'])->name('registro');
        Route::post('cuenta/registro', [CuentaController::class, 'registrar'])->name('registrar')->middleware('throttle:5,1');
    });
    Route::middleware('auth:cliente')->group(function () {
        Route::get('cuenta', [CuentaController::class, 'index'])->name('cuenta');
        Route::put('cuenta', [CuentaController::class, 'actualizar'])->name('cuenta.actualizar');
        Route::put('cuenta/contrasena', [CuentaController::class, 'contrasena'])->name('cuenta.contrasena');
        Route::post('cuenta/salir', [CuentaController::class, 'salir'])->name('salir');
    });
});
