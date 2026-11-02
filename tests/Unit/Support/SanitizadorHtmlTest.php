<?php

declare(strict_types=1);

namespace CantaMisa\Tests\Unit\Support;

use CantaMisa\Support\SanitizadorHtml;
use PHPUnit\Framework\TestCase;

final class SanitizadorHtmlTest extends TestCase
{
    public function test_conserva_las_etiquetas_permitidas_de_tiptap(): void
    {
        $html = '<p>Hola <strong>mundo</strong></p><ul><li><p>Uno</p></li></ul>';

        self::assertSame($html, SanitizadorHtml::limpiar($html));
    }

    public function test_elimina_script_completo_incluido_su_contenido(): void
    {
        $resultado = SanitizadorHtml::limpiar('<p>Hola</p><script>alert(1)</script>');

        self::assertSame('<p>Hola</p>', $resultado);
    }

    public function test_quita_atributos_de_evento_pero_conserva_la_etiqueta(): void
    {
        $resultado = SanitizadorHtml::limpiar('<p onclick="evil()">Texto</p>');

        self::assertSame('<p>Texto</p>', $resultado);
    }

    public function test_quita_href_javascript_pero_permite_http_y_mailto(): void
    {
        $resultado = SanitizadorHtml::limpiar(
            '<a href="javascript:alert(1)">malo</a> <a href="https://cantamisa.com">bueno</a>'
        );

        self::assertStringNotContainsString('javascript:', $resultado);
        self::assertStringContainsString('href="https://cantamisa.com"', $resultado);
    }

    public function test_desenvuelve_etiquetas_no_permitidas_conservando_el_texto(): void
    {
        $resultado = SanitizadorHtml::limpiar('<div><span>Texto</span></div>');

        self::assertSame('Texto', $resultado);
    }

    public function test_texto_vacio_o_nulo_devuelve_cadena_vacia(): void
    {
        self::assertSame('', SanitizadorHtml::limpiar(null));
        self::assertSame('', SanitizadorHtml::limpiar('   '));
    }
}
