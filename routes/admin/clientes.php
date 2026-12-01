<?php

use App\Http\Controllers\Admin\Clientes\ClienteController;
use Illuminate\Support\Facades\Route;

/* MÓDULO CLIENTES — permiso: modulo.clientes */
Route::middleware('can:modulo.clientes')->prefix('clientes')->name('clientes.')->group(function () {
    Route::get('/', [ClienteController::class, 'index'])->name('index');
    Route::get('buscar', [ClienteController::class, 'buscar'])->name('buscar');
    Route::get('exportar', [ClienteController::class, 'exportar'])->name('exportar');
    Route::post('/', [ClienteController::class, 'store'])->name('store');
    Route::get('{cliente}', [ClienteController::class, 'show'])->name('show');
    Route::put('{cliente}', [ClienteController::class, 'update'])->name('update');
    Route::delete('{cliente}', [ClienteController::class, 'destroy'])->name('destroy');
});
