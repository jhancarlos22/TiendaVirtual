<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlantillaEmail extends Model
{
    protected $table = 'plantillas_email';

    protected $guarded = [];

    protected $casts = ['activo' => 'boolean'];

    /** Eventos disponibles y las variables que acepta cada plantilla. */
    public const EVENTOS = [
        'pedido_creado' => 'Pedido registrado',
        'pedido_estado' => 'Cambio de estado del pedido',
        'pedido_enviado' => 'Pedido enviado (con tracking)',
        'devolucion_respuesta' => 'Respuesta a devolución o reclamo',
    ];

    public const VARIABLES = '{cliente}, {codigo}, {total}, {estado}, {tracking}, {seguimiento}, {tienda}, {respuesta}';

    /** Reemplaza las variables {x} por sus valores. */
    public function render(array $datos): array
    {
        $buscar = array_map(fn ($k) => '{'.$k.'}', array_keys($datos));

        return [str_replace($buscar, $datos, $this->asunto), str_replace($buscar, $datos, $this->cuerpo)];
    }
}
