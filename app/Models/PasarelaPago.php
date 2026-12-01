<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PasarelaPago extends Model
{
    protected $table = 'pasarelas_pago';

    protected $guarded = [];

    protected $hidden = ['clave_secreta'];

    protected $casts = [
        'activo' => 'boolean',
        'clave_secreta' => 'encrypted',
        'comision_porcentaje' => 'decimal:2',
        'comision_fija' => 'decimal:2',
    ];

    public const PROVEEDORES = [
        'culqi' => 'Culqi', 'niubiz' => 'Niubiz (VisaNet)', 'izipay' => 'Izipay', 'mercadopago' => 'Mercado Pago',
        'paypal' => 'PayPal', 'otro' => 'Otro',
    ];

    public function metodos()
    {
        return $this->hasMany(MetodoPago::class);
    }

    public function calcularComision(float $monto): float
    {
        return round($monto * (float) $this->comision_porcentaje / 100 + (float) $this->comision_fija, 2);
    }
}
