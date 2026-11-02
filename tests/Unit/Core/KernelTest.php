<?php

declare(strict_types=1);

namespace CantaMisa\Tests\Unit\Core;

use CantaMisa\Core\Container;
use CantaMisa\Core\Kernel;
use CantaMisa\Core\Request;
use CantaMisa\Core\Response;
use CantaMisa\Core\Router;
use CantaMisa\Core\View;
use PHPUnit\Framework\TestCase;

final class ControladorDePruebaConIdEntero
{
    public function mostrar(Request $request, int $id): Response
    {
        return Response::json(['id' => $id, 'tipo' => get_debug_type($id)]);
    }
}

final class KernelTest extends TestCase
{
    public function test_convierte_un_parametro_de_ruta_a_int_segun_la_firma_del_metodo(): void
    {
        // Regresión: el Router siempre captura los parámetros como string
        // (vienen de una regex) y, con strict_types=1, llamar a un método
        // que declara "int $id" con un string revienta con TypeError.
        $router = new Router();
        $router->get('/prueba/{id:\d+}', [ControladorDePruebaConIdEntero::class, 'mostrar'])->name('prueba.mostrar');

        $contenedor = new Container();
        $contenedor->set(
            ControladorDePruebaConIdEntero::class,
            static fn (): ControladorDePruebaConIdEntero => new ControladorDePruebaConIdEntero()
        );

        $kernel = new Kernel($contenedor, $router, new View(__DIR__));
        $request = new Request([], [], ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/prueba/42']);

        $respuesta = $kernel->manejar($request);

        ob_start();
        $respuesta->enviar();
        $cuerpo = ob_get_clean();

        self::assertSame(['id' => 42, 'tipo' => 'int'], json_decode((string) $cuerpo, true));
    }
}
