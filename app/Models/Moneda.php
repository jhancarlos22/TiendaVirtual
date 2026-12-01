<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Moneda extends Model
{
    protected $table = 'monedas';

    protected $guarded = [];

    protected $casts = ['activo' => 'boolean', 'principal' => 'boolean', 'tipo_cambio' => 'decimal:4'];
}
