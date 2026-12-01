<?php

namespace App\Services;

use App\Models\Configuracion;
use App\Models\Pedido;
use App\Support\Ajustes;
use Illuminate\Support\Facades\DB;

/** Numeración de comprobantes (Configuración > Facturación). */
class Facturacion
{
    public const TIPOS = ['boleta' => 'BOLETA DE VENTA', 'factura' => 'FACTURA', 'nota' => 'NOTA DE VENTA'];

    /** Asigna el siguiente número al pedido (solo la primera vez) y lo devuelve. */
    public function emitir(Pedido $pedido, ?string $tipo = null): string
    {
        if ($pedido->comprobante) {
            return $pedido->comprobante;
        }
        $tipo = array_key_exists($tipo, self::TIPOS) ? $tipo : Ajustes::get('facturacion.tipo_defecto');

        return DB::transaction(function () use ($pedido, $tipo) {
            $clave = "facturacion.correlativo_{$tipo}";
            $fila = Configuracion::where('clave', $clave)->lockForUpdate()->first();
            $numero = (int) ($fila->valor ?? Ajustes::get($clave)) + 1;
            Configuracion::guardar([$clave => (string) $numero]);

            $comprobante = Ajustes::get("facturacion.serie_{$tipo}").'-'.str_pad((string) $numero, 8, '0', STR_PAD_LEFT);
            $pedido->update(['comprobante' => $comprobante]);

            return $comprobante;
        });
    }

    /** Tipo de comprobante a partir de la serie (B..., F..., otra = nota). */
    public static function tipoDe(?string $comprobante): string
    {
        return match (substr((string) $comprobante, 0, 1)) {
            'F' => 'factura',
            'B' => 'boleta',
            default => 'nota',
        };
    }

    /** Desglose: el precio de venta incluye IGV. */
    public static function desglose(float $total): array
    {
        $igv = (float) Ajustes::get('facturacion.igv');
        $gravada = round($total / (1 + $igv / 100), 2);

        return ['gravada' => $gravada, 'igv' => round($total - $gravada, 2), 'porcentaje' => $igv];
    }
}
