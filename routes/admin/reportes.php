<?php

use App\Http\Controllers\Admin\ReporteController;
use Illuminate\Support\Facades\Route;

/* MÓDULO REPORTES — permiso: modulo.reportes */
Route::middleware('can:modulo.reportes')->prefix('reportes')->name('reportes.')->group(function () {
    Route::get('/', [ReporteController::class, 'index'])->name('index');
    Route::get('exportar/{reporte}', [ReporteController::class, 'exportar'])->name('exportar');
});
