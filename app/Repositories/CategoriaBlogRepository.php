<?php

declare(strict_types=1);

namespace CantaMisa\Repositories;

use CantaMisa\Core\Database;

final class CategoriaBlogRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarTodas(?string $busqueda = null): array
    {
        if ($busqueda === null || trim($busqueda) === '') {
            return $this->db->select('SELECT * FROM categorias_blog ORDER BY orden ASC');
        }

        return $this->db->select(
            'SELECT * FROM categorias_blog WHERE nombre LIKE :q ORDER BY orden ASC',
            ['q' => '%' . trim($busqueda) . '%']
        );
    }

    public function contarTodas(): int
    {
        return (int) $this->db->scalar('SELECT COUNT(*) FROM categorias_blog');
    }

    /**
     * Categorías con el número de artículos vivos que las usan. El conteo se
     * hace en la misma consulta (LEFT JOIN + GROUP BY) para no caer en N+1
     * al pintar el listado del panel.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listarTodasConConteo(?string $busqueda = null): array
    {
        $condiciones = '';
        $parametros = [];

        if ($busqueda !== null && trim($busqueda) !== '') {
            $condiciones = ' WHERE c.nombre LIKE :q';
            $parametros['q'] = '%' . trim($busqueda) . '%';
        }

        return $this->db->select(
            'SELECT c.id, c.nombre, c.slug, c.orden, c.created_at, c.updated_at,
                    COUNT(a.id) AS total_articulos
               FROM categorias_blog c
               LEFT JOIN articulos a
                      ON a.categoria_id = c.id AND a.deleted_at IS NULL' . $condiciones . '
              GROUP BY c.id, c.nombre, c.slug, c.orden, c.created_at, c.updated_at
              ORDER BY c.orden ASC',
            $parametros
        );
    }

    /**
     * Cifras globales de uso del catálogo, independientes del filtro de
     * búsqueda: cuántas categorías hay, cuántas tienen artículos y cuántos
     * artículos están clasificados.
     *
     * @return array{totalCategorias: int, categoriasEnUso: int, articulosClasificados: int}
     */
    public function resumenUso(): array
    {
        $fila = $this->db->first(
            'SELECT
                (SELECT COUNT(*) FROM categorias_blog) AS total_categorias,
                (SELECT COUNT(DISTINCT categoria_id) FROM articulos WHERE deleted_at IS NULL) AS categorias_en_uso,
                (SELECT COUNT(*) FROM articulos WHERE deleted_at IS NULL AND categoria_id IS NOT NULL) AS articulos_clasificados'
        ) ?? [];

        return [
            'totalCategorias' => (int) ($fila['total_categorias'] ?? 0),
            'categoriasEnUso' => (int) ($fila['categorias_en_uso'] ?? 0),
            'articulosClasificados' => (int) ($fila['articulos_clasificados'] ?? 0),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarPorId(int $id): ?array
    {
        return $this->db->first('SELECT * FROM categorias_blog WHERE id = :id', ['id' => $id]);
    }

    public function existeSlug(string $slug, ?int $exceptoId = null): bool
    {
        if ($exceptoId !== null) {
            return $this->db->scalar(
                'SELECT id FROM categorias_blog WHERE slug = :slug AND id != :id',
                ['slug' => $slug, 'id' => $exceptoId]
            ) !== null;
        }

        return $this->db->scalar('SELECT id FROM categorias_blog WHERE slug = :slug', ['slug' => $slug]) !== null;
    }

    public function siguienteOrden(): int
    {
        return (int) ($this->db->scalar('SELECT MAX(orden) FROM categorias_blog') ?? 0) + 1;
    }

    public function contarArticulosQueLaUsan(int $id): int
    {
        return (int) $this->db->scalar(
            'SELECT COUNT(*) FROM articulos WHERE categoria_id = :id AND deleted_at IS NULL',
            ['id' => $id]
        );
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function crear(array $datos): int
    {
        return $this->db->insert('categorias_blog', $datos);
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function actualizar(int $id, array $datos): void
    {
        $datos['updated_at'] = date('Y-m-d H:i:s');
        $asignaciones = implode(', ', array_map(static fn (string $c): string => "{$c} = :{$c}", array_keys($datos)));

        $this->db->execute("UPDATE categorias_blog SET {$asignaciones} WHERE id = :id", [...$datos, 'id' => $id]);
    }

    public function eliminar(int $id): void
    {
        $this->db->execute('DELETE FROM categorias_blog WHERE id = :id', ['id' => $id]);
    }
}
