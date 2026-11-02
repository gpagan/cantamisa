<?php

declare(strict_types=1);

namespace CantaMisa\Tests\Feature;

use CantaMisa\Core\Database;
use CantaMisa\Core\Env;
use CantaMisa\Core\Exceptions\ValidacionException;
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
use CantaMisa\Support\SubidaArchivo;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * El CRUD de cantos contra la base de datos, de punta a punta.
 *
 * Cada prueba corre dentro de una transacción que se deshace al final con una
 * excepción testigo, así que no queda ni un canto de prueba detrás. Si la base
 * no está disponible la suite se salta en lugar de romperse.
 */
final class CantoAdminServiceTest extends TestCase
{
    private Database $db;
    private CantoAdminService $service;
    private Usuario $admin;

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

        $this->service = new CantoAdminService(
            $this->db,
            $cantos,
            new CantoVersionRepository($this->db),
            new AutorRepository($this->db),
            new MomentoLiturgicoRepository($this->db),
            new TiempoLiturgicoRepository($this->db),
            new AcordeRepository($this->db),
            new TagRepository($this->db),
            new SubidaArchivo(new ArchivoRepository($this->db), dirname(__DIR__, 2) . '/storage/uploads'),
        );

        $this->admin = new Usuario(1, '01J0000000000000000000000', 'Prueba', '', 'prueba@ejemplo.test', 'admin');
    }

    /**
     * Corre el resto de la prueba dentro de una transacción que se deshace
     * siempre, tanto si la prueba pasa como si falla.
     */
    private function enTransaccion(callable $prueba): void
    {
        $fallo = null;

        try {
            $this->db->transaction(static function () use ($prueba, &$fallo): void {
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

        self::assertNull($fallo);
    }

    /** @return array<string, mixed> */
    private function datosValidos(array $cambios = []): array
    {
        return $cambios + [
            'titulo' => 'Canto de prueba',
            'idioma' => 'es',
            'tono' => 'Em',
            'capo' => '2',
            'bpm' => '90',
            'dificultad' => 'facil',
            'licencia' => 'uso_liturgico_libre',
            'estado' => 'borrador',
            'formato' => 'encima',
            'letra' => "       D              A\nTú has venido a la orilla,",
            'youtube' => 'https://www.youtube.com/watch?v=abc123',
            'spotify' => '',
            'cita_biblica' => 'Jn 1, 29',
            'creditos' => [['autor_id' => 1, 'rol' => 'letra']],
            'momentos' => [1],
            'tiempos' => [],
            'acordes' => ['D', 'A', 'Emin', 'A#m'],
            'acorde_id' => ['D' => '', 'A' => '', 'Emin' => 19, 'A#m' => 14],
        ];
    }

    public function test_alta_convierte_letra_y_mapea_los_acordes(): void
    {
        $this->enTransaccion(function (): void {
            $id = $this->service->crear($this->datosValidos(), $this->admin);

            self::assertGreaterThan(0, $id);

            $guardado = $this->service->obtenerParaEditar($id);

            self::assertStringContainsString('[D]', (string) $guardado['version']['contenido_chordpro']);
            self::assertSame('Em', (string) $guardado['version']['tono']);
            self::assertSame('2', (string) $guardado['version']['capo']);
            self::assertSame($guardado['version']['id'], $guardado['version_principal_id']);
            self::assertContains(1, array_map('intval', $guardado['momentos_ids']));
            self::assertSame(1, (int) ($guardado['creditos'][0]['autor_id'] ?? 0));
            self::assertSame(
                'https://www.youtube.com/watch?v=abc123',
                (string) ($guardado['medios']['youtube'] ?? '')
            );

            // `acordes` vuelve como lista de filas: se indexa por nombre.
            $acordes = [];

            foreach ($guardado['acordes'] as $fila) {
                $acordes[(string) $fila['nombre']] = $fila['acorde_id'] !== null ? (int) $fila['acorde_id'] : null;
            }

            self::assertSame(19, $acordes['Emin'] ?? null, 'Emin debe apuntar al acorde canónico del catálogo');
            self::assertSame(14, $acordes['A#m'] ?? null, 'la grafía de la letra se conserva tal cual');
            self::assertArrayNotHasKey('D', $acordes, 'un acorde sin diagrama elegido no se guarda');
        });
    }

    public function test_actualizacion_regenera_slug_y_limpia_lo_que_se_quito(): void
    {
        $this->enTransaccion(function (): void {
            $id = $this->service->crear($this->datosValidos(), $this->admin);

            $this->service->actualizar($id, $this->datosValidos([
                'titulo' => 'Canto de prueba, renombrado',
                'estado' => 'publicado',
                'formato' => 'chordpro',
                'letra' => '[D]Segunda versión de la letra',
                'youtube' => '',
                'creditos' => [['autor_id' => 4, 'rol' => 'musica']],
                'momentos' => [3],
                'acordes' => ['D'],
                'acorde_id' => ['D' => ''],
            ]), $this->admin);

            $tras = $this->service->obtenerParaEditar($id);

            self::assertSame('Canto de prueba, renombrado', (string) $tras['titulo']);
            self::assertSame('publicado', (string) $tras['estado']);
            self::assertSame('canto-de-prueba-renombrado', (string) $tras['slug']);
            self::assertArrayNotHasKey('youtube', $tras['medios']);
            self::assertSame([], $tras['acordes'], 'los acordes de la versión anterior se sustituyen');
        });
    }

    public function test_borrado_es_logico_y_saca_el_canto_del_listado(): void
    {
        $this->enTransaccion(function (): void {
            $id = $this->service->crear($this->datosValidos(), $this->admin);

            $this->service->eliminar($id);

            self::assertNotNull(
                $this->db->scalar('SELECT deleted_at FROM cantos WHERE id = ?', [$id]),
                'la fila se marca, no se borra'
            );
            self::assertSame([], array_filter(
                $this->service->listarTodos('Canto de prueba'),
                static fn (array $canto): bool => (int) $canto['id'] === $id
            ));
        });
    }

    public function test_los_campos_que_el_formulario_ya_no_pide_no_se_pierden_al_guardar(): void
    {
        $this->enTransaccion(function (): void {
            // Se crea el canto con esos datos puestos, como si vinieran de la
            // API o de un importador.
            $id = $this->service->crear($this->datosValidos([
                'titulo' => 'Canto con ficha completa',
                'idioma' => 'la',
                'cita_biblica' => 'Is 9,1-6',
                'capo' => '3',
                'bpm' => '84',
                'dificultad' => 'intermedio',
                'licencia' => 'cc_by_sa',
            ]), $this->admin);

            // Y ahora se edita como lo hace el formulario actual, que ya no
            // manda ninguno de esos campos.
            $this->service->actualizar($id, [
                'titulo' => 'Canto con ficha completa, retocado',
                'estado' => 'publicado',
                'formato' => 'chordpro',
                'letra' => '[D]La letra sigue igual',
                'youtube' => '',
                'creditos' => [['autor_id' => 1, 'rol' => 'letra']],
                'momentos' => [1],
                'tiempos' => [],
                'acordes' => ['D'],
                'acorde_id' => ['D' => ''],
            ], $this->admin);

            $tras = $this->service->obtenerParaEditar($id);

            self::assertSame('la', (string) $tras['idioma'], 'el idioma no puede volver a "es" solo por editar');
            self::assertSame('Is 9,1-6', (string) $tras['cita_biblica']);
            self::assertSame(3, (int) $tras['version']['capo']);
            self::assertSame(84, (int) $tras['version']['bpm']);
            self::assertSame('intermedio', (string) $tras['version']['dificultad']);
            self::assertSame(
                'cc_by_sa',
                (string) $tras['version']['licencia'],
                'la licencia no puede volver a "todos_derechos_con_permiso" sin querer'
            );

            // Y lo que sí se manda en blanco, sí se borra.
            $this->service->actualizar($id, [
                'titulo' => 'Canto con ficha completa, retocado',
                'estado' => 'publicado',
                'formato' => 'chordpro',
                'letra' => '[D]La letra sigue igual',
                'idioma' => 'es',
                'cita_biblica' => '',
                'capo' => '',
                'bpm' => '',
                'dificultad' => '',
                'licencia' => 'cc_by_sa',
                'youtube' => '',
                'creditos' => [['autor_id' => 1, 'rol' => 'letra']],
                'momentos' => [1],
                'tiempos' => [],
                'acordes' => ['D'],
                'acorde_id' => ['D' => ''],
            ], $this->admin);

            $limpio = $this->service->obtenerParaEditar($id);

            self::assertSame('es', (string) $limpio['idioma']);
            self::assertNull($limpio['cita_biblica']);
            self::assertNull($limpio['version']['capo']);
            self::assertNull($limpio['version']['bpm']);
            self::assertNull($limpio['version']['dificultad']);
        });
    }

    public function test_los_tags_se_guardan_se_crean_y_no_se_duplican(): void
    {
        $this->enTransaccion(function (): void {
            $id = $this->service->crear($this->datosValidos([
                'titulo' => 'Canto con tags',
                'tags' => 'Misericordia, envío ,  ,ánima ',
            ]), $this->admin);

            $tags = $this->service->obtenerParaEditar($id)['tags'];

            self::assertCount(3, $tags, 'los vacíos no cuentan como tag');
            self::assertContains('Misericordia', $tags);
            self::assertContains('envío', $tags);

            // El mismo tag escrito con otra capitalización no crea otro.
            $this->service->actualizar($id, $this->datosValidos([
                'titulo' => 'Canto con tags',
                'tags' => 'misericordia, MISERICORDIA, Misión ',
            ]), $this->admin);

            self::assertCount(2, $this->service->obtenerParaEditar($id)['tags']);

            // Y quitar todos los tags los borra de verdad.
            $this->service->actualizar($id, $this->datosValidos([
                'titulo' => 'Canto con tags',
                'tags' => '',
            ]), $this->admin);

            self::assertSame([], $this->service->obtenerParaEditar($id)['tags']);
        });
    }

    public function test_los_tags_no_pierden_los_momentos_ni_los_tiempos(): void
    {
        $this->enTransaccion(function (): void {
            $id = $this->service->crear($this->datosValidos([
                'titulo' => 'Canto con los tres ejes',
                'tags' => 'fe, esperanza',
                'momentos' => [1, 2],
                'tiempos' => [1],
            ]), $this->admin);

            $canto = $this->service->obtenerParaEditar($id);

            self::assertCount(2, $canto['tags']);
            self::assertCount(2, $canto['momentos_ids'], 'los tags no desplazan a los momentos');
            self::assertCount(1, $canto['tiempos_ids'], 'los tags no desplazan a los tiempos');
        });
    }

    public function test_rechaza_un_id_de_acorde_inexistente(): void
    {
        $this->enTransaccion(function (): void {
            $this->expectException(ValidacionException::class);

            $this->service->crear($this->datosValidos([
                'acorde_id' => ['D' => '', 'Emin' => 999999],
            ]), $this->admin);
        });
    }

    public function test_rechaza_una_tonalidad_que_no_existe(): void
    {
        $this->enTransaccion(function (): void {
            $this->expectException(ValidacionException::class);

            $this->service->crear($this->datosValidos(['tono' => 'H']), $this->admin);
        });
    }

    public function test_acepta_la_tonalidad_en_menor(): void
    {
        $this->enTransaccion(function (): void {
            // Se aceptan tanto la tónica sola como con su calidad, porque
            // buena parte de los cantos importados vienen en menor.
            foreach (['C', 'D', 'Eb', 'F#', 'Em', 'Am', 'A#m', 'Cmaj'] as $tono) {
                $id = $this->service->crear($this->datosValidos([
                    'tono' => $tono,
                    'titulo' => 'Tono ' . $tono,
                ]), $this->admin);

                self::assertSame($tono, (string) $this->service->obtenerParaEditar($id)['version']['tono']);
            }
        });
    }

    public function test_un_canto_borrado_sigue_reservando_su_slug(): void
    {
        $this->enTransaccion(function (): void {
            $primero = $this->service->crear($this->datosValidos(['titulo' => 'Canto repetido']), $this->admin);

            self::assertSame('canto-repetido', (string) $this->service->obtenerParaEditar($primero)['slug']);

            // Se soft-delete, la fila sigue ahí, y el segundo canto no puede
            // reutilizar el slug: el índice único lo abarca todo.
            $this->service->eliminar($primero);

            $segundo = $this->service->crear($this->datosValidos(['titulo' => 'Canto repetido']), $this->admin);

            self::assertSame('canto-repetido-2', (string) $this->service->obtenerParaEditar($segundo)['slug']);
        });
    }

    public function test_un_titulo_sin_texto_slugable_no_produce_un_slug_raro(): void
    {
        $this->enTransaccion(function (): void {
            $id = $this->service->crear($this->datosValidos(['titulo' => '¡¿!!!']), $this->admin);

            $slug = (string) $this->service->obtenerParaEditar($id)['slug'];

            self::assertMatchesRegularExpression('/^canto(-\d+)?$/', $slug);
        });
    }

    public function test_exige_al_menos_un_momento_liturgico(): void
    {
        $this->enTransaccion(function (): void {
            $this->expectException(ValidacionException::class);

            $this->service->crear($this->datosValidos(['momentos' => []]), $this->admin);
        });
    }

    public function test_rechaza_un_autor_que_ya_no_existe(): void
    {
        $this->enTransaccion(function (): void {
            $this->expectException(ValidacionException::class);

            // 999999 no es un autor: una casilla manipulada no debe reventar la FK.
            $this->service->crear($this->datosValidos([
                'creditos' => [['autor_id' => 999999, 'rol' => 'letra']],
            ]), $this->admin);
        });
    }

    public function test_sin_autor_elegido_se_atribuye_a_autor_anonimo(): void
    {
        $this->enTransaccion(function (): void {
            $id = $this->service->crear($this->datosValidos(['creditos' => []]), $this->admin);

            $creditos = $this->service->obtenerParaEditar($id)['creditos'];

            self::assertCount(1, $creditos);
            self::assertSame('letra', (string) $creditos[0]['rol']);

            $autor = $this->db->first('SELECT nombre, slug, es_publico FROM autores WHERE id = ?', [$creditos[0]['autor_id']]);
            self::assertSame('anonimo', (string) ($autor['slug'] ?? ''));
            self::assertSame(0, (int) $autor['es_publico'], 'no debe tener página pública ni salir en autores destacados');

            // Un segundo canto sin autor reutiliza el mismo "Autor anónimo", no crea otro.
            $otroId = $this->service->crear($this->datosValidos(['creditos' => []]), $this->admin);
            $otrosCreditos = $this->service->obtenerParaEditar($otroId)['creditos'];

            self::assertSame($creditos[0]['autor_id'], $otrosCreditos[0]['autor_id']);
        });
    }

    public function test_version_cover_guarda_sus_propios_acordes_tono_y_medios(): void
    {
        $this->enTransaccion(function (): void {
            $id = $this->service->crear($this->datosValidos([
                'tono' => 'D',
                'youtube' => 'https://www.youtube.com/watch?v=original',
                'cover_tono' => 'C',
                'cover_formato' => 'chordpro',
                'cover_letra' => '[C]Tú has venido a la [G]orilla',
                'cover_youtube' => 'https://www.youtube.com/watch?v=cover',
            ]), $this->admin);

            $editado = $this->service->obtenerParaEditar($id);

            self::assertNotNull($editado['version_cover'], 'debe crear una versión cover al traer letra');
            self::assertSame('arreglo', (string) $editado['version_cover']['tipo']);
            self::assertSame('C', (string) $editado['version_cover']['tono']);
            self::assertStringContainsString('[C]', (string) $editado['version_cover']['contenido_chordpro']);

            // Cada versión con su propio YouTube — no se mezclan.
            self::assertSame('https://www.youtube.com/watch?v=original', $editado['medios']['youtube']);
            self::assertSame('https://www.youtube.com/watch?v=cover', $editado['medios_cover']['youtube']);

            // Vaciar la letra del cover lo quita (baja lógica), no lo deja huérfano.
            $this->service->actualizar($id, $this->datosValidos([
                'tono' => 'D',
                'estado' => 'publicado',
                'cover_letra' => '',
            ]), $this->admin);

            $tras = $this->service->obtenerParaEditar($id);
            self::assertNull($tras['version_cover'], 'una letra de cover vacía quita la versión cover');
        });
    }
}
