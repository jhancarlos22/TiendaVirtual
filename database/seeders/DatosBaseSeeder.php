<?php

namespace Database\Seeders;

use App\Models\EstadoPedido;
use App\Models\MetodoPago;
use App\Models\Moneda;
use App\Models\PlantillaEmail;
use App\Models\Plataforma;
use App\Models\TareaProgramada;
use App\Models\Unidad;
use Illuminate\Database\Seeder;

/** Datos mínimos para que el sistema funcione (se puede ejecutar varias veces sin duplicar). */
class DatosBaseSeeder extends Seeder
{
    public function run(): void
    {
        $estados = [
            ['Pendiente', 'pendiente', 'warning', 1, true, false, false, true],
            ['Pagado', 'pagado', 'info', 2, false, false, false, true],
            ['Preparando', 'preparando', 'primary', 3, false, false, false, false],
            ['Enviado', 'enviado', 'secondary', 4, false, false, false, true],
            ['Entregado', 'entregado', 'success', 5, false, true, false, true],
            ['Cancelado', 'cancelado', 'danger', 6, false, true, true, true],
        ];
        foreach ($estados as [$nombre, $slug, $color, $orden, $inicial, $final, $devuelve, $notifica]) {
            EstadoPedido::firstOrCreate(['slug' => $slug], [
                'nombre' => $nombre, 'color' => $color, 'orden' => $orden, 'es_inicial' => $inicial,
                'es_final' => $final, 'devuelve_stock' => $devuelve, 'notificar_cliente' => $notifica,
            ]);
        }

        foreach ([['NIU', 'Unidad', 'und'], ['KGM', 'Kilogramo', 'kg'], ['LTR', 'Litro', 'L'], ['BX', 'Caja', 'cja'], ['PR', 'Par', 'par'], ['MTR', 'Metro', 'm']] as [$c, $n, $a]) {
            Unidad::firstOrCreate(['codigo' => $c], ['nombre' => $n, 'abreviatura' => $a]);
        }

        Moneda::firstOrCreate(['codigo' => 'PEN'], ['nombre' => 'Sol peruano', 'simbolo' => 'S/', 'tipo_cambio' => 1, 'principal' => true]);
        Moneda::firstOrCreate(['codigo' => 'USD'], ['nombre' => 'Dólar estadounidense', 'simbolo' => 'US$', 'tipo_cambio' => 3.75]);

        foreach (['Tienda web', 'WhatsApp', 'Instagram', 'Facebook', 'Tienda física'] as $p) {
            Plataforma::firstOrCreate(['nombre' => $p]);
        }

        $metodos = [
            ['Efectivo', 'efectivo', 1], ['Yape / Plin', 'billetera', 2], ['Tarjeta de crédito/débito', 'tarjeta', 3],
            ['Transferencia bancaria', 'transferencia', 4], ['Pago contra entrega', 'contra_entrega', 5],
        ];
        foreach ($metodos as [$n, $t, $o]) {
            MetodoPago::firstOrCreate(['nombre' => $n], ['tipo' => $t, 'orden' => $o]);
        }

        $plantillas = [
            'pedido_creado' => ['Recibimos tu pedido {codigo}', "Hola {cliente}:\n\nGracias por tu compra en {tienda}. Registramos tu pedido {codigo} por un total de {total}.\n\nTe avisaremos cuando cambie de estado."],
            'pedido_estado' => ['Tu pedido {codigo} está: {estado}', "Hola {cliente}:\n\nTu pedido {codigo} cambió al estado: {estado}.\n\n{tienda}"],
            'pedido_enviado' => ['Tu pedido {codigo} va en camino', "Hola {cliente}:\n\nTu pedido {codigo} fue enviado. Código de seguimiento: {tracking}\n{seguimiento}\n\n{tienda}"],
            'devolucion_respuesta' => ['Respuesta a tu caso {codigo}', "Hola {cliente}:\n\nSobre tu caso {codigo} (estado: {estado}):\n\n{respuesta}\n\n{tienda}"],
        ];
        foreach ($plantillas as $evento => [$asunto, $cuerpo]) {
            PlantillaEmail::firstOrCreate(['evento' => $evento], ['asunto' => $asunto, 'cuerpo' => $cuerpo]);
        }

        $tareas = [
            ['Cancelar pedidos sin pago', 'cancelar_pedidos_sin_pago', 3, 'diaria', '03:00', false],
            ['Desactivar cupones vencidos', 'desactivar_cupones', null, 'diaria', '00:05', true],
            ['Desactivar descuentos vencidos', 'desactivar_descuentos', null, 'cada_hora', '00:00', true],
            ['Desactivar banners vencidos', 'desactivar_banners', null, 'diaria', '00:10', true],
            ['Copia de seguridad diaria', 'copia_seguridad', 7, 'diaria', '02:00', true],
        ];
        foreach ($tareas as [$nombre, $accion, $param, $frec, $hora, $activo]) {
            TareaProgramada::firstOrCreate(['accion' => $accion], ['nombre' => $nombre, 'parametro' => $param, 'frecuencia' => $frec, 'hora' => $hora, 'activo' => $activo]);
        }
    }
}
