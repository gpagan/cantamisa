<?php

declare(strict_types=1);

namespace CantaMisa\Repositories;

use CantaMisa\Core\Database;

final class ParroquiaRepository
{
    private const SELECT_BASE = 'SELECT p.*, pa.nombre AS pais_nombre, pa.codigo_iso2 AS pais_iso2
        FROM parroquias p LEFT JOIN paises pa ON pa.id = p.pais_id';

    /**
     * Listado del panel: además de los datos de la parroquia y su país, trae
     * cuántos horarios y fotos tiene. Los conteos van en subconsultas para no
     * caer en N+1 al pintar las tarjetas.
     */
    private const SELECT_ADMIN = 'SELECT p.*, pa.nombre AS pais_nombre, pa.codigo_iso2 AS pais_iso2,
            (SELECT COUNT(*) FROM parroquia_horarios h WHERE h.parroquia_id = p.id) AS total_horarios,
            (SELECT COUNT(*) FROM parroquia_imagenes i WHERE i.parroquia_id = p.id) AS total_imagenes
        FROM parroquias p LEFT JOIN paises pa ON pa.id = p.pais_id';

    public function __construct(private readonly Database $db)
    {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarTodosAdmin(?string $busqueda = null, ?string $estado = null): array
    {
        $condiciones = ['p.deleted_at IS NULL'];
        $parametros = [];

        if ($busqueda !== null) {
            $condiciones[] = '(p.nombre LIKE :q1 OR p.diocesis LIKE :q2)';
            $parametros['q1'] = '%' . $busqueda . '%';
            $parametros['q2'] = '%' . $busqueda . '%';
        }

        if ($estado !== null && in_array($estado, ['borrador', 'publicado'], true)) {
            $condiciones[] = 'p.estado = :estado';
            $parametros['estado'] = $estado;
        }

        $sql = self::SELECT_ADMIN . ' WHERE ' . implode(' AND ', $condiciones) . ' ORDER BY p.nombre ASC';

        return $this->db->select($sql, $parametros);
    }

    public function contarTodos(): int
    {
        return (int) $this->db->scalar('SELECT COUNT(*) FROM parroquias WHERE deleted_at IS NULL');
    }

    /**
     * Cifras globales del catálogo, independientes de búsqueda y filtros: el
     * total de parroquias vivas y cuántas están publicadas o en borrador.
     *
     * @return array{totalParroquias: int, publicadas: int, borradores: int}
     */
    public function resumen(): array
    {
        $fila = $this->db->first(
            "SELECT COUNT(*) AS total_parroquias,
                    COALESCE(SUM(estado = 'publicado'), 0) AS publicadas,
                    COALESCE(SUM(estado = 'borrador'), 0) AS borradores
               FROM parroquias
              WHERE deleted_at IS NULL"
        ) ?? [];

        return [
            'totalParroquias' => (int) ($fila['total_parroquias'] ?? 0),
            'publicadas' => (int) ($fila['publicadas'] ?? 0),
            'borradores' => (int) ($fila['borradores'] ?? 0),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarPublicadas(): array
    {
        return $this->db->select(
            self::SELECT_BASE . " WHERE p.estado = 'publicado' AND p.deleted_at IS NULL ORDER BY p.nombre ASC"
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarPorId(int $id): ?array
    {
        return $this->db->first(self::SELECT_BASE . ' WHERE p.id = :id AND p.deleted_at IS NULL', ['id' => $id]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarPorSlug(string $slug): ?array
    {
        return $this->db->first(
            self::SELECT_BASE . ' WHERE p.slug = :slug AND p.deleted_at IS NULL',
            ['slug' => $slug]
        );
    }

    public function existeSlug(string $slug, ?int $exceptoId = null): bool
    {
        if ($exceptoId !== null) {
            return $this->db->scalar(
                'SELECT id FROM parroquias WHERE slug = :slug AND id != :id',
                ['slug' => $slug, 'id' => $exceptoId]
            ) !== null;
        }

        return $this->db->scalar('SELECT id FROM parroquias WHERE slug = :slug', ['slug' => $slug]) !== null;
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function crear(array $datos): int
    {
        return $this->db->insert('parroquias', $datos);
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function actualizar(int $id, array $datos): void
    {
        $datos['updated_at'] = date('Y-m-d H:i:s');
        $asignaciones = implode(', ', array_map(static fn (string $c): string => "{$c} = :{$c}", array_keys($datos)));

        $this->db->execute("UPDATE parroquias SET {$asignaciones} WHERE id = :id", [...$datos, 'id' => $id]);
    }

    public function eliminar(int $id): void
    {
        $this->db->execute(
            'UPDATE parroquias SET deleted_at = :ahora WHERE id = :id',
            ['ahora' => date('Y-m-d H:i:s'), 'id' => $id]
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarHorarios(int $parroquiaId): array
    {
        return $this->db->select(
            'SELECT * FROM parroquia_horarios WHERE parroquia_id = :id ORDER BY dia_semana ASC, hora ASC',
            ['id' => $parroquiaId]
        );
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function crearHorario(array $datos): int
    {
        return $this->db->insert('parroquia_horarios', $datos);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarHorario(int $id, int $parroquiaId): ?array
    {
        return $this->db->first(
            'SELECT * FROM parroquia_horarios WHERE id = :id AND parroquia_id = :parroquia_id',
            ['id' => $id, 'parroquia_id' => $parroquiaId]
        );
    }

    public function eliminarHorario(int $id): void
    {
        $this->db->execute('DELETE FROM parroquia_horarios WHERE id = :id', ['id' => $id]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarImagenes(int $parroquiaId): array
    {
        return $this->db->select(
            'SELECT * FROM parroquia_imagenes WHERE parroquia_id = :id ORDER BY orden ASC, id ASC',
            ['id' => $parroquiaId]
        );
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function crearImagen(array $datos): int
    {
        return $this->db->insert('parroquia_imagenes', $datos);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarImagen(int $id, int $parroquiaId): ?array
    {
        return $this->db->first(
            'SELECT * FROM parroquia_imagenes WHERE id = :id AND parroquia_id = :parroquia_id',
            ['id' => $id, 'parroquia_id' => $parroquiaId]
        );
    }

    public function eliminarImagen(int $id): void
    {
        $this->db->execute('DELETE FROM parroquia_imagenes WHERE id = :id', ['id' => $id]);
    }
}
