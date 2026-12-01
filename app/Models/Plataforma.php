<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plataforma extends Model
{
    protected $table = 'plataformas';

    protected $guarded = [];

    protected $casts = ['activo' => 'boolean'];
}
