<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductoVariante extends Model
{
    protected $guarded = [];

    protected $casts = ['precio' => 'decimal:2', 'activo' => 'boolean'];

    public function producto()
    {
        return $this->belongsTo(Producto::class);
    }

    public function valores()
    {
        return $this->belongsToMany(AtributoValor::class, 'atributo_valor_variante')->with('atributo');
    }

    /** Ej.: "Talla: M / Color: Rojo". */
    public function getNombreAttribute(): string
    {
        return $this->valores->map(fn ($v) => $v->atributo->nombre.': '.$v->valor)->implode(' / ');
    }

    public function getPrecioVentaAttribute(): float
    {
        return (float) ($this->precio ?? $this->producto->precio);
    }
}
