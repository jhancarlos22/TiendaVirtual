<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TarifaEnvio extends Model
{
    protected $table = 'tarifas_envio';

    protected $guarded = [];

    protected $casts = ['precio' => 'decimal:2', 'gratis_desde' => 'decimal:2', 'activo' => 'boolean'];

    public function zona()
    {
        return $this->belongsTo(ZonaEnvio::class, 'zona_envio_id');
    }

    public function transportista()
    {
        return $this->belongsTo(Transportista::class);
    }

    /** Costo de envío para un subtotal dado (gratis si supera el monto configurado). */
    public function costoPara(float $subtotal): float
    {
        return $this->gratis_desde !== null && $subtotal >= (float) $this->gratis_desde ? 0.0 : (float) $this->precio;
    }

    public function getDescripcionAttribute(): string
    {
        return $this->zona?->nombre.' · '.$this->nombre.' (S/ '.number_format($this->precio, 2).', '.$this->dias_min.'-'.$this->dias_max.' días)';
    }
}
