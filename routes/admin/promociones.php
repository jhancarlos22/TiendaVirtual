<?php

use App\Support\Catalogos;
use Illuminate\Support\Facades\Route;

/* MÓDULO PROMOCIONES — permiso: modulo.promociones (cupones, descuentos y banners) */
Route::middleware('can:modulo.promociones')->prefix('promociones')->name('promociones.')->group(function () {
    Catalogos::rutas('promociones');
});
