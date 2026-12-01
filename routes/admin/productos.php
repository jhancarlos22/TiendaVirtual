<?php

use App\Http\Controllers\Admin\Productos\AtributoController;
use App\Http\Controllers\Admin\Productos\InventarioController;
use App\Http\Controllers\Admin\Productos\ProductoController;
use App\Http\Controllers\Admin\Productos\VarianteController;
use App\Support\Catalogos;
use Illuminate\Support\Facades\Route;

/* MÓDULO PRODUCTOS — permiso: modulo.productos */
Route::middleware('can:modulo.productos')->prefix('productos')->name('productos.')->group(function () {
    // Inventario / Stock
    Route::get('inventario', [InventarioController::class, 'index'])->name('inventario.index');
    Route::post('inventario/ajustar', [InventarioController::class, 'ajustar'])->name('inventario.ajustar');
    Route::get('inventario/kardex/{producto}', [InventarioController::class, 'kardex'])->name('inventario.kardex');

    // Atributos y variantes
    Route::get('atributos', [AtributoController::class, 'index'])->name('atributos.index');
    Route::post('atributos', [AtributoController::class, 'store'])->name('atributos.store');
    Route::put('atributos/{atributo}', [AtributoController::class, 'update'])->name('atributos.update');
    Route::delete('atributos/{atributo}', [AtributoController::class, 'destroy'])->name('atributos.destroy');
    Route::post('atributos/{atributo}/valores', [AtributoController::class, 'storeValor'])->name('atributos.valores.store');
    Route::delete('atributos/valores/{valor}', [AtributoController::class, 'destroyValor'])->name('atributos.valores.destroy');

    // Categorías, marcas y unidades (catálogos)
    Catalogos::rutas('productos');

    // Productos
    Route::get('/', [ProductoController::class, 'index'])->name('index');
    Route::get('crear', [ProductoController::class, 'create'])->name('create');
    Route::get('exportar', [ProductoController::class, 'exportar'])->name('exportar');
    Route::post('/', [ProductoController::class, 'store'])->name('store');
    Route::get('{producto}', [ProductoController::class, 'show'])->whereNumber('producto')->name('show');
    Route::get('{producto}/editar', [ProductoController::class, 'edit'])->name('edit');
    Route::put('{producto}', [ProductoController::class, 'update'])->name('update');
    Route::delete('{producto}', [ProductoController::class, 'destroy'])->name('destroy');

    // Variantes de un producto
    Route::post('{producto}/variantes/generar', [VarianteController::class, 'generar'])->name('variantes.generar');
    Route::put('variantes/{variante}', [VarianteController::class, 'update'])->name('variantes.update');
    Route::delete('variantes/{variante}', [VarianteController::class, 'destroy'])->name('variantes.destroy');
});
