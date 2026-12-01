<?php

namespace App\Console\Commands;

use App\Services\TareasProgramadas;
use Illuminate\Console\Command;

class EjecutarTareas extends Command
{
    protected $signature = 'tareas:ejecutar';

    protected $description = 'Ejecuta las tareas de Configuración > Tareas programadas a las que les toca correr';

    public function handle(TareasProgramadas $tareas): int
    {
        $this->info($tareas->ejecutarPendientes().' tarea(s) ejecutada(s).');

        return self::SUCCESS;
    }
}
