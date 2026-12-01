<?php

namespace Tests\Unit;

use App\Support\NumeroALetras;
use PHPUnit\Framework\TestCase;

class NumeroALetrasTest extends TestCase
{
    public function test_convierte_importes_a_letras(): void
    {
        $this->assertSame('CIENTO DIECIOCHO CON 00/100 SOLES', NumeroALetras::importe(118));
        $this->assertSame('VEINTIÚN MIL CON 50/100 SOLES', NumeroALetras::importe(21000.5));
        $this->assertSame('CIEN CON 00/100 DÓLARES AMERICANOS', NumeroALetras::importe(100, 'USD'));
        $this->assertSame('CERO CON 99/100 SOLES', NumeroALetras::importe(0.99));
    }
}
