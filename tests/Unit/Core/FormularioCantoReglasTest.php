<?php

declare(strict_types=1);

namespace CantaMisa\Tests\Unit\Core;

use PHPUnit\Framework\TestCase;

/**
 * El Validator devuelve solo las claves que tienen regla declarada. Un campo que
 * el formulario emite pero que nadie declaro se pierde en silencio al guardar, y
 * el sintoma aparece lejos de la causa: el formulario se ve completo y no pasa
 * nada. Este test es la red que evita repetirlo.
 */
final class FormularioCantoReglasTest extends TestCase
{
    /**
     * Campos que no pasan por el Validator a propósito: _csrf_token y
     * _method los maneja el núcleo; partitura es un <input type="file">, que
     * Request::todos() ni siquiera incluye (va en $_FILES) — se valida aparte
     * en SubidaArchivo::guardarPdf(), igual que la foto del autor.
     */
    private const EXCLUIDOS = ['_csrf_token', '_method', 'partitura'];

    public function test_todo_campo_del_formulario_tiene_regla_de_validacion(): void
    {
        $sinRegla = array_diff($this->camposDelFormulario(), $this->reglasDeclaradas());

        self::assertSame(
            [],
            array_values($sinRegla),
            'Estos campos se emiten en el formulario pero el Validator los descartara al guardar: '
            . implode(', ', $sinRegla)
        );
    }

    /**
     * @return array<int, string>
     */
    private function camposDelFormulario(): array
    {
        $vista = (string) file_get_contents($this->ruta('resources/views/pages/admin/cantos/formulario.php'));

        preg_match_all('/name="([^"]+)"/', $vista, $coincidencias);

        $campos = [];

        foreach ($coincidencias[1] as $nombre) {
            $campo = $this->claveBase($nombre);

            if ($campo !== '' && !in_array($campo, self::EXCLUIDOS, true)) {
                $campos[$campo] = true;
            }
        }

        return array_keys($campos);
    }

    /**
     * @return array<int, string>
     */
    private function reglasDeclaradas(): array
    {
        $controlador = (string) file_get_contents($this->ruta('app/Http/Controllers/Web/Admin/CantoController.php'));

        self::assertSame(1, preg_match('/private const REGLAS = \[(.*?)\];/s', $controlador, $bloque), 'No se encontro REGLAS en el controller.');

        preg_match_all("/'([^']+)'\s*=>/", $bloque[1], $declaradas);

        return $declaradas[1];
    }

    /**
     * creditos[0][autor_id] -> creditos, momentos[] -> momentos,
     * acorde_id[<?= e($acorde['nombre']) ?>] -> acorde_id.
     *
     * Se corta en el primer corchete: el nombre puede llevar PHP dentro y sus
     * propios corchetes romperian un emparejamiento de corchetes anidados.
     */
    private function claveBase(string $nombre): string
    {
        $corchete = strpos($nombre, '[');

        return $corchete === false ? $nombre : substr($nombre, 0, $corchete);
    }

    private function ruta(string $relativa): string
    {
        return dirname(__DIR__, 3) . '/' . $relativa;
    }
}
