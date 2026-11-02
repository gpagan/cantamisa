<?php

declare(strict_types=1);

namespace CantaMisa\Repositories;

use CantaMisa\Core\Database;
use CantaMisa\Models\Autor;
use CantaMisa\Models\Canto;
use CantaMisa\Models\CantoVersion;

final class CantoRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /**
     * @return array<int, Canto>
     */
    public function listarPublicados(): array
    {
        $filas = $this->db->select(
            'SELECT * FROM cantos WHERE estado = :estado AND deleted_at IS NULL ORDER BY titulo ASC',
            ['estado' => 'publicado']
        );

        return array_map(
            fn (array $fila): Canto => $this->conRelaciones(Canto::desdeFila($fila)),
            $filas
        );
    }

    public function buscarPorSlug(string $slug): ?Canto
    {
        $fila = $this->db->first(
            'SELECT * FROM cantos WHERE slug = :slug AND deleted_at IS NULL',
            ['slug' => $slug]
        );

        return $fila !== null ? $this->conRelaciones(Canto::desdeFila($fila)) : null;
    }

    /**
     * Suma un "me gusta". Sin tabla de favoritos todavía (§9.3 de CLAUDE.md,
     * pendiente), es un contador simple: el visor evita el doble clic del
     * mismo navegador con localStorage, no hay control por usuario real.
     */
    public function incrementarMeGusta(int $cantoId): int
    {
        $this->db->execute(
            'UPDATE cantos SET total_me_gusta = total_me_gusta + 1 WHERE id = :id',
            ['id' => $cantoId]
        );

        return (int) $this->db->scalar('SELECT total_me_gusta FROM cantos WHERE id = :id', ['id' => $cantoId]);
    }

    /**
     * Los medios de la versión que se está mostrando (YouTube/Spotify) más
     * los que aplican al canto entero sin importar la versión (la
     * partitura, `version_id` NULL) — nunca los de la otra versión (la
     * cover, si el visor está mostrando la original, o viceversa).
     *
     * @return array<int, array<string, mixed>>
     */
    public function mediosDe(int $cantoId, ?int $versionId): array
    {
        return $this->db->select(
            'SELECT * FROM canto_medios
              WHERE canto_id = :canto_id AND (version_id <=> :version_id OR version_id IS NULL)
              ORDER BY orden ASC',
            ['canto_id' => $cantoId, 'version_id' => $versionId]
        );
    }

    public function contarPublicadosDeAutor(int $autorId): int
    {
        return (int) $this->db->scalar(
            "SELECT COUNT(DISTINCT c.id) FROM cantos c
             INNER JOIN canto_creditos cc ON cc.canto_id = c.id
             WHERE cc.autor_id = :autor_id AND c.estado = 'publicado' AND c.deleted_at IS NULL",
            ['autor_id' => $autorId]
        );
    }

    /**
     * @return array<int, Canto>
     */
    public function listarPublicadosDeAutor(int $autorId): array
    {
        $filas = $this->db->select(
            "SELECT DISTINCT c.* FROM cantos c
             INNER JOIN canto_creditos cc ON cc.canto_id = c.id
             WHERE cc.autor_id = :autor_id AND c.estado = 'publicado' AND c.deleted_at IS NULL
             ORDER BY c.titulo ASC",
            ['autor_id' => $autorId]
        );

        return array_map(
            fn (array $fila): Canto => $this->conRelaciones(Canto::desdeFila($fila)),
            $filas
        );
    }

    public function versionPrincipal(int $cantoId): ?CantoVersion
    {
        $fila = $this->db->first(
            "SELECT v.* FROM canto_versiones v
             INNER JOIN cantos c ON c.version_principal_id = v.id
             WHERE v.canto_id = :canto_id AND v.deleted_at IS NULL
             LIMIT 1",
            ['canto_id' => $cantoId]
        );

        if ($fila !== null) {
            return CantoVersion::desdeFila($fila);
        }

        // Sin versión principal marcada (cantos importados de Le Cantaré,
        // p. ej.): cae a la oficial más antigua.
        $fila = $this->db->first(
            "SELECT * FROM canto_versiones
             WHERE canto_id = :canto_id AND deleted_at IS NULL
             ORDER BY (tipo = 'oficial') DESC, id ASC
             LIMIT 1",
            ['canto_id' => $cantoId]
        );

        return $fila !== null ? CantoVersion::desdeFila($fila) : null;
    }

    /**
     * Marca qué versión muestra el visor. La columna existe desde la primera
     * migración pero el visor la ignoraba y elegía por heurística.
     */
    public function enlazarVersionPrincipal(int $cantoId, int $versionId): void
    {
        $this->db->execute(
            'UPDATE cantos SET version_principal_id = :version, updated_at = :ahora WHERE id = :id',
            ['version' => $versionId, 'ahora' => date('Y-m-d H:i:s'), 'id' => $cantoId]
        );
    }

    /**
     * Los cantos publicados más recientes, ya con lo que pide la tarjeta del
     * landing (autor principal, momento principal, tono y si tiene versión
     * oficial o arreglo de la comunidad) en una sola consulta.
     *
     * @return array<int, array{titulo: string, slug: string, autor: string, autorFoto: ?string, tono: string, momento: string, totalMeGusta: int, versiones: array{oficial: bool, arreglo: bool}}>
     */
    public function listarRecientesParaLanding(int $limite = 8): array
    {
        // LIMIT sin parametrizar: ver la nota en UsuarioRepository::contarPorPais.
        $filas = $this->db->select(
            "SELECT
                c.titulo,
                c.slug,
                c.total_me_gusta,
                v.tono,
                (SELECT m.nombre FROM momentos_liturgicos m
                 INNER JOIN canto_momentos cm ON cm.momento_id = m.id
                 WHERE cm.canto_id = c.id ORDER BY m.orden ASC LIMIT 1) AS momento,
                (SELECT a.nombre FROM autores a
                 INNER JOIN canto_creditos cc ON cc.autor_id = a.id
                 WHERE cc.canto_id = c.id ORDER BY cc.orden ASC LIMIT 1) AS autor,
                (SELECT a.foto FROM autores a
                 INNER JOIN canto_creditos cc ON cc.autor_id = a.id
                 WHERE cc.canto_id = c.id ORDER BY cc.orden ASC LIMIT 1) AS autor_foto,
                EXISTS (SELECT 1 FROM canto_versiones cv WHERE cv.canto_id = c.id AND cv.tipo = 'oficial' AND cv.deleted_at IS NULL) AS tiene_oficial,
                EXISTS (SELECT 1 FROM canto_versiones cv WHERE cv.canto_id = c.id AND cv.tipo = 'arreglo' AND cv.deleted_at IS NULL) AS tiene_arreglo
             FROM cantos c
             LEFT JOIN canto_versiones v ON v.id = c.version_principal_id
             WHERE c.estado = 'publicado' AND c.deleted_at IS NULL
             ORDER BY c.publicado_at DESC, c.id DESC
             LIMIT " . $limite
        );

        return array_map(static fn (array $fila): array => [
            'titulo' => (string) $fila['titulo'],
            'slug' => (string) $fila['slug'],
            'autor' => (string) ($fila['autor'] ?? 'Autor anónimo'),
            'autorFoto' => $fila['autor_foto'] !== null ? (string) $fila['autor_foto'] : null,
            'tono' => (string) ($fila['tono'] ?? ''),
            'momento' => (string) ($fila['momento'] ?? ''),
            'totalMeGusta' => (int) $fila['total_me_gusta'],
            'versiones' => [
                'oficial' => (bool) $fila['tiene_oficial'],
                'arreglo' => (bool) $fila['tiene_arreglo'],
            ],
        ], $filas);
    }

    /**
     * Catálogo público: cantos publicados con búsqueda de texto y filtro por
     * momento litúrgico, ya con lo que pinta cada tarjeta (autor principal,
     * momentos, tono y si tiene versión oficial) resuelto en una sola
     * consulta, para no caer en N+1.
     *
     * La búsqueda mira título, título alternativo, primera línea, nombre del
     * autor y la letra de cualquiera de sus versiones — que es lo que promete
     * el buscador («por título, autor o letra»). PDO no admite reutilizar el
     * mismo marcador con `ATTR_EMULATE_PREPARES` en false, así que cada
     * columna usa el suyo.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listarCatalogo(?string $busqueda = null, ?string $momento = null): array
    {
        $condiciones = ["c.estado = 'publicado'", 'c.deleted_at IS NULL'];
        $parametros = [];

        $busqueda = $busqueda !== null ? trim($busqueda) : null;

        if ($busqueda !== null && $busqueda !== '') {
            $comodin = '%' . $busqueda . '%';
            $condiciones[] = "(
                c.titulo LIKE :q_titulo
                OR c.titulo_alternativo LIKE :q_alternativo
                OR c.primera_linea LIKE :q_linea
                OR EXISTS (SELECT 1 FROM canto_creditos ccq
                           INNER JOIN autores aq ON aq.id = ccq.autor_id
                           WHERE ccq.canto_id = c.id AND aq.nombre LIKE :q_autor)
                OR EXISTS (SELECT 1 FROM canto_versiones cvq
                           WHERE cvq.canto_id = c.id AND cvq.deleted_at IS NULL
                             AND (cvq.contenido_chordpro LIKE :q_letra
                                  OR cvq.letra_indexada LIKE :q_letra_indexada))
            )";
            $parametros['q_titulo'] = $comodin;
            $parametros['q_alternativo'] = $comodin;
            $parametros['q_linea'] = $comodin;
            $parametros['q_autor'] = $comodin;
            $parametros['q_letra'] = $comodin;
            $parametros['q_letra_indexada'] = $comodin;
        }

        $momento = $momento !== null ? trim($momento) : null;

        if ($momento !== null && $momento !== '') {
            // Llega el slug (píldoras del catálogo) o el nombre (enlaces del
            // hero de inicio, p. ej. «Comunión»): se aceptan los dos.
            $condiciones[] = "EXISTS (SELECT 1 FROM canto_momentos cmf
                                      INNER JOIN momentos_liturgicos mf ON mf.id = cmf.momento_id
                                      WHERE cmf.canto_id = c.id
                                        AND (mf.slug = :momento_slug OR mf.nombre = :momento_nombre))";
            $parametros['momento_slug'] = $momento;
            $parametros['momento_nombre'] = $momento;
        }

        $where = implode(' AND ', $condiciones);

        $filas = $this->db->select(
            "SELECT
                c.titulo,
                c.slug,
                c.cita_biblica,
                c.total_me_gusta,
                v.tono,
                (SELECT GROUP_CONCAT(m.nombre ORDER BY m.orden SEPARATOR '||')
                   FROM momentos_liturgicos m
                   INNER JOIN canto_momentos cm ON cm.momento_id = m.id
                  WHERE cm.canto_id = c.id) AS momentos,
                (SELECT GROUP_CONCAT(t.nombre ORDER BY t.orden SEPARATOR '||')
                   FROM tiempos_liturgicos t
                   INNER JOIN canto_tiempos ct ON ct.tiempo_id = t.id
                  WHERE ct.canto_id = c.id) AS tiempos,
                (SELECT a.nombre FROM autores a
                   INNER JOIN canto_creditos cc ON cc.autor_id = a.id
                  WHERE cc.canto_id = c.id ORDER BY cc.orden ASC LIMIT 1) AS autor,
                (SELECT a.foto FROM autores a
                   INNER JOIN canto_creditos cc ON cc.autor_id = a.id
                  WHERE cc.canto_id = c.id ORDER BY cc.orden ASC LIMIT 1) AS autor_foto,
                EXISTS (SELECT 1 FROM canto_versiones cv WHERE cv.canto_id = c.id AND cv.tipo = 'oficial' AND cv.deleted_at IS NULL) AS tiene_oficial,
                EXISTS (SELECT 1 FROM canto_versiones cv WHERE cv.canto_id = c.id AND cv.tipo = 'arreglo' AND cv.deleted_at IS NULL) AS tiene_arreglo
             FROM cantos c
             LEFT JOIN canto_versiones v ON v.id = c.version_principal_id
             WHERE {$where}
             ORDER BY c.titulo ASC",
            $parametros
        );

        return array_map(static function (array $fila): array {
            $separar = static fn (?string $valor): array => $valor === null || $valor === ''
                ? []
                : explode('||', $valor);

            return [
                'titulo' => (string) $fila['titulo'],
                'slug' => (string) $fila['slug'],
                'citaBiblica' => $fila['cita_biblica'] !== null ? (string) $fila['cita_biblica'] : null,
                'autor' => (string) ($fila['autor'] ?? 'Autor anónimo'),
                'autorFoto' => $fila['autor_foto'] !== null ? (string) $fila['autor_foto'] : null,
                'tono' => (string) ($fila['tono'] ?? ''),
                'momentos' => $separar($fila['momentos'] !== null ? (string) $fila['momentos'] : null),
                'tiempos' => $separar($fila['tiempos'] !== null ? (string) $fila['tiempos'] : null),
                'totalMeGusta' => (int) $fila['total_me_gusta'],
                'versiones' => [
                    'oficial' => (bool) $fila['tiene_oficial'],
                    'arreglo' => (bool) $fila['tiene_arreglo'],
                ],
            ];
        }, $filas);
    }

    /**
     * Momentos litúrgicos con al menos un canto publicado, para las píldoras
     * de filtro del catálogo (con su conteo, para que se vea qué hay).
     *
     * @return array<int, array{nombre: string, slug: string, total: int}>
     */
    public function momentosConCantos(): array
    {
        $filas = $this->db->select(
            "SELECT m.nombre, m.slug, COUNT(DISTINCT c.id) AS total
               FROM momentos_liturgicos m
               INNER JOIN canto_momentos cm ON cm.momento_id = m.id
               INNER JOIN cantos c ON c.id = cm.canto_id
              WHERE c.estado = 'publicado' AND c.deleted_at IS NULL
              GROUP BY m.id, m.nombre, m.slug, m.orden
              ORDER BY m.orden ASC"
        );

        return array_map(static fn (array $fila): array => [
            'nombre' => (string) $fila['nombre'],
            'slug' => (string) $fila['slug'],
            'total' => (int) $fila['total'],
        ], $filas);
    }

    /* ---------------------------------------------------------------------
     | Administración de cantos
     | Los cantos de /admin necesitan leer cualquier estado (borrador,
     | en revisión, archivado) y escribir sus relaciones, así que viven
     | consultas propias aquí, separadas de las de solo lectura del sitio
     | público para no ensuciar ese camino.
     | ------------------------------------------------------------------ */

    /**
     * @return array<int, array<string, mixed>> cada canto con autores, momentos
     *         y tono principal resueltos en la propia consulta, para que el
     *         listado no haga N+1
     */
    public function listarTodosAdmin(?string $busqueda = null, ?string $estado = null): array
    {
        $condiciones = ['c.deleted_at IS NULL'];
        $parametros = [];

        if ($busqueda !== null && $busqueda !== '') {
            $comodin = '%' . $busqueda . '%';
            $condiciones[] = '(c.titulo LIKE :q OR c.slug LIKE :q2)';
            $parametros['q'] = $comodin;
            $parametros['q2'] = $comodin;
        }

        if ($estado !== null && $estado !== '') {
            $condiciones[] = 'c.estado = :estado';
            $parametros['estado'] = $estado;
        }

        $where = implode(' AND ', $condiciones);

        return $this->db->select(
            "SELECT c.*,
                    (SELECT GROUP_CONCAT(a.nombre ORDER BY cc.orden SEPARATOR ', ')
                       FROM canto_creditos cc
                       INNER JOIN autores a ON a.id = cc.autor_id
                      WHERE cc.canto_id = c.id) AS autores,
                    (SELECT GROUP_CONCAT(m.nombre ORDER BY m.orden SEPARATOR ', ')
                       FROM canto_momentos cm
                       INNER JOIN momentos_liturgicos m ON m.id = cm.momento_id
                      WHERE cm.canto_id = c.id) AS momentos,
                    (SELECT v.tono FROM canto_versiones v
                      WHERE v.id = c.version_principal_id) AS tono
               FROM cantos c
              WHERE {$where}
              ORDER BY c.titulo ASC",
            $parametros
        );
    }

    public function contarTodosAdmin(?string $estado = null): int
    {
        if ($estado === null || $estado === '') {
            return (int) $this->db->scalar('SELECT COUNT(*) FROM cantos WHERE deleted_at IS NULL');
        }

        return (int) $this->db->scalar(
            'SELECT COUNT(*) FROM cantos WHERE deleted_at IS NULL AND estado = :estado',
            ['estado' => $estado]
        );
    }

    /**
     * @return array<string, mixed>|null fila cruda con todos los campos
     */
    public function buscarFilaPorId(int $id): ?array
    {
        return $this->db->first('SELECT * FROM cantos WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);
    }

    /**
     * Indica si el slug está ocupado en el índice único, no si está «visible».
     *
     * El UNIQUE de `cantos.slug` abarca también las filas con `deleted_at`, así
     * que un canto borrado sigue reservando su slug. Si aquí se filtraran las
     * filas borradas, el generador creería que el slug está libre y el INSERT
     * moriría con un «Duplicate entry» de MySQL.
     */
    public function existeSlug(string $slug, ?int $exceptoId = null): bool
    {
        if ($exceptoId !== null) {
            return $this->db->scalar(
                'SELECT id FROM cantos WHERE slug = :slug AND id != :id',
                ['slug' => $slug, 'id' => $exceptoId]
            ) !== null;
        }

        return $this->db->scalar('SELECT id FROM cantos WHERE slug = :slug', ['slug' => $slug]) !== null;
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function crear(array $datos): int
    {
        return $this->db->insert('cantos', $datos);
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function actualizar(int $id, array $datos): void
    {
        $datos['updated_at'] = date('Y-m-d H:i:s');
        $asignaciones = implode(', ', array_map(static fn (string $c): string => "{$c} = :{$c}", array_keys($datos)));

        $this->db->execute("UPDATE cantos SET {$asignaciones} WHERE id = :id", [...$datos, 'id' => $id]);
    }

    /**
     * Baja lógica: los cantos published pueden tener listas, favoritos y
     * comentarios asociados; borrarlos en cascada perdería ese historial, así
     * que el CRUD archiva (soft delete) en lugar de eliminar.
     */
    public function eliminar(int $id): void
    {
        $this->db->execute('UPDATE cantos SET deleted_at = :ahora WHERE id = :id', [
            'ahora' => date('Y-m-d H:i:s'),
            'id' => $id,
        ]);
    }

    /* ------------------------------ créditos ------------------------------ */

    /**
     * @return array<int, array<string, mixed>> autor_id, rol y orden
     */
    public function creditosDe(int $cantoId): array
    {
        return $this->db->select(
            'SELECT autor_id, rol, orden FROM canto_creditos WHERE canto_id = :canto_id ORDER BY orden ASC',
            ['canto_id' => $cantoId]
        );
    }

    /**
     * @param array<int, array{autor_id: int, rol: string}> $creditos
     */
    public function reemplazarCreditos(int $cantoId, array $creditos): void
    {
        $this->db->execute('DELETE FROM canto_creditos WHERE canto_id = :canto_id', ['canto_id' => $cantoId]);

        foreach ($creditos as $i => $credito) {
            $this->db->execute(
                'INSERT INTO canto_creditos (canto_id, autor_id, rol, orden) VALUES (:canto_id, :autor_id, :rol, :orden)',
                [
                    'canto_id' => $cantoId,
                    'autor_id' => $credito['autor_id'],
                    'rol' => $credito['rol'],
                    'orden' => $i,
                ]
            );
        }
    }

    /* -------------------------- categorías (pivotes) -------------------------- */

    /**
     * @return array<int, int>
     */
    public function momentosDe(int $cantoId): array
    {
        $filas = $this->db->select(
            'SELECT momento_id FROM canto_momentos WHERE canto_id = :canto_id',
            ['canto_id' => $cantoId]
        );

        return array_map(static fn (array $fila): int => (int) $fila['momento_id'], $filas);
    }

    /**
     * @param array<int, int> $momentosIds
     */
    public function reemplazarMomentos(int $cantoId, array $momentosIds): void
    {
        $this->db->execute('DELETE FROM canto_momentos WHERE canto_id = :canto_id', ['canto_id' => $cantoId]);

        foreach ($momentosIds as $momentoId) {
            $this->db->execute(
                'INSERT INTO canto_momentos (canto_id, momento_id) VALUES (:canto_id, :momento_id)',
                ['canto_id' => $cantoId, 'momento_id' => $momentoId]
            );
        }
    }

    /**
     * @return array<int, int>
     */
    public function tiemposDe(int $cantoId): array
    {
        $filas = $this->db->select(
            'SELECT tiempo_id FROM canto_tiempos WHERE canto_id = :canto_id',
            ['canto_id' => $cantoId]
        );

        return array_map(static fn (array $fila): int => (int) $fila['tiempo_id'], $filas);
    }

    /**
     * @param array<int, int> $tiemposIds
     */
    public function reemplazarTiempos(int $cantoId, array $tiemposIds): void
    {
        $this->db->execute('DELETE FROM canto_tiempos WHERE canto_id = :canto_id', ['canto_id' => $cantoId]);

        foreach ($tiemposIds as $tiempoId) {
            $this->db->execute(
                'INSERT INTO canto_tiempos (canto_id, tiempo_id) VALUES (:canto_id, :tiempo_id)',
                ['canto_id' => $cantoId, 'tiempo_id' => $tiempoId]
            );
        }
    }

    /* -------------------------------- medios -------------------------------- */

    /**
     * tipo => url, de una sola versión (o de los que no son de ninguna en
     * particular, como la partitura, pasando null).
     *
     * @return array<string, string|null>
     */
    public function mediosPorTipoDe(int $cantoId, ?int $versionId): array
    {
        $filas = $this->db->select(
            'SELECT tipo, url FROM canto_medios WHERE canto_id = :canto_id AND version_id <=> :version_id',
            ['canto_id' => $cantoId, 'version_id' => $versionId]
        );

        $mapa = [];
        foreach ($filas as $fila) {
            $mapa[(string) $fila['tipo']] = $fila['url'] !== null ? (string) $fila['url'] : null;
        }

        return $mapa;
    }

    /**
     * @param array<int, array{tipo: string, url: string, version_id: ?int}> $medios
     */
    public function reemplazarMedios(int $cantoId, array $medios): void
    {
        $this->db->execute('DELETE FROM canto_medios WHERE canto_id = :canto_id', ['canto_id' => $cantoId]);
        $orden = 0;

        foreach ($medios as $medio) {
            $this->db->execute(
                'INSERT INTO canto_medios (canto_id, version_id, tipo, url, orden, created_at)
                 VALUES (:canto_id, :version_id, :tipo, :url, :orden, :created_at)',
                [
                    'canto_id' => $cantoId,
                    'version_id' => $medio['version_id'],
                    'tipo' => $medio['tipo'],
                    'url' => $medio['url'],
                    'orden' => $orden++,
                    'created_at' => date('Y-m-d H:i:s'),
                ]
            );
        }
    }

    /* --------------------------- acordes del canto --------------------------- */

    /**
     * @return array<int, array{nombre: string, acorde_id: int|null}> nombre tal
     *         cual aparece en la letra y el acorde del catálogo para el diagrama
     */
    public function acordesDe(int $cantoId): array
    {
        $filas = $this->db->select(
            'SELECT nombre, acorde_id FROM canto_acordes WHERE canto_id = :canto_id ORDER BY nombre ASC',
            ['canto_id' => $cantoId]
        );

        return array_map(
            static fn (array $fila): array => [
                'nombre' => (string) $fila['nombre'],
                'acorde_id' => $fila['acorde_id'] !== null ? (int) $fila['acorde_id'] : null,
            ],
            $filas
        );
    }

    /**
     * @param array<string, int|null> nombre del acorde en la letra => id del
     *        catálogo (null = sin diagrama asociado aún)
     */
    public function reemplazarAcordes(int $cantoId, array $acordes): void
    {
        $this->db->execute('DELETE FROM canto_acordes WHERE canto_id = :canto_id', ['canto_id' => $cantoId]);

        foreach ($acordes as $nombre => $acordeId) {
            $this->db->execute(
                'INSERT INTO canto_acordes (canto_id, nombre, acorde_id) VALUES (:canto_id, :nombre, :acorde_id)',
                [
                    'canto_id' => $cantoId,
                    'nombre' => $nombre,
                    'acorde_id' => $acordeId !== null && $acordeId > 0 ? $acordeId : null,
                ]
            );
        }
    }

    private function conRelaciones(Canto $canto): Canto
    {
        $momentos = $this->db->select(
            'SELECT m.nombre FROM momentos_liturgicos m
             INNER JOIN canto_momentos cm ON cm.momento_id = m.id
             WHERE cm.canto_id = :canto_id
             ORDER BY m.orden ASC',
            ['canto_id' => $canto->id]
        );

        $tiempos = $this->db->select(
            'SELECT t.nombre FROM tiempos_liturgicos t
             INNER JOIN canto_tiempos ct ON ct.tiempo_id = t.id
             WHERE ct.canto_id = :canto_id
             ORDER BY t.orden ASC',
            ['canto_id' => $canto->id]
        );

        $creditos = $this->db->select(
            'SELECT a.*, p.nombre AS pais_nombre, p.codigo_iso2 AS pais_iso2, cc.rol FROM autores a
             INNER JOIN canto_creditos cc ON cc.autor_id = a.id
             LEFT JOIN paises p ON p.id = a.pais_id
             WHERE cc.canto_id = :canto_id
             ORDER BY cc.orden ASC',
            ['canto_id' => $canto->id]
        );

        $tags = $this->db->select(
            'SELECT t.nombre FROM tags t
             INNER JOIN canto_tags ct ON ct.tag_id = t.id
             WHERE ct.canto_id = :canto_id
             ORDER BY t.nombre ASC',
            ['canto_id' => $canto->id]
        );

        return $canto->conRelaciones(
            array_column($momentos, 'nombre'),
            array_column($tiempos, 'nombre'),
            array_map(static fn (array $fila): Autor => Autor::desdeFila($fila), $creditos),
            array_column($tags, 'nombre')
        );
    }
}
