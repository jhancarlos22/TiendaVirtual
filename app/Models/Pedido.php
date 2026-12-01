<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pedido extends Model
{
    protected $guarded = [];

    protected $casts = [
        'subtotal' => 'decimal:2', 'descuento' => 'decimal:2', 'envio' => 'decimal:2', 'total' => 'decimal:2',
    ];

    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    public function estado()
    {
        return $this->belongsTo(EstadoPedido::class, 'estado_pedido_id');
    }

    public function vendedor()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function plataforma()
    {
        return $this->belongsTo(Plataforma::class);
    }

    public function metodoPago()
    {
        return $this->belongsTo(MetodoPago::class);
    }

    public function cupon()
    {
        return $this->belongsTo(Cupon::class);
    }

    public function tarifaEnvio()
    {
        return $this->belongsTo(TarifaEnvio::class);
    }

    public function transportista()
    {
        return $this->belongsTo(Transportista::class);
    }

    public function items()
    {
        return $this->hasMany(PedidoItem::class);
    }

    public function historial()
    {
        return $this->hasMany(PedidoHistorial::class)->latest('id');
    }

    public function transacciones()
    {
        return $this->hasMany(Transaccion::class)->latest('id');
    }

    public function devoluciones()
    {
        return $this->hasMany(Devolucion::class);
    }

    /** Total cobrado (cobros aprobados menos reembolsos). */
    public function getPagadoAttribute(): float
    {
        $tx = $this->relationLoaded('transacciones') ? $this->transacciones : $this->transacciones()->get();
        $aprobadas = $tx->where('estado', 'aprobada');

        return round($aprobadas->where('tipo', 'cobro')->sum('monto') - $aprobadas->where('tipo', 'reembolso')->sum('monto'), 2);
    }

    public function getSaldoAttribute(): float
    {
        return round(max(0, (float) $this->total - $this->pagado), 2);
    }

    public function getUrlSeguimientoAttribute(): ?string
    {
        return $this->transportista?->urlSeguimiento($this->tracking);
    }

    public static function generarCodigo(): string
    {
        $ultimo = (int) self::max('id') + 1;
        do {
            $codigo = 'PED-'.str_pad((string) $ultimo++, 6, '0', STR_PAD_LEFT);
        } while (self::where('codigo', $codigo)->exists());

        return $codigo;
    }
}
