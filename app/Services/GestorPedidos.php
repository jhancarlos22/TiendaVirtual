<?php

namespace App\Services;

use App\Models\Cupon;
use App\Models\EstadoPedido;
use App\Models\MetodoPago;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\ProductoVariante;
use App\Models\TarifaEnvio;
use App\Models\Transaccion;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Reglas de negocio de los pedidos: cálculo de totales, descuento de stock,
 * cambios de estado (con reposición de stock), pagos y notificaciones.
 */
class GestorPedidos
{
    public function __construct(private Inventario $inventario, private Notificador $notificador) {}

    /**
     * Calcula los totales sin guardar nada.
     *
     * @param  array  $items  [['producto_id' => 1, 'producto_variante_id' => null, 'cantidad' => 2], ...]
     */
    public function cotizar(array $items, ?string $codigoCupon = null, ?int $tarifaId = null): array
    {
        $lineas = [];
        foreach ($items as $item) {
            $producto = Producto::findOrFail($item['producto_id']);
            $variante = ! empty($item['producto_variante_id'])
                ? ProductoVariante::where('producto_id', $producto->id)->findOrFail($item['producto_variante_id'])
                : null;
            if (! $variante && $producto->tiene_variantes) {
                throw new RuntimeException("Elige la variante (talla, color...) de «{$producto->nombre}».");
            }
            $cantidad = max(1, (int) $item['cantidad']);
            $precio = $producto->precioFinal($variante?->precio_venta);
            $lineas[] = [
                'producto' => $producto,
                'variante' => $variante,
                'descripcion' => $producto->nombre.($variante ? ' — '.$variante->nombre : ''),
                'cantidad' => $cantidad,
                'precio' => $precio,
                'subtotal' => round($precio * $cantidad, 2),
            ];
        }
        if (! $lineas) {
            throw new RuntimeException('Agrega al menos un producto al pedido.');
        }
        $subtotal = round(array_sum(array_column($lineas, 'subtotal')), 2);

        $cupon = null;
        $descuento = 0.0;
        if ($codigoCupon) {
            $cupon = Cupon::where('codigo', strtoupper(trim($codigoCupon)))->first();
            if (! $cupon) {
                throw new RuntimeException('El cupón '.strtoupper($codigoCupon).' no existe.');
            }
            if ($motivo = $cupon->motivoInvalido($subtotal)) {
                throw new RuntimeException($motivo);
            }
            $descuento = $cupon->calcularDescuento($subtotal);
        }

        $tarifa = $tarifaId ? TarifaEnvio::findOrFail($tarifaId) : null;
        $envio = $tarifa ? $tarifa->costoPara($subtotal) : 0.0;

        return [
            'lineas' => $lineas,
            'subtotal' => $subtotal,
            'cupon' => $cupon,
            'descuento' => $descuento,
            'tarifa' => $tarifa,
            'envio' => $envio,
            'total' => round($subtotal - $descuento + $envio, 2),
        ];
    }

    /** Registra el pedido, descuenta el stock y (opcional) registra el pago. */
    public function crear(array $datos): Pedido
    {
        $pedido = DB::transaction(function () use ($datos) {
            $c = $this->cotizar($datos['items'], $datos['cupon'] ?? null, $datos['tarifa_envio_id'] ?? null);

            $pedido = Pedido::create([
                'codigo' => Pedido::generarCodigo(),
                'cliente_id' => $datos['cliente_id'],
                'estado_pedido_id' => EstadoPedido::inicial()->id,
                'user_id' => auth()->id(),
                'plataforma_id' => $datos['plataforma_id'] ?? null,
                'metodo_pago_id' => $datos['metodo_pago_id'] ?? null,
                'cupon_id' => $c['cupon']?->id,
                'tarifa_envio_id' => $c['tarifa']?->id,
                'transportista_id' => $c['tarifa']?->transportista_id,
                'subtotal' => $c['subtotal'],
                'descuento' => $c['descuento'],
                'envio' => $c['envio'],
                'total' => $c['total'],
                'direccion_envio' => $datos['direccion_envio'] ?? null,
                'distrito' => $datos['distrito'] ?? null,
                'notas' => $datos['notas'] ?? null,
            ]);

            foreach ($c['lineas'] as $l) {
                $pedido->items()->create([
                    'producto_id' => $l['producto']->id,
                    'producto_variante_id' => $l['variante']?->id,
                    'descripcion' => $l['descripcion'],
                    'cantidad' => $l['cantidad'],
                    'precio' => $l['precio'],
                    'costo' => (float) $l['producto']->precio_compra, // para los reportes de utilidad
                    'subtotal' => $l['subtotal'],
                ]);
                $this->inventario->mover($l['producto'], $l['variante'], -$l['cantidad'], 'salida', 'Venta', $pedido->codigo);
            }

            if ($c['cupon']) {
                $usado = Cupon::whereKey($c['cupon']->id)
                    ->where(fn ($q) => $q->whereNull('usos_maximos')->orWhereColumn('usos', '<', 'usos_maximos'))
                    ->increment('usos');
                if (! $usado) {
                    throw new RuntimeException('El cupón alcanzó su límite de usos.');
                }
            }

            $pedido->historial()->create([
                'estado_pedido_id' => $pedido->estado_pedido_id,
                'user_id' => auth()->id(),
                'comentario' => 'Pedido registrado',
            ]);

            if (! empty($datos['registrar_pago']) && $pedido->metodo_pago_id) {
                $this->registrarPago($pedido, [
                    'metodo_pago_id' => $pedido->metodo_pago_id,
                    'monto' => $pedido->total,
                    'referencia' => $datos['referencia_pago'] ?? null,
                ]);
            }

            return $pedido;
        });

        $this->notificador->correoPedido('pedido_creado', $pedido);
        $this->notificador->webhook('pedido.creado', $pedido);

        return $pedido;
    }

    /** Cambia el estado. Si el nuevo estado "devuelve stock" se repone; si sale de uno así, se vuelve a descontar. */
    public function cambiarEstado(Pedido $pedido, EstadoPedido $nuevo, ?string $comentario = null): void
    {
        $anterior = $pedido->estado;
        if ($anterior->id === $nuevo->id) {
            return;
        }
        DB::transaction(function () use ($pedido, $anterior, $nuevo, $comentario) {
            $reponer = $nuevo->devuelve_stock && ! $anterior->devuelve_stock;
            $descontar = $anterior->devuelve_stock && ! $nuevo->devuelve_stock;

            if ($reponer || $descontar) {
                foreach ($pedido->items()->with(['producto', 'variante'])->get() as $item) {
                    if (! $item->producto) {
                        continue; // producto eliminado del catálogo
                    }
                    $this->inventario->mover(
                        $item->producto, $item->variante,
                        $reponer ? $item->cantidad : -$item->cantidad,
                        $reponer ? 'entrada' : 'salida',
                        $reponer ? 'Reposición: pedido '.$nuevo->nombre : 'Reactivación de pedido',
                        $pedido->codigo
                    );
                }
            }

            $pedido->update(['estado_pedido_id' => $nuevo->id]);
            $pedido->historial()->create([
                'estado_pedido_id' => $nuevo->id,
                'user_id' => auth()->id(),
                'comentario' => $comentario,
            ]);
        });

        $pedido->setRelation('estado', $nuevo);
        if ($nuevo->notificar_cliente) {
            $this->notificador->correoPedido($pedido->tracking && $nuevo->slug === 'enviado' ? 'pedido_enviado' : 'pedido_estado', $pedido);
        }
        $this->notificador->webhook('pedido.estado', $pedido);
    }

    /** Registra un cobro o reembolso. La comisión sale de la pasarela del método de pago. */
    public function registrarPago(Pedido $pedido, array $datos): Transaccion
    {
        $metodo = ! empty($datos['metodo_pago_id']) ? MetodoPago::with('pasarela')->find($datos['metodo_pago_id']) : null;
        $monto = round((float) $datos['monto'], 2);
        $tipo = $datos['tipo'] ?? 'cobro';

        return $pedido->transacciones()->create([
            'metodo_pago_id' => $metodo?->id,
            'pasarela_pago_id' => $metodo?->pasarela_pago_id,
            'tipo' => $tipo,
            'monto' => $monto,
            'comision' => $tipo === 'cobro' && $metodo?->pasarela ? $metodo->pasarela->calcularComision($monto) : 0,
            'estado' => $datos['estado'] ?? 'aprobada',
            'referencia' => $datos['referencia'] ?? null,
            'notas' => $datos['notas'] ?? null,
            'user_id' => auth()->id(),
        ]);
    }
}
