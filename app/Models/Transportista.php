<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transportista extends Model
{
    protected $table = 'transportistas';

    protected $guarded = [];

    protected $casts = ['activo' => 'boolean'];

    public function tarifas()
    {
        return $this->hasMany(TarifaEnvio::class);
    }

    public function urlSeguimiento(?string $tracking): ?string
    {
        return $this->url_seguimiento && $tracking ? str_replace('{tracking}', urlencode($tracking), $this->url_seguimiento) : null;
    }
}
