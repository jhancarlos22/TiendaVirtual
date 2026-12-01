<?php

namespace App\Services;

use App\Models\Banner;
use App\Models\Cupon;
use App\Models\Descuento;
use App\Models\EstadoPedido;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\TareaProgramada;
use Illuminate\Support\Facades\Log;

/** Acciones de Configuración > Tareas programadas. */
class TareasProgramadas
{
    /** accion => [nombre, descripción, etiqueta del parámetro] */
    public const ACCIONES = [
        'cancelar_pedidos_sin_pago' => ['Cancelar pedidos sin pago', 'Cancela (y repone stock) los pedidos en estado inicial sin pagos después de X días.', 'Días de espera'],
        'desactivar_cupones' => ['Desactivar cupones vencidos o agotados', 'Desactiva cupones vencidos o que llegaron a su límite de usos.', null],
        'desactivar_descuentos' => ['Desactivar descuentos vencidos', 'Desactiva descuentos cuya fecha de fin ya pasó.', null],
        'desactivar_banners' => ['Desactivar banners vencidos', 'Desactiva banners cuya fecha de fin ya pasó.', null],
        'reporte_stock_bajo' => ['Revisar stock bajo', 'Registra en el log los productos con stock menor o igual al mínimo.', null],
        'copia_seguridad' => ['Copia de seguridad', 'Genera una copia de la base de datos y conserva las últimas X.', 'Copias a conservar'],
    ];

    public function __construct(private GestorPedidos $pedidos, private CopiasSeguridad $copias) {}

    public function ejecutarPendientes(): int
    {
        $n = 0;
        foreach (TareaProgramada::where('activo', true)->get() as $tarea) {
            if ($tarea->debeEjecutarse()) {
                $this->ejecutar($tarea);
                $n++;
            }
        }

        return $n;
    }

    public function ejecutar(TareaProgramada $tarea): string
    {
        try {
            $resultado = $this->accion($tarea->accion, $tarea->parametro);
        } catch (\Throwable $e) {
            report($e);
            $resultado = 'Error: '.$e->getMessage();
        }
        $tarea->update(['ultima_ejecucion' => now(), 'ultimo_resultado' => mb_substr($resultado, 0, 255)]);

        return $resultado;
    }

    private function accion(string $accion, ?int $parametro): string
    {
        switch ($accion) {
            case 'cancelar_pedidos_sin_pago':
                $cancelado = EstadoPedido::where('devuelve_stock', true)->orderBy('orden')->first();
                if (! $cancelado) {
                    return 'No hay un estado que reponga stock (p. ej. "Cancelado").';
                }
                $pedidos = Pedido::where('estado_pedido_id', EstadoPedido::inicial()->id)
                    ->where('created_at', '<', now()->subDays(max(1, $parametro ?? 3)))
                    ->whereDoesntHave('transacciones', fn ($q) => $q->where('estado', 'aprobada'))
                    ->get();
                foreach ($pedidos as $pedido) {
                    $this->pedidos->cambiarEstado($pedido, $cancelado, 'Cancelado automáticamente por falta de pago');
                }

                return "{$pedidos->count()} pedido(s) cancelado(s).";

            case 'desactivar_cupones':
                $n = Cupon::where('activo', true)->where(fn ($q) => $q->whereDate('fecha_fin', '<', today())
                    ->orWhere(fn ($q) => $q->whereNotNull('usos_maximos')->whereColumn('usos', '>=', 'usos_maximos')))
                    ->update(['activo' => false]);

                return "{$n} cupón(es) desactivado(s).";

            case 'desactivar_descuentos':
                return Descuento::where('activo', true)->where('fecha_fin', '<', now())->update(['activo' => false]).' descuento(s) desactivado(s).';

            case 'desactivar_banners':
                return Banner::where('activo', true)->whereDate('fecha_fin', '<', today())->update(['activo' => false]).' banner(s) desactivado(s).';

            case 'reporte_stock_bajo':
                $productos = Producto::stockBajo()->where('activo', true)->get(['sku', 'nombre', 'stock']);
                if ($productos->isNotEmpty()) {
                    Log::warning('Stock bajo: '.$productos->map(fn ($p) => "{$p->sku} {$p->nombre} ({$p->stock})")->implode('; '));
                }

                return "{$productos->count()} producto(s) con stock bajo.";

            case 'copia_seguridad':
                $archivo = $this->copias->crear();
                $borradas = $this->copias->conservarUltimas(max(1, $parametro ?? 7));

                return "Copia {$archivo} creada. {$borradas} copia(s) antigua(s) eliminada(s).";
        }

        return 'Acción desconocida.';
    }
}
