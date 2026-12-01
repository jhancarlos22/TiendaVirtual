<?php

namespace App\Support;

/** Convierte importes a letras para comprobantes: "CIENTO CINCUENTA CON 00/100 SOLES". */
class NumeroALetras
{
    private const UNIDADES = ['', 'UNO', 'DOS', 'TRES', 'CUATRO', 'CINCO', 'SEIS', 'SIETE', 'OCHO', 'NUEVE', 'DIEZ',
        'ONCE', 'DOCE', 'TRECE', 'CATORCE', 'QUINCE', 'DIECISÉIS', 'DIECISIETE', 'DIECIOCHO', 'DIECINUEVE', 'VEINTE',
        'VEINTIUNO', 'VEINTIDÓS', 'VEINTITRÉS', 'VEINTICUATRO', 'VEINTICINCO', 'VEINTISÉIS', 'VEINTISIETE', 'VEINTIOCHO', 'VEINTINUEVE'];

    private const DECENAS = ['', '', '', 'TREINTA', 'CUARENTA', 'CINCUENTA', 'SESENTA', 'SETENTA', 'OCHENTA', 'NOVENTA'];

    private const CENTENAS = ['', 'CIENTO', 'DOSCIENTOS', 'TRESCIENTOS', 'CUATROCIENTOS', 'QUINIENTOS', 'SEISCIENTOS',
        'SETECIENTOS', 'OCHOCIENTOS', 'NOVECIENTOS'];

    public static function importe(float $monto, string $moneda = 'PEN'): string
    {
        $entero = (int) floor(round($monto, 2));
        $centimos = (int) round(($monto - $entero) * 100);
        $nombre = $moneda === 'USD' ? 'DÓLARES AMERICANOS' : 'SOLES';

        return trim(self::convertir($entero) ?: 'CERO').' CON '.str_pad((string) $centimos, 2, '0', STR_PAD_LEFT).'/100 '.$nombre;
    }

    public static function convertir(int $n): string
    {
        if ($n >= 1000000) {
            $millones = intdiv($n, 1000000);
            $texto = $millones === 1 ? 'UN MILLÓN' : self::convertir($millones).' MILLONES';

            return trim($texto.' '.self::convertir($n % 1000000));
        }
        if ($n >= 1000) {
            $miles = intdiv($n, 1000);
            $texto = $miles === 1 ? 'MIL' : self::apocopar(self::convertir($miles)).' MIL';

            return trim($texto.' '.self::convertir($n % 1000));
        }
        if ($n >= 100) {
            if ($n === 100) {
                return 'CIEN';
            }

            return trim(self::CENTENAS[intdiv($n, 100)].' '.self::convertir($n % 100));
        }
        if ($n < 30) {
            return self::UNIDADES[$n];
        }
        $u = $n % 10;

        return self::DECENAS[intdiv($n, 10)].($u ? ' Y '.self::UNIDADES[$u] : '');
    }

    /** "VEINTIUNO MIL" -> "VEINTIÚN MIL", "UNO" -> "UN". */
    private static function apocopar(string $texto): string
    {
        return preg_replace(['/VEINTIUNO$/', '/UNO$/'], ['VEINTIÚN', 'UN'], $texto);
    }
}
