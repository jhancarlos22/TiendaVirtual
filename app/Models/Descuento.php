<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Descuento automático por fechas, aplicado a todos los productos, a una categoría o a un producto. */
class Descuento extends Model
{
    protected $guarded = [];

    protected $casts = [
        'valor' => 'decimal:2', 'activo' => 'boolean',
        'fecha_inicio' => 'datetime', 'fecha_fin' => 'datetime',
    ];

    public function categoria()
    {
        return $this->belongsTo(Categoria::class);
    }

    public function producto()
    {
        return $this->belongsTo(Producto::class);
    }

    public function scopeVigentes($query)
    {
        return $query->where('activo', true)->where('fecha_inicio', '<=', now())->where('fecha_fin', '>=', now());
    }

    public function getVigenteAttribute(): bool
    {
        return $this->activo && now()->between($this->fecha_inicio, $this->fecha_fin);
    }

    public function ahorro(float $precio): float
    {
        $ahorro = $this->tipo === 'porcentaje' ? $precio * (float) $this->valor / 100 : (float) $this->valor;

        return round(min($ahorro, $precio), 2);
    }

    public function getAlcanceAttribute(): string
    {
        return match ($this->aplica_a) {
            'categoria' => 'Categoría: '.$this->categoria?->nombre,
            'producto' => 'Producto: '.$this->producto?->nombre,
            default => 'Todos los productos',
        };
    }
}
