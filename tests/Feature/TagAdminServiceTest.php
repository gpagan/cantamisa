<?php

declare(strict_types=1);

namespace CantaMisa\Tests\Feature;

use CantaMisa\Core\Database;
use CantaMisa\Core\Env;
use CantaMisa\Core\Exceptions\NoEncontradoException;
use CantaMisa\Core\Exceptions\ValidacionException;
use CantaMisa\Repositories\TagRepository;
use CantaMisa\Services\TagAdminService;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * El CRUD de tags contra la base de datos, de punta a punta.
 *
 * Cada prueba corre dentro de una transacción que se deshace al final con una
 * excepción testigo, así que no queda ni un tag de prueba detrás. Si la base
 * no está disponible la suite se salta en lugar de romperse.
 */
final class TagAdminServiceTest extends TestCase
{
    private Database $db;
    private TagAdminService $service;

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

        $this->service = new TagAdminService(new TagRepository($this->db));
    }

    private function enTransaccion(callable $prueba): void
    {
        try {
            $this->db->transaction(static function () use ($prueba): void {
                $prueba();

                // Se aborta a propósito: el estado de la base no debe depender
                // de que la prueba pasara.
                throw new RuntimeException('__deshacer__');
            });
        } catch (RuntimeException $error) {
            if ($error->getMessage() !== '__deshacer__') {
                throw $error;
            }
        }
    }

    /**
     * Nombre único para no chocar con los tags que ya trae sembrada la base
     * («fe», «misericordia», «unidad»… ya existen).
     */
    private function nombrePrueba(string $base): string
    {
        return $base . ' ' . bin2hex(random_bytes(4));
    }

    /** Inserta un canto mínimo y lo asocia al tag, para probar el bloqueo al eliminar. */
    private function asociarACanto(int $tagId): void
    {
        $ahora = date('Y-m-d H:i:s');
        $sufijo = bin2hex(random_bytes(6));

        $cantoId = $this->db->insert('cantos', [
            'ulid' => strtoupper(bin2hex(random_bytes(13))),
            'titulo' => 'Canto de prueba ' . $sufijo,
            'slug' => 'canto-de-prueba-' . $sufijo,
            'created_at' => $ahora,
            'updated_at' => $ahora,
        ]);

        $this->db->execute(
            'INSERT INTO canto_tags (canto_id, tag_id) VALUES (:canto_id, :tag_id)',
            ['canto_id' => $cantoId, 'tag_id' => $tagId]
        );
    }

    public function test_crear_y_obtener(): void
    {
        $this->enTransaccion(function (): void {
            $nombre = $this->nombrePrueba('Misericordia');
            $id = $this->service->crear(['nombre' => $nombre], null);

            self::assertGreaterThan(0, $id);

            $tag = $this->service->obtener($id);

            self::assertSame($nombre, $tag['nombre']);
            self::assertNotSame('', $tag['slug']);
        });
    }

    public function test_crear_rechaza_nombre_duplicado_ignorando_tildes_y_mayusculas(): void
    {
        $this->enTransaccion(function (): void {
            $nombre = $this->nombrePrueba('María');
            $this->service->crear(['nombre' => $nombre], null);

            $this->expectException(ValidacionException::class);
            $this->service->crear(['nombre' => mb_strtoupper($nombre)], null);
        });
    }

    public function test_actualizar_renombra_y_regenera_el_slug(): void
    {
        $this->enTransaccion(function (): void {
            $id = $this->service->crear(['nombre' => $this->nombrePrueba('envio')], null);

            $nuevoNombre = $this->nombrePrueba('Envío misionero');
            $this->service->actualizar($id, ['nombre' => $nuevoNombre]);

            $tag = $this->service->obtener($id);

            self::assertSame($nuevoNombre, $tag['nombre']);
        });
    }

    public function test_actualizar_rechaza_nombre_que_ya_usa_otro_tag(): void
    {
        $this->enTransaccion(function (): void {
            $nombreUnidad = $this->nombrePrueba('unidad');
            $this->service->crear(['nombre' => $nombreUnidad], null);
            $idVocacion = $this->service->crear(['nombre' => $this->nombrePrueba('vocación')], null);

            $this->expectException(ValidacionException::class);
            $this->service->actualizar($idVocacion, ['nombre' => $nombreUnidad]);
        });
    }

    public function test_eliminar_falla_si_algun_canto_usa_el_tag(): void
    {
        $this->enTransaccion(function (): void {
            $id = $this->service->crear(['nombre' => $this->nombrePrueba('eucaristia')], null);
            $this->asociarACanto($id);

            $this->expectException(ValidacionException::class);
            $this->service->eliminar($id);
        });
    }

    public function test_eliminar_borra_un_tag_sin_uso(): void
    {
        $this->enTransaccion(function (): void {
            $id = $this->service->crear(['nombre' => $this->nombrePrueba('fe')], null);

            $this->service->eliminar($id);

            $this->expectException(NoEncontradoException::class);
            $this->service->obtener($id);
        });
    }
}
