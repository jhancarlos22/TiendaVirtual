<?php

namespace App\Models;

use App\Support\Archivos;
use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    protected $guarded = [];

    protected $casts = ['activo' => 'boolean', 'fecha_inicio' => 'date', 'fecha_fin' => 'date'];

    public const UBICACIONES = [
        'principal' => 'Carrusel principal', 'secundario' => 'Banner secundario',
        'categoria' => 'Página de categoría', 'popup' => 'Ventana emergente',
    ];

    public function getImagenUrlAttribute(): string
    {
        return Archivos::url($this->imagen) ?? '';
    }

    public function getVisibleAttribute(): bool
    {
        return $this->activo
            && (! $this->fecha_inicio || $this->fecha_inicio->startOfDay()->lte(now()))
            && (! $this->fecha_fin || $this->fecha_fin->endOfDay()->gte(now()));
    }
}
