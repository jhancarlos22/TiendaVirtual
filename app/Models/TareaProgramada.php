<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class TareaProgramada extends Model
{
    protected $table = 'tareas_programadas';

    protected $guarded = [];

    protected $casts = ['activo' => 'boolean', 'ultima_ejecucion' => 'datetime'];

    public const FRECUENCIAS = ['cada_hora' => 'Cada hora', 'diaria' => 'Diaria', 'semanal' => 'Semanal'];

    public const DIAS = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];

    /** Último momento en que le tocaba ejecutarse (<= ahora). */
    public function ultimaProgramada(?Carbon $ahora = null): Carbon
    {
        $ahora ??= now();
        [$h, $m] = array_map('intval', explode(':', $this->hora ?: '00:00') + [1 => 0]);

        if ($this->frecuencia === 'cada_hora') {
            $t = $ahora->copy()->setTime($ahora->hour, $m);

            return $t->gt($ahora) ? $t->subHour() : $t;
        }
        $t = $ahora->copy()->setTime($h, $m);
        if ($this->frecuencia === 'semanal') {
            $t = $t->subDays(($ahora->dayOfWeekIso - $this->dia_semana + 7) % 7);

            return $t->gt($ahora) ? $t->subWeek() : $t;
        }

        return $t->gt($ahora) ? $t->subDay() : $t;
    }

    public function debeEjecutarse(?Carbon $ahora = null): bool
    {
        return $this->activo && (! $this->ultima_ejecucion || $this->ultima_ejecucion->lt($this->ultimaProgramada($ahora)));
    }

    public function getDescripcionFrecuenciaAttribute(): string
    {
        return match ($this->frecuencia) {
            'cada_hora' => 'Cada hora (minuto '.substr($this->hora, 3, 2).')',
            'semanal' => 'Cada '.(self::DIAS[$this->dia_semana] ?? '').' a las '.$this->hora,
            default => 'Todos los días a las '.$this->hora,
        };
    }
}
