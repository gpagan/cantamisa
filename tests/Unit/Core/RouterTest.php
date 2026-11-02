<?php

declare(strict_types=1);

namespace CantaMisa\Tests\Unit\Core;

use CantaMisa\Core\Router;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    public function test_resuelve_una_ruta_simple(): void
    {
        $router = new Router();
        $router->get('/cantos', ['CantoController', 'index'])->name('cantos.index');

        $resultado = $router->resolver('GET', '/cantos');

        self::assertNotNull($resultado);
        self::assertSame(['CantoController', 'index'], $resultado[0]);
    }

    public function test_resuelve_una_ruta_con_parametro_tipado(): void
    {
        $router = new Router();
        $router->get('/cantos/{slug:[a-z0-9-]+}', ['CantoController', 'show'])->name('cantos.show');

        $resultado = $router->resolver('GET', '/cantos/pescador-de-hombres');

        self::assertNotNull($resultado);
        self::assertSame(['slug' => 'pescador-de-hombres'], $resultado[1]);
    }

    public function test_no_resuelve_cuando_el_metodo_no_coincide(): void
    {
        $router = new Router();
        $router->get('/cantos', ['CantoController', 'index'])->name('cantos.index');

        self::assertNull($router->resolver('POST', '/cantos'));
    }

    public function test_construye_urls_con_parametros_a_partir_del_nombre(): void
    {
        $router = new Router();
        $router->get('/cantos/{slug:[a-z0-9-]+}', ['CantoController', 'show'])->name('cantos.show');

        self::assertSame('/cantos/pescador-de-hombres', $router->url('cantos.show', ['slug' => 'pescador-de-hombres']));
    }

    public function test_construye_urls_con_una_restriccion_con_cuantificador_de_llave(): void
    {
        // Regresión: url() tiene su propia regex de reemplazo, separada de
        // compilar() — sufría exactamente el mismo bug de la "}" suelta al
        // generar la URL (no solo al resolverla), dejando un "}" pegado al
        // final del valor real (p. ej. "/media/01ARZ...FAV}").
        $router = new Router();
        $router->get('/media/{ulid:[0-9A-HJKMNP-TV-Z]{26}}', ['MediaController', 'mostrar'])->name('media.mostrar');

        self::assertSame(
            '/media/01ARZ3NDEKTSV4RRFFQ69G5FAV',
            $router->url('media.mostrar', ['ulid' => '01ARZ3NDEKTSV4RRFFQ69G5FAV'])
        );
    }

    public function test_resuelve_una_restriccion_con_cuantificador_de_llave(): void
    {
        // Regresión: "[^}]+" para capturar la restricción se comía la
        // primera "}" del propio cuantificador (p. ej. "{26}"), dejando una
        // "}" suelta que ninguna URL real podía matchear.
        $router = new Router();
        $router->get('/media/{ulid:[0-9A-HJKMNP-TV-Z]{26}}', ['MediaController', 'mostrar'])->name('media.mostrar');

        $resultado = $router->resolver('GET', '/media/01ARZ3NDEKTSV4RRFFQ69G5FAV');

        self::assertNotNull($resultado);
        self::assertSame(['ulid' => '01ARZ3NDEKTSV4RRFFQ69G5FAV'], $resultado[1]);
    }

    public function test_aplica_el_middleware_del_grupo_a_las_rutas_dentro(): void
    {
        $router = new Router();
        $router->grupo(['prefix' => '/mis-listas', 'middleware' => ['auth']], function (Router $r): void {
            $r->get('/', ['ListaController', 'index'])->name('listas.index');
        });

        $resultado = $router->resolver('GET', '/mis-listas');

        self::assertNotNull($resultado);
        self::assertSame(['auth'], $resultado[2]);
    }
}
