<?php

use App\Support\Catalogos;
use Illuminate\Support\Facades\Route;

/* MÓDULO ENVÍOS — permiso: modulo.envios (zonas, transportistas y tarifas) */
Route::middleware('can:modulo.envios')->prefix('envios')->name('envios.')->group(function () {
    Catalogos::rutas('envios');
});
