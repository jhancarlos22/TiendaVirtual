<?php

namespace App\Models;

use App\Support\Archivos;
use Illuminate\Database\Eloquent\Model;

/** Datos personales del trabajador vinculado a un usuario del sistema. */
class Personal extends Model
{
    protected $table = 'personals';

    protected $fillable = [
        'usuario_id', 'nombres', 'apellidos', 'tipo_documento', 'numero_documento', 'fecha_nacimiento',
        'genero', 'estado_civil', 'nacionalidad', 'telefono', 'telefono_secundario', 'direccion',
        'referencia_direccion', 'pais', 'departamento', 'provincia', 'distrito', 'codigo_postal',
        'profesion', 'ocupacion', 'foto', 'descripcion', 'estado',
    ];

    protected $casts = ['fecha_nacimiento' => 'date', 'estado' => 'boolean'];

    public function usuario()
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function getNombreCompletoAttribute(): string
    {
        return trim($this->nombres.' '.$this->apellidos);
    }

    public function getFotoUrlAttribute(): ?string
    {
        return Archivos::url($this->foto);
    }
}
