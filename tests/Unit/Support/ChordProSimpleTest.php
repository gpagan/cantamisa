<?php

declare(strict_types=1);

namespace CantaMisa\Tests\Unit\Support;

use CantaMisa\Support\ChordProSimple;
use PHPUnit\Framework\TestCase;

final class ChordProSimpleTest extends TestCase
{
    public function test_coloca_los_acordes_en_una_fila_propia_arriba_de_la_letra(): void
    {
        $html = ChordProSimple::aHtml('[D]Tú has venido a la [Em]orilla,');
        $filas = explode("\n", $html);

        self::assertCount(2, $filas);
        self::assertStringContainsString('<span class="acorde">D</span>', $filas[0]);
        self::assertStringContainsString('<span class="acorde">Em</span>', $filas[0]);
        self::assertSame('Tú has venido a la orilla,', $filas[1]);
    }

    public function test_una_linea_de_solo_acordes_no_deja_una_fila_de_letra_en_blanco(): void
    {
        $html = ChordProSimple::aHtml('[D]               [Bm]');

        self::assertStringNotContainsString("\n", $html);
        self::assertStringContainsString('<span class="acorde">D</span>', $html);
        self::assertStringContainsString('<span class="acorde">Bm</span>', $html);
    }

    public function test_una_linea_sin_acordes_se_muestra_tal_cual(): void
    {
        $html = ChordProSimple::aHtml('Hosanna en el Cielo.');

        self::assertSame('Hosanna en el Cielo.', $html);
    }

    public function test_acordes_unicos_no_repite_y_respeta_el_orden_de_aparicion(): void
    {
        $acordes = ChordProSimple::acordesUnicos("[D]Uno [Em]dos\n[D]tres [A]cuatro");

        self::assertSame(['D', 'Em', 'A'], $acordes);
    }
}
