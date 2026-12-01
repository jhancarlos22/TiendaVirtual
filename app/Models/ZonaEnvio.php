<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ZonaEnvio extends Model
{
    protected $table = 'zonas_envio';

    protected $guarded = [];

    protected $casts = ['activo' => 'boolean'];

    public function tarifas()
    {
        return $this->hasMany(TarifaEnvio::class);
    }

    /** Lista de distritos de la zona. */
    public function getListaDistritosAttribute(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->distritos))));
    }
}
