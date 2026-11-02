<?php

declare(strict_types=1);

namespace CantaMisa\Tests\Unit\Core;

use CantaMisa\Core\Exceptions\ValidacionException;
use CantaMisa\Core\Validator;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    public function test_pasa_con_datos_validos(): void
    {
        $validados = Validator::validar(
            ['nombre' => 'María', 'email' => 'maria@example.com'],
            ['nombre' => 'required|string|max:100', 'email' => 'required|email']
        );

        self::assertSame('María', $validados['nombre']);
        self::assertSame('maria@example.com', $validados['email']);
    }

    public function test_lanza_excepcion_cuando_falta_un_campo_requerido(): void
    {
        $this->expectException(ValidacionException::class);

        Validator::validar([], ['email' => 'required|email']);
    }

    public function test_reporta_el_campo_con_error_en_los_detalles(): void
    {
        try {
            Validator::validar(['email' => 'no-es-un-correo'], ['email' => 'required|email']);
            self::fail('Debió lanzar ValidacionException.');
        } catch (ValidacionException $error) {
            self::assertArrayHasKey('email', $error->errores());
        }
    }

    public function test_valida_longitud_minima_y_maxima(): void
    {
        $this->expectException(ValidacionException::class);

        Validator::validar(['password' => 'corta'], ['password' => 'required|string|min:10']);
    }

    /**
     * El Validator solo devuelve las claves con regla: cualquier campo anidado que
     * se quede sin declarar desapareceria en silencio al guardar un formulario.
     */
    public function test_conserva_los_campos_anidados_declarados_como_lista(): void
    {
        $validados = Validator::validar(
            [
                'titulo' => 'Canto',
                'creditos' => [['autor_id' => '3', 'rol' => 'letra']],
                'momentos' => ['1', '2'],
            ],
            ['titulo' => 'required|string', 'creditos' => 'array', 'momentos' => 'array']
        );

        self::assertSame([['autor_id' => '3', 'rol' => 'letra']], $validados['creditos']);
        self::assertSame(['1', '2'], $validados['momentos']);
    }

    public function test_rechaza_un_campo_declarado_como_lista_que_no_lo_es(): void
    {
        $this->expectException(ValidacionException::class);

        Validator::validar(['momentos' => '1'], ['momentos' => 'array']);
    }

    public function test_descarta_lo_que_no_tiene_regla(): void
    {
        $validados = Validator::validar(
            ['titulo' => 'Canto', 'secreto' => 'no deberia volver'],
            ['titulo' => 'required|string']
        );

        self::assertArrayNotHasKey('secreto', $validados);
    }
}
