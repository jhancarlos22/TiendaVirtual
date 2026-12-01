<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cupon extends Model
{
    protected $table = 'cupones';

    protected $guarded = [];

    protected $casts = [
        'valor' => 'decimal:2', 'minimo_compra' => 'decimal:2', 'activo' => 'boolean',
        'fecha_inicio' => 'date', 'fecha_fin' => 'date',
    ];

    /** Devuelve el motivo por el que no se puede usar, o null si es válido. */
    public function motivoInvalido(float $subtotal): ?string
    {
        return match (true) {
            ! $this->activo => 'El cupón no está activo.',
            $this->fecha_inicio && $this->fecha_inicio->isFuture() => 'El cupón aún no está vigente.',
            $this->fecha_fin && $this->fecha_fin->endOfDay()->isPast() => 'El cupón ya venció.',
            $this->usos_maximos !== null && $this->usos >= $this->usos_maximos => 'El cupón alcanzó su límite de usos.',
            $subtotal < (float) $this->minimo_compra => 'El cupón requiere una compra mínima de S/ '.number_format($this->minimo_compra, 2).'.',
            default => null,
        };
    }

    public function calcularDescuento(float $subtotal): float
    {
        $descuento = $this->tipo === 'porcentaje' ? $subtotal * (float) $this->valor / 100 : (float) $this->valor;

        return round(min($descuento, $subtotal), 2);
    }

    public function getEtiquetaAttribute(): string
    {
        return $this->tipo === 'porcentaje' ? rtrim(rtrim($this->valor, '0'), '.').'%' : 'S/ '.number_format($this->valor, 2);
    }
}
