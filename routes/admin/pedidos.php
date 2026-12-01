<?php

use App\Http\Controllers\Admin\Pedidos\DevolucionController;
use App\Http\Controllers\Admin\Pedidos\PedidoController;
use App\Support\Catalogos;
use Illuminate\Support\Facades\Route;

/* MÓDULO PEDIDOS — permiso: modulo.pedidos */
Route::middleware('can:modulo.pedidos')->prefix('pedidos')->name('pedidos.')->group(function () {
    // Devoluciones y reclamos
    Route::get('devoluciones', [DevolucionController::class, 'index'])->name('devoluciones.index');
    Route::post('devoluciones', [DevolucionController::class, 'store'])->name('devoluciones.store');
    Route::get('devoluciones/{devolucion}', [DevolucionController::class, 'show'])->name('devoluciones.show');
    Route::put('devoluciones/{devolucion}', [DevolucionController::class, 'update'])->name('devoluciones.update');

    // Estados de pedido (catálogo)
    Catalogos::rutas('pedidos');

    // Pedidos
    Route::get('/', [PedidoController::class, 'index'])->name('index');
    Route::get('crear', [PedidoController::class, 'create'])->name('create');
    Route::get('exportar', [PedidoController::class, 'exportar'])->name('exportar');
    Route::post('cotizar', [PedidoController::class, 'cotizar'])->name('cotizar');
    Route::post('/', [PedidoController::class, 'store'])->name('store');
    Route::get('{pedido}', [PedidoController::class, 'show'])->whereNumber('pedido')->name('show');
    Route::put('{pedido}/estado', [PedidoController::class, 'estado'])->name('estado');
    Route::put('{pedido}/envio', [PedidoController::class, 'envio'])->name('envio');
    Route::get('{pedido}/comprobante', [PedidoController::class, 'comprobante'])->name('comprobante');
});
