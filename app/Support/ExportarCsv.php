<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Descarga de listados en CSV que Excel abre directamente (con tildes y ñ).
 *
 *   return ExportarCsv::descargar('productos', ['SKU', 'Nombre'], $consulta->lazy(), fn ($p) => [$p->sku, $p->nombre]);
 *
 * - Separador ";" (Excel en español usa la coma como decimal).
 * - BOM UTF-8 para que Excel reconozca los acentos.
 * - Se escribe fila por fila, así sirve también para listados grandes.
 */
class ExportarCsv
{
    public static function descargar(string $nombre, array $encabezados, iterable $filas, callable $mapear): StreamedResponse
    {
        $archivo = $nombre.'-'.now()->format('Y-m-d_His').'.csv';

        return response()->streamDownload(function () use ($encabezados, $filas, $mapear) {
            $salida = fopen('php://output', 'w');
            fwrite($salida, "\xEF\xBB\xBF");
            fputcsv($salida, $encabezados, ';', '"', '');
            foreach ($filas as $fila) {
                fputcsv($salida, array_map([self::class, 'celda'], $mapear($fila)), ';', '"', '');
            }
            fclose($salida);
        }, $archivo, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Números con coma decimal y protección contra fórmulas (=, +, -, @) en textos. */
    private static function celda($valor): string
    {
        if (is_null($valor)) {
            return '';
        }
        if (is_bool($valor)) {
            return $valor ? 'Sí' : 'No';
        }
        if (is_int($valor) || is_float($valor)) {
            return str_replace('.', ',', (string) $valor);
        }
        $valor = (string) $valor;

        return preg_match('/^[=+\-@\t\r]/', $valor) ? "'".$valor : $valor;
    }
}
