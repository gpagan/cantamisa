<?php

declare(strict_types=1);

namespace CantaMisa\Tests\Feature;

use CantaMisa\Core\Database;
use CantaMisa\Core\Env;
use CantaMisa\Core\Exceptions\NoEncontradoException;
use CantaMisa\Models\Usuario;
use CantaMisa\Repositories\AcordeRepository;
use CantaMisa\Repositories\ArchivoRepository;
use CantaMisa\Repositories\AutorRepository;
use CantaMisa\Repositories\CantoRepository;
use CantaMisa\Repositories\CantoVersionRepository;
use CantaMisa\Repositories\MomentoLiturgicoRepository;
use CantaMisa\Repositories\TagRepository;
use CantaMisa\Repositories\TiempoLiturgicoRepository;
use CantaMisa\Services\CantoAdminService;
use CantaMisa\Services\CantoService;
use CantaMisa\Support\SubidaArchivo;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * El landing solo debe mostrar cantos reales, ya publicados, nunca datos de
 * muestra. Cada prueba corre en una transacción que se deshace al final.
 */
final class CantoServiceTest extends TestCase
{
    private Database $db;
    private CantoAdminService $admin;
    private CantoService $service;
    private Usuario $usuario;

    public static function setUpBeforeClass(): void
    {
        Env::load(dirname(__DIR__, 2) . '/.env');
    }

    protected function setUp(): void
    {
        try {
            $this->db = new Database(
                (string) Env::get('DB_HOST'),
                (int) Env::get('DB_PORT'),
                (string) Env::get('DB_DATABASE'),
                (string) Env::get('DB_USERNAME'),
                (string) Env::get('DB_PASSWORD'),
            );
            $this->db->scalar('SELECT 1');
        } catch (\Throwable $error) {
            self::markTestSkipped('Sin base de datos disponible: ' . $error->getMessage());
        }

        $cantos = new CantoRepository($this->db);
        $versiones = new CantoVersionRepository($this->db);

        $this->admin = new CantoAdminService(
            $this->db,
            $cantos,
            $versiones,
            new AutorRepository($this->db),
            new MomentoLiturgicoRepository($this->db),
            new TiempoLiturgicoRepository($this->db),
            new AcordeRepository($this->db),
            new TagRepository($this->db),
            new SubidaArchivo(new ArchivoRepository($this->db), dirname(__DIR__, 2) . '/storage/uploads'),
        );
        $this->service = new CantoService($cantos, $versiones);
        $this->usuario = new Usuario(1, '01J0000000000000000000000', 'Prueba', '', 'prueba@ejemplo.test', 'admin');
    }

    private function enTransaccion(callable $prueba): void
    {
        try {
            $this->db->transaction(static function () use ($prueba): void {
                $prueba();

                throw new RuntimeException('__deshacer__');
            });
        } catch (RuntimeException $error) {
            if ($error->getMessage() !== '__deshacer__') {
                throw $error;
            }
        }
    }

    public function test_recientes_para_landing_solo_trae_publicados_con_sus_datos(): void
    {
        $this->enTransaccion(function (): void {
            $idPublicado = $this->admin->crear([
                'titulo' => 'Canto publicado para el landing',
                'tono' => 'G',
                'estado' => 'publicado',
                'formato' => 'chordpro',
                'letra' => '[G]Canto de prueba',
                'creditos' => [['autor_id' => 1, 'rol' => 'letra']],
                'momentos' => [1],
                'tiempos' => [],
            ], $this->usuario);

            $this->admin->crear([
                'titulo' => 'Canto en borrador, no debe salir',
                'tono' => 'D',
                'estado' => 'borrador',
                'formato' => 'chordpro',
                'letra' => '[D]Todavía sin publicar',
                'creditos' => [['autor_id' => 1, 'rol' => 'letra']],
                'momentos' => [1],
                'tiempos' => [],
            ], $this->usuario);

            $recientes = $this->service->recientesParaLanding();
            $titulos = array_column($recientes, 'titulo');

            self::assertContains('Canto publicado para el landing', $titulos);
            self::assertNotContains('Canto en borrador, no debe salir', $titulos);

            $fila = $recientes[array_search('Canto publicado para el landing', $titulos, true)];

            self::assertSame('G', $fila['tono']);
            self::assertSame(0, $fila['totalMeGusta']);
            self::assertArrayHasKey('oficial', $fila['versiones']);
            self::assertArrayHasKey('arreglo', $fila['versiones']);
            self::assertNotSame('', $fila['autor']);
            self::assertSame('01M3J4EZXNY3E3T4W9Z5P10ZPV', $fila['autorFoto'], 'la tarjeta debe traer la foto del autor cuando la tiene');
            self::assertSame($idPublicado > 0, true);
        });
    }

    public function test_dar_me_gusta_suma_uno_y_solo_a_cantos_publicados(): void
    {
        $this->enTransaccion(function (): void {
            $idPublicado = $this->admin->crear($this->datosValidosDeCanto(['estado' => 'publicado']), $this->usuario);
            $slugPublicado = (string) $this->admin->obtenerParaEditar($idPublicado)['slug'];

            self::assertSame(1, $this->service->darMeGusta($slugPublicado));
            self::assertSame(2, $this->service->darMeGusta($slugPublicado));

            $idBorrador = $this->admin->crear($this->datosValidosDeCanto(['estado' => 'borrador', 'titulo' => 'Canto sin publicar']), $this->usuario);
            $slugBorrador = (string) $this->admin->obtenerParaEditar($idBorrador)['slug'];

            $this->expectException(NoEncontradoException::class);
            $this->service->darMeGusta($slugBorrador);
        });
    }

    /** @return array<string, mixed> */
    private function datosValidosDeCanto(array $cambios = []): array
    {
        return $cambios + [
            'titulo' => 'Canto para me gusta',
            'tono' => 'G',
            'formato' => 'chordpro',
            'letra' => '[G]Canto de prueba',
            'creditos' => [['autor_id' => 1, 'rol' => 'letra']],
            'momentos' => [1],
            'tiempos' => [],
        ];
    }
}
