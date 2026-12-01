<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Devoluciones, reclamos y quejas (libro de reclamaciones). */
class Devolucion extends Model
{
    protected $table = 'devoluciones';

    protected $guarded = [];

    protected $casts = ['monto_reembolso' => 'decimal:2', 'reponer_stock' => 'boolean', 'respondido_en' => 'datetime'];

    public const TIPOS = ['devolucion' => 'Devolución', 'reclamo' => 'Reclamo', 'queja' => 'Queja'];

    public const ESTADOS = [
        'abierto' => ['Abierto', 'warning'], 'en_proceso' => ['En proceso', 'info'],
        'aprobado' => ['Aprobado', 'success'], 'rechazado' => ['Rechazado', 'danger'], 'cerrado' => ['Cerrado', 'secondary'],
    ];

    public function pedido()
    {
        return $this->belongsTo(Pedido::class);
    }

    public function cliente()
    {
        return $this->belongsTo(Cliente::class);
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public static function generarCodigo(): string
    {
        $n = (int) self::max('id') + 1;
        do {
            $codigo = 'REC-'.now()->format('Y').'-'.str_pad((string) $n++, 5, '0', STR_PAD_LEFT);
        } while (self::where('codigo', $codigo)->exists());

        return $codigo;
    }
}
