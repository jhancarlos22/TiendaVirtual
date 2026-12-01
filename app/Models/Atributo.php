<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Atributo extends Model
{
    protected $table = 'atributos';

    protected $guarded = [];

    public function valores()
    {
        return $this->hasMany(AtributoValor::class)->orderBy('valor');
    }
}
