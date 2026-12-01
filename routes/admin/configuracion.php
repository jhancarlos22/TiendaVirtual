<?php

use App\Http\Controllers\Admin\Configuracion\AjustesController;
use App\Http\Controllers\Admin\Configuracion\ComisionController;
use App\Http\Controllers\Admin\Configuracion\ConfiguracionController;
use App\Http\Controllers\Admin\Configuracion\CopiaSeguridadController;
use App\Http\Controllers\Admin\Configuracion\TareaProgramadaController;
use App\Support\Ajustes;
use App\Support\Catalogos;
use Illuminate\Support\Facades\Route;

/* MÓDULO CONFIGURACIÓN — permiso: modulo.configuracion */
Route::middleware('can:modulo.configuracion')->prefix('configuracion')->name('configuracion.')->group(function () {
    Route::get('/', [ConfiguracionController::class, 'index'])->name('index');

    // Monedas, plataformas, métodos de pago, emails (catálogos)
    Catalogos::rutas('configuracion');

    // Comisiones (ajuste + reporte por vendedor)
    Route::get('comisiones', [ComisionController::class, 'index'])->name('comisiones');

    // Tareas programadas
    Route::get('tareas-programadas', [TareaProgramadaController::class, 'index'])->name('tareas.index');
    Route::post('tareas-programadas', [TareaProgramadaController::class, 'store'])->name('tareas.store');
    Route::put('tareas-programadas/{tarea}', [TareaProgramadaController::class, 'update'])->name('tareas.update');
    Route::delete('tareas-programadas/{tarea}', [TareaProgramadaController::class, 'destroy'])->name('tareas.destroy');
    Route::post('tareas-programadas/{tarea}/ejecutar', [TareaProgramadaController::class, 'ejecutar'])->name('tareas.ejecutar');

    // Copias de seguridad
    Route::get('backups', [CopiaSeguridadController::class, 'index'])->name('backups.index');
    Route::post('backups', [CopiaSeguridadController::class, 'store'])->name('backups.store');
    Route::get('backups/{nombre}', [CopiaSeguridadController::class, 'descargar'])->name('backups.descargar');
    Route::delete('backups/{nombre}', [CopiaSeguridadController::class, 'destroy'])->name('backups.destroy');

    // Plantillas: vista previa del comprobante
    Route::get('plantillas-pdf/vista-previa', [AjustesController::class, 'vistaPrevia'])->name('plantillas.preview');

    // Ajustes (Datos de la tienda, Idiomas, Zona horaria, Facturación, Notificaciones, Plantillas, Mantenimiento, Integraciones)
    $grupos = implode('|', array_keys(Ajustes::grupos()));
    Route::get('{grupo}', [AjustesController::class, 'edit'])->where('grupo', $grupos)->name('ajustes');
    Route::put('{grupo}', [AjustesController::class, 'update'])->where('grupo', $grupos)->name('ajustes.update');
});
