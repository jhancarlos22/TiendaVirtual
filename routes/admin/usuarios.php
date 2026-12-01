<?php

use App\Http\Controllers\Admin\Usuarios\RolController;
use App\Http\Controllers\Admin\Usuarios\UsuarioController;
use Illuminate\Support\Facades\Route;

/* MÓDULO USUARIOS — permiso: modulo.usuarios */
Route::middleware('can:modulo.usuarios')->prefix('usuarios')->name('usuarios.')->group(function () {
    Route::get('roles', [RolController::class, 'index'])->name('roles.index');
    Route::post('roles', [RolController::class, 'store'])->name('roles.store');
    Route::put('roles/{rol}', [RolController::class, 'update'])->name('roles.update');
    Route::delete('roles/{rol}', [RolController::class, 'destroy'])->name('roles.destroy');

    Route::get('/', [UsuarioController::class, 'index'])->name('index');
    Route::post('/', [UsuarioController::class, 'store'])->name('store');
    Route::get('{personal}', [UsuarioController::class, 'show'])->name('show');
    Route::put('{personal}', [UsuarioController::class, 'update'])->name('update');
    Route::patch('{personal}/estado', [UsuarioController::class, 'estado'])->name('estado');
    Route::delete('{personal}', [UsuarioController::class, 'destroy'])->name('destroy');
});
