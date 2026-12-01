<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EstadoPedido extends Model
{
    protected $table = 'estados_pedido';

    protected $guarded = [];

    protected $casts = [
        'es_inicial' => 'boolean', 'es_final' => 'boolean',
        'devuelve_stock' => 'boolean', 'notificar_cliente' => 'boolean',
    ];

    public const COLORES = [
        'secondary' => 'Gris', 'primary' => 'Azul', 'info' => 'Celeste', 'warning' => 'Amarillo',
        'success' => 'Verde', 'danger' => 'Rojo', 'dark' => 'Negro',
    ];

    public function pedidos()
    {
        return $this->hasMany(Pedido::class);
    }

    public static function inicial(): self
    {
        return self::where('es_inicial', true)->orderBy('orden')->first() ?? self::orderBy('orden')->firstOrFail();
    }
}
