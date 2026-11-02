<?php

declare(strict_types=1);

namespace CantaMisa\Tests\Feature;

use CantaMisa\Core\Database;
use CantaMisa\Core\Env;
use CantaMisa\Core\Exceptions\NoEncontradoException;
use CantaMisa\Repositories\AutorRepository;
use CantaMisa\Repositories\CantoRepository;
use CantaMisa\Services\AutorService;
use PHPUnit\Framework\TestCase;

/**
 * "Autor anónimo" (el autor que se asigna a los cantos sin uno elegido, ver
 * CantoAdminServiceTest) no debe salir en "autores destacados" ni tener
 * página pública: no es un autor real, es un relleno del catálogo.
 */
final class AutorServiceTest extends TestCase
{
    private AutorService $service;
    private AutorRepository $autores;

    public static function setUpBeforeClass(): void
    {
        Env::load(dirname(__DIR__, 2) . '/.env');
    }

    protected function setUp(): void
    {
        try {
            $db = new Database(
                (string) Env::get('DB_HOST'),
                (int) Env::get('DB_PORT'),
                (string) Env::get('DB_DATABASE'),
                (string) Env::get('DB_USERNAME'),
                (string) Env::get('DB_PASSWORD'),
            );
            $db->scalar('SELECT 1');
        } catch (\Throwable $error) {
            self::markTestSkipped('Sin base de datos disponible: ' . $error->getMessage());
        }

        $this->autores = new AutorRepository($db);
        $this->service = new AutorService($this->autores, new CantoRepository($db));
    }

    public function test_autor_anonimo_no_sale_destacado_ni_tiene_pagina_publica(): void
    {
        // Se asegura de que exista (lo crea si todavía no, igual que al
        // guardar un canto sin autor), y a partir de ahí es de solo lectura.
        $this->autores->obtenerOCrearAnonimo();

        $slugs = array_map(
            static fn ($autor): string => $autor->slug,
            $this->autores->listarDestacados(50)
        );
        self::assertNotContains('anonimo', $slugs);

        $this->expectException(NoEncontradoException::class);
        $this->service->obtenerPorSlug('anonimo');
    }
}
