<?php

declare(strict_types=1);

namespace CantaMisa\Tests\Unit\Support;

use PHPUnit\Framework\TestCase;

final class BanderaPaisTest extends TestCase
{
    public function test_pais_con_bandera_muestra_la_bandera_antes_del_nombre(): void
    {
        $html = pais_con_bandera('Honduras', 'HN');

        self::assertStringContainsString('/assets/img/banderas/hn.svg', $html);
        self::assertLessThan(
            strpos($html, 'Honduras'),
            strpos($html, 'hn.svg'),
            'La bandera debe imprimirse antes del nombre del país.'
        );
    }

    public function test_pais_con_bandera_sin_codigo_iso_solo_muestra_el_nombre(): void
    {
        self::assertSame(
            '<span class="inline-flex items-center gap-1.5"><span>Sin país</span></span>',
            pais_con_bandera('Sin país', null)
        );
    }

    public function test_pais_con_bandera_cae_en_la_insignia_iso_si_no_hay_imagen(): void
    {
        $html = pais_con_bandera('Islandia', 'ZZ');

        self::assertStringNotContainsString('<img', $html);
        self::assertStringContainsString('ZZ', $html);
    }

    public function test_selector_pais_conserva_el_nombre_del_campo_y_marca_el_elegido(): void
    {
        $html = selector_pais($this->paises(), 'pais_id', 'pais_id', 2);

        self::assertStringContainsString('name="pais_id"', $html);
        self::assertStringContainsString('id="pais_id"', $html);
        self::assertStringContainsString('data-selector-nativo', $html);
        self::assertStringContainsString('data-bandera="/assets/img/banderas/mx.svg"', $html);
        self::assertStringContainsString('data-iso2="MX"', $html);
        self::assertMatchesRegularExpression('/value="2"[^>]*\bselected\b/s', $html);
    }

    public function test_selector_pais_deja_visible_el_nativo_si_no_hay_js(): void
    {
        $html = selector_pais($this->paises(), 'pais_id', 'pais_id', null, 'Prefiero no decirlo');

        // El botón y el panel arrancan ocultos: sin JS se ve el <select>.
        self::assertStringContainsString('<button type="button" hidden data-selector-boton', $html);
        self::assertStringContainsString('<div hidden data-selector-panel', $html);
        self::assertStringContainsString('Prefiero no decirlo', $html);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function paises(): array
    {
        return [
            ['id' => 1, 'nombre' => 'Honduras', 'codigo_iso2' => 'HN', 'bandera' => null, 'continente' => 'america'],
            ['id' => 2, 'nombre' => 'México', 'codigo_iso2' => 'MX', 'bandera' => null, 'continente' => 'america'],
        ];
    }
}
