<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MetodoPago extends Model
{
    protected $table = 'metodos_pago';

    protected $guarded = [];

    protected $casts = ['activo' => 'boolean'];

    public const TIPOS = [
        'efectivo' => 'Efectivo', 'tarjeta' => 'Tarjeta', 'billetera' => 'Billetera digital (Yape/Plin)',
        'transferencia' => 'Transferencia bancaria', 'contra_entrega' => 'Pago contra entrega',
    ];

    public function pasarela()
    {
        return $this->belongsTo(PasarelaPago::class, 'pasarela_pago_id');
    }

    public function scopeActivos($query)
    {
        return $query->where('activo', true)->orderBy('orden')->orderBy('nombre');
    }
}
