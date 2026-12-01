<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AtributoValor extends Model
{
    protected $table = 'atributo_valores';

    protected $guarded = [];

    public function variantes()
    {
        return $this->belongsToMany(ProductoVariante::class, 'atributo_valor_variante');
    }

    public function atributo()
    {
        return $this->belongsTo(Atributo::class);
    }
}
