<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Cliente de la tienda. También es el usuario de la tienda pública (guard "cliente"):
 * si tiene contraseña puede ingresar en /cuenta y ver sus pedidos.
 */
class Cliente extends Authenticatable
{
    protected $guarded = [];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = ['activo' => 'boolean', 'password' => 'hashed', 'ultimo_acceso' => 'datetime'];

    public const TIPOS_DOCUMENTO = ['DNI' => 'DNI', 'RUC' => 'RUC', 'CE' => 'Carné de extranjería', 'PASAPORTE' => 'Pasaporte'];

    public function pedidos()
    {
        return $this->hasMany(Pedido::class);
    }

    public function devoluciones()
    {
        return $this->hasMany(Devolucion::class);
    }

    public function getDocumentoAttribute(): string
    {
        return $this->numero_documento ? $this->tipo_documento.' '.$this->numero_documento : '—';
    }

    /** Tiene cuenta en la tienda pública (creó una contraseña). */
    public function getTieneCuentaAttribute(): bool
    {
        return ! empty($this->password);
    }
}
