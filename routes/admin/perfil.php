<?php

use App\Http\Controllers\Admin\NotificacionController;
use App\Http\Controllers\Admin\Usuarios\PerfilController;
use Illuminate\Support\Facades\Route;

/* Mi perfil y notificaciones (todos los usuarios con sesión) */
Route::get('perfil', [PerfilController::class, 'edit'])->name('perfil.edit');
Route::put('perfil', [PerfilController::class, 'update'])->name('perfil.update');
Route::put('perfil/contrasena', [PerfilController::class, 'contrasena'])->name('perfil.contrasena');

Route::get('notificaciones', [NotificacionController::class, 'resumen'])->name('notificaciones');
Route::get('notificaciones/ver', [NotificacionController::class, 'index'])->name('notificaciones.index');
