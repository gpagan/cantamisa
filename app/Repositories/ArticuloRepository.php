<?php

declare(strict_types=1);

namespace CantaMisa\Repositories;

use CantaMisa\Core\Database;

final class ArticuloRepository
{
    private const SELECT_BASE = 'SELECT a.*, c.nombre AS categoria, c.slug AS categoria_slug FROM articulos a LEFT JOIN categorias_blog c ON c.id = a.categoria_id';

    public function __construct(private readonly Database $db)
    {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarTodosAdmin(?string $busqueda = null, ?string $estado = null): array
    {
        $condiciones = ['a.deleted_at IS NULL'];
        $parametros = [];

        if ($busqueda !== null) {
            $condiciones[] = '(a.titulo LIKE :q OR c.nombre LIKE :q2)';
            $comodin = '%' . $busqueda . '%';
            $parametros['q'] = $comodin;
            $parametros['q2'] = $comodin;
        }

        if ($estado !== null) {
            $condiciones[] = 'a.estado = :estado';
            $parametros['estado'] = $estado;
        }

        $sql = self::SELECT_BASE . ' WHERE ' . implode(' AND ', $condiciones) . ' ORDER BY a.created_at DESC';

        return $this->db->select($sql, $parametros);
    }

    public function contarTodos(?string $estado = null): int
    {
        if ($estado !== null) {
            return (int) $this->db->scalar(
                'SELECT COUNT(*) FROM articulos WHERE deleted_at IS NULL AND estado = :estado',
                ['estado' => $estado]
            );
        }

        return (int) $this->db->scalar('SELECT COUNT(*) FROM articulos WHERE deleted_at IS NULL');
    }

    /**
     * Artículos publicados, del más reciente al más antiguo. Cuando llega
     * `$categoria` (slug de categorias_blog) se filtra por ella — así el
     * listado público puede enlazarse por categoría sin filtrar en el
     * navegador.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listarPublicados(?string $categoria = null, int $limite = 20): array
    {
        $condiciones = ['a.estado = :estado', 'a.deleted_at IS NULL'];
        $parametros = ['estado' => 'publicado'];

        $categoria = $categoria !== null ? trim($categoria) : null;

        if ($categoria !== null && $categoria !== '') {
            $condiciones[] = 'c.slug = :categoria';
            $parametros['categoria'] = $categoria;
        }

        return $this->db->select(
            self::SELECT_BASE . ' WHERE ' . implode(' AND ', $condiciones) . '
             ORDER BY a.publicado_at DESC LIMIT ' . max(1, $limite),
            $parametros
        );
    }

    /**
     * Categorías que tienen al menos un artículo publicado, con su conteo,
     * para las píldoras de filtro de /blog.
     *
     * @return array<int, array{nombre: string, slug: string, total: int}>
     */
    public function categoriasConConteo(): array
    {
        $filas = $this->db->select(
            "SELECT c.nombre, c.slug, COUNT(a.id) AS total
               FROM categorias_blog c
               LEFT JOIN articulos a
                      ON a.categoria_id = c.id AND a.estado = 'publicado' AND a.deleted_at IS NULL
              GROUP BY c.id, c.nombre, c.slug, c.orden
             HAVING total > 0
              ORDER BY c.orden ASC, c.nombre ASC"
        );

        return array_map(static fn (array $fila): array => [
            'nombre' => (string) $fila['nombre'],
            'slug' => (string) $fila['slug'],
            'total' => (int) $fila['total'],
        ], $filas);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarPorId(int $id): ?array
    {
        return $this->db->first(self::SELECT_BASE . ' WHERE a.id = :id AND a.deleted_at IS NULL', ['id' => $id]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarPorSlug(string $slug): ?array
    {
        return $this->db->first(
            self::SELECT_BASE . ' WHERE a.slug = :slug AND a.deleted_at IS NULL',
            ['slug' => $slug]
        );
    }

    public function existeSlug(string $slug, ?int $exceptoId = null): bool
    {
        if ($exceptoId !== null) {
            return $this->db->scalar(
                'SELECT id FROM articulos WHERE slug = :slug AND id != :id',
                ['slug' => $slug, 'id' => $exceptoId]
            ) !== null;
        }

        return $this->db->scalar('SELECT id FROM articulos WHERE slug = :slug', ['slug' => $slug]) !== null;
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function crear(array $datos): int
    {
        return $this->db->insert('articulos', $datos);
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function actualizar(int $id, array $datos): void
    {
        $datos['updated_at'] = date('Y-m-d H:i:s');
        $asignaciones = implode(', ', array_map(static fn (string $c): string => "{$c} = :{$c}", array_keys($datos)));

        $this->db->execute("UPDATE articulos SET {$asignaciones} WHERE id = :id", [...$datos, 'id' => $id]);
    }

    public function eliminar(int $id): void
    {
        $this->db->execute(
            'UPDATE articulos SET deleted_at = :ahora WHERE id = :id',
            ['ahora' => date('Y-m-d H:i:s'), 'id' => $id]
        );
    }
}
