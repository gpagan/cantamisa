<?php

declare(strict_types=1);

namespace CantaMisa\Repositories;

use CantaMisa\Core\Database;
use CantaMisa\Models\Autor;
use CantaMisa\Support\Ulid;

final class AutorRepository
{
    private const SLUG_ANONIMO = 'anonimo';

    public function __construct(private readonly Database $db)
    {
    }

    /**
     * Subconsulta con la que se acompaña a los autores en los listados: cuenta
     * solo los cantos ya publicados, que es lo que el visitante puede abrir
     * desde la tarjeta. Se usa como columna `total_cantos`.
     */
    private const SQL_TOTAL_CANTOS = "(SELECT COUNT(DISTINCT c.id) FROM canto_creditos cc
                                        INNER JOIN cantos c ON c.id = cc.canto_id
                                        WHERE cc.autor_id = a.id
                                          AND c.estado = 'publicado'
                                          AND c.deleted_at IS NULL) AS total_cantos";

    /**
     * El autor que se usa cuando un canto no tiene a quién atribuirse (se
     * desconoce o se perdió con el tiempo). Se crea una sola vez, la primera
     * vez que hace falta, y de ahí en adelante se reutiliza el mismo registro.
     */
    public function obtenerOCrearAnonimo(): int
    {
        $id = $this->db->scalar('SELECT id FROM autores WHERE slug = :slug', ['slug' => self::SLUG_ANONIMO]);

        if ($id !== null) {
            return (int) $id;
        }

        $ahora = date('Y-m-d H:i:s');

        return $this->crear([
            'ulid' => Ulid::generar(),
            'nombre' => 'Autor anónimo',
            'slug' => self::SLUG_ANONIMO,
            'bio' => 'Autoría desconocida. CantaMisa asigna este autor a los cantos que no tienen uno elegido.',
            'es_verificado' => 0,
            // No público: no debe salir en "autores destacados" ni tener
            // página propia en /autores — solo existe para enlazar el canto.
            'es_publico' => 0,
            'created_at' => $ahora,
            'updated_at' => $ahora,
        ]);
    }

    public function buscarPorSlug(string $slug): ?Autor
    {
        $fila = $this->db->first(
            'SELECT a.*, p.nombre AS pais_nombre, p.codigo_iso2 AS pais_iso2 FROM autores a
             LEFT JOIN paises p ON p.id = a.pais_id
             WHERE a.slug = :slug AND a.es_publico = 1 AND a.deleted_at IS NULL',
            ['slug' => $slug]
        );

        return $fila !== null ? Autor::desdeFila($fila) : null;
    }

    /**
     * Para la sección "Autores destacados" del landing: públicos, verificados
     * primero y luego por cantidad de cantos publicados (§4.6.1 de CLAUDE.md).
     *
     * @return array<int, Autor>
     */
    public function listarDestacados(int $limite = 8): array
    {
        // LIMIT sin parametrizar: ver la nota en UsuarioRepository::contarPorPais.
        $filas = $this->db->select(
            "SELECT a.*, p.nombre AS pais_nombre, p.codigo_iso2 AS pais_iso2,
                    " . self::SQL_TOTAL_CANTOS . "
             FROM autores a
             LEFT JOIN paises p ON p.id = a.pais_id
             WHERE a.es_publico = 1 AND a.deleted_at IS NULL
             ORDER BY a.es_verificado DESC, total_cantos DESC, a.nombre ASC
             LIMIT " . $limite
        );

        return array_map(static fn (array $fila): Autor => Autor::desdeFila($fila), $filas);
    }

    /**
     * Lista todos los autores públicos con paginación, ordenados por
     * verificados primero, luego por cantidad de cantos y nombre.
     *
     * @return array<int, Autor>
     */
    public function listarPublicos(int $porPagina = 24, int $pagina = 1, ?string $busqueda = null): array
    {
        $offset = ($pagina - 1) * $porPagina;

        $params = ['limite' => $porPagina, 'offset' => $offset];
        $where = 'WHERE a.es_publico = 1 AND a.deleted_at IS NULL';

        if ($busqueda !== null && trim($busqueda) !== '') {
            $comodin = '%' . trim($busqueda) . '%';
            // Marcadores distintos para autor y país: con emulación de prepares
            // desactivada, MySQL no admite el mismo marcador nombrado repetido.
            $where .= ' AND (a.nombre LIKE :busqueda_autor OR p.nombre LIKE :busqueda_pais)';
            $params['busqueda_autor'] = $comodin;
            $params['busqueda_pais'] = $comodin;
        }

        $filas = $this->db->select(
            "SELECT a.*, p.nombre AS pais_nombre, p.codigo_iso2 AS pais_iso2,
                    " . self::SQL_TOTAL_CANTOS . "
             FROM autores a
             LEFT JOIN paises p ON p.id = a.pais_id
             {$where}
             ORDER BY a.es_verificado DESC, total_cantos DESC, a.nombre ASC
             LIMIT :limite OFFSET :offset",
            $params
        );

        return array_map(static fn (array $fila): Autor => Autor::desdeFila($fila), $filas);
    }

    public function contarPublicos(?string $busqueda = null): int
    {
        if ($busqueda === null || trim($busqueda) === '') {
            return (int) $this->db->scalar('SELECT COUNT(*) FROM autores WHERE es_publico = 1 AND deleted_at IS NULL');
        }

        $comodin = '%' . trim($busqueda) . '%';
        // Un placeholder por columna: con emulación de prepares desactivada,
        // MySQL no admite el mismo marcador nombrado repetido en una sentencia.
        return (int) $this->db->scalar(
            'SELECT COUNT(*) FROM autores a LEFT JOIN paises p ON p.id = a.pais_id
             WHERE a.es_publico = 1 AND a.deleted_at IS NULL
             AND (a.nombre LIKE :busqueda_autor OR p.nombre LIKE :busqueda_pais)',
            ['busqueda_autor' => $comodin, 'busqueda_pais' => $comodin]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarTodosAdmin(?string $busqueda = null): array
    {
        if ($busqueda === null || trim($busqueda) === '') {
            return $this->db->select(
                'SELECT a.*, p.nombre AS pais_nombre, p.codigo_iso2 AS pais_iso2 FROM autores a
                 LEFT JOIN paises p ON p.id = a.pais_id
                 WHERE a.deleted_at IS NULL
                 ORDER BY a.nombre ASC'
            );
        }

        $comodin = '%' . trim($busqueda) . '%';

        return $this->db->select(
            'SELECT a.*, p.nombre AS pais_nombre, p.codigo_iso2 AS pais_iso2 FROM autores a
             LEFT JOIN paises p ON p.id = a.pais_id
             WHERE a.deleted_at IS NULL
             AND (a.nombre LIKE :q1 OR p.nombre LIKE :q2)
             ORDER BY a.nombre ASC',
            ['q1' => $comodin, 'q2' => $comodin]
        );
    }

    public function contarTodosAdmin(): int
    {
        return (int) $this->db->scalar('SELECT COUNT(*) FROM autores WHERE deleted_at IS NULL');
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarFilaPorId(int $id): ?array
    {
        return $this->db->first('SELECT * FROM autores WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);
    }

    public function existeSlug(string $slug, ?int $exceptoId = null): bool
    {
        if ($exceptoId !== null) {
            return $this->db->scalar(
                'SELECT id FROM autores WHERE slug = :slug AND id != :id AND deleted_at IS NULL',
                ['slug' => $slug, 'id' => $exceptoId]
            ) !== null;
        }

        return $this->db->scalar('SELECT id FROM autores WHERE slug = :slug AND deleted_at IS NULL', ['slug' => $slug]) !== null;
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function crear(array $datos): int
    {
        return $this->db->insert('autores', $datos);
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function actualizar(int $id, array $datos): void
    {
        $datos['updated_at'] = date('Y-m-d H:i:s');
        $asignaciones = implode(', ', array_map(static fn (string $c): string => "{$c} = :{$c}", array_keys($datos)));

        $this->db->execute("UPDATE autores SET {$asignaciones} WHERE id = :id", [...$datos, 'id' => $id]);
    }

    public function eliminar(int $id): void
    {
        $this->db->execute('UPDATE autores SET deleted_at = :ahora WHERE id = :id', ['ahora' => date('Y-m-d H:i:s'), 'id' => $id]);
    }
}
