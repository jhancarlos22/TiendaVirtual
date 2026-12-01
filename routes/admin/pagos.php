<?php

use App\Http\Controllers\Admin\Pagos\TransaccionController;
use App\Support\Catalogos;
use Illuminate\Support\Facades\Route;

/* MÓDULO PAGOS — permiso: modulo.pagos */
Route::middleware('can:modulo.pagos')->prefix('pagos')->name('pagos.')->group(function () {
    Catalogos::rutas('pagos'); // Pasarelas de pago

    Route::get('transacciones', [TransaccionController::class, 'index'])->name('transacciones.index');
    Route::post('transacciones', [TransaccionController::class, 'store'])->name('transacciones.store');
    Route::put('transacciones/{transaccion}', [TransaccionController::class, 'update'])->name('transacciones.update');
});
