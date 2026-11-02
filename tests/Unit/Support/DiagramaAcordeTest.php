<?php

declare(strict_types=1);

namespace CantaMisa\Tests\Unit\Support;

use CantaMisa\Support\DiagramaAcorde;
use PHPUnit\Framework\TestCase;

final class DiagramaAcordeTest extends TestCase
{
    public function test_dos_o_mas_cuerdas_en_el_traste_base_dibujan_una_sola_cejilla(): void
    {
        // Fa: cejilla completa en el traste 1 (cuerdas 6, 2 y 1), más los
        // dedos sueltos de las cuerdas 5, 4 y 3.
        $svg = DiagramaAcorde::dibujar('F', [1, 3, 3, 2, 1, 1], 1);

        self::assertSame(1, substr_count($svg, 'stroke-linecap="round"'), 'una sola barra de cejilla, no una por cuerda');
        self::assertSame(3, substr_count($svg, 'r="4.5"'), 'las 3 cuerdas sueltas siguen con su punto (r=4.5), las de la cejilla no');

        // La barra va de la cuerda más grave (x=14, la 6ª) a la más aguda (x=76, la 1ª).
        self::assertStringContainsString('x1="14"', $svg);
        self::assertStringContainsString('x2="76"', $svg);
    }

    public function test_una_sola_cuerda_en_ese_traste_no_cuenta_como_cejilla(): void
    {
        // Do: una sola cuerda en el traste 1 (la 2ª) — un punto normal, no barra.
        $svg = DiagramaAcorde::dibujar('C', [null, 3, 2, 0, 1, 0], 1);

        self::assertStringNotContainsString('stroke-linecap="round"', $svg);
        self::assertSame(3, substr_count($svg, 'r="4.5"'), 'los 3 trastes pisados (ninguno repetido) llevan su punto');
    }
}
