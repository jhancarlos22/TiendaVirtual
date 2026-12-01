<?php

use Illuminate\Support\Facades\Schedule;

/*
| Tareas programadas configurables desde el panel (Configuración > Tareas programadas).
| En el servidor agrega al cron:
|   * * * * * cd /ruta/del/proyecto && php artisan schedule:run >> /dev/null 2>&1
| En tu PC puedes dejar corriendo:  php artisan schedule:work
*/
Schedule::command('tareas:ejecutar')->everyMinute()->withoutOverlapping();
