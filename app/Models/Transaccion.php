<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaccion extends Model
{
    protected $table = 'transacciones';

    protected $guarded = [];

    protected $casts = ['monto' => 'decimal:2', 'comision' => 'decimal:2'];

    public const ESTADOS = ['pendiente' => 'warning', 'aprobada' => 'success', 'rechazada' => 'danger'];

    public function pedido()
    {
        return $this->belongsTo(Pedido::class);
    }

    public function metodoPago()
    {
        return $this->belongsTo(MetodoPago::class);
    }

    public function pasarela()
    {
        return $this->belongsTo(PasarelaPago::class, 'pasarela_pago_id');
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
