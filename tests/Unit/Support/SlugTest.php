<?php

declare(strict_types=1);

namespace CantaMisa\Tests\Unit\Support;

use CantaMisa\Support\Slug;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SlugTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function casos(): array
    {
        return [
            'acentos' => ['México', 'mexico'],
            'enye' => ['España', 'espana'],
            'diacriticos multiples' => ['Bélgica', 'belgica'],
            'mayuscula acentuada' => ['Canadá', 'canada'],
            'tilde y dieresis' => ['República Dominicana', 'republica-dominicana'],
            'letra con acento volcanico' => ['Islas Åland', 'islas-aland'],
            'faroes' => ['Islas Feras', 'islas-feras'],
            'espacios' => ['Bosnia y Herzegovina', 'bosnia-y-herzegovina'],
            'simbolos' => ['Curaçao (Antillas)', 'curacao-antillas'],
            'ya_en_minusculas' => ['honduras', 'honduras'],
            'guiones existentes' => ['pre-existente', 'pre-existente'],
        ];
    }

    /**
     * @param string $entrada
     * @param string $esperado
     */
    #[DataProvider('casos')]
    public function test_genera_slugs_sin_acentos_ni_guiones_sobrantes(string $entrada, string $esperado): void
    {
        self::assertSame($esperado, Slug::generar($entrada));
    }

    public function test_el_resultado_siempre_es_seguro_para_una_url(): void
    {
        $slug = Slug::generar('Ciudad del Vaticano — ¡y más! 2026');

        self::assertMatchesRegularExpression('/^[a-z0-9]+(-[a-z0-9]+)*$/', $slug);
    }

    /**
     * Regresión: con iconv('ASCII//TRANSLIT') el resultado dependía del sistema
     * operativo y en Windows «México» salía «m-exico».
     */
    public function test_los_acentos_no_se_convierten_en_guiones(): void
    {
        self::assertStringNotContainsString('-', str_replace('mexico', '', Slug::generar('México')));
        self::assertSame('costa-rica', Slug::generar('Costa Rica'));
    }
}
