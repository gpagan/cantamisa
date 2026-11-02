<?php

declare(strict_types=1);

namespace CantaMisa\Repositories;

use CantaMisa\Core\Database;

final class MomentoLiturgicoRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarTodos(?string $busqueda = null): array
    {
        if ($busqueda === null || trim($busqueda) === '') {
            return $this->db->select('SELECT * FROM momentos_liturgicos ORDER BY orden ASC');
        }

        $comodin = '%' . trim($busqueda) . '%';

        return $this->db->select(
            'SELECT * FROM momentos_liturgicos
             WHERE nombre LIKE :q1 OR descripcion_guia LIKE :q2
             ORDER BY orden ASC',
            ['q1' => $comodin, 'q2' => $comodin]
        );
    }

    public function contarTodos(): int
    {
        return (int) $this->db->scalar('SELECT COUNT(*) FROM momentos_liturgicos');
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarPorId(int $id): ?array
    {
        return $this->db->first('SELECT * FROM momentos_liturgicos WHERE id = :id', ['id' => $id]);
    }

    public function existeSlug(string $slug, ?int $exceptoId = null): bool
    {
        if ($exceptoId !== null) {
            return $this->db->scalar(
                'SELECT id FROM momentos_liturgicos WHERE slug = :slug AND id != :id',
                ['slug' => $slug, 'id' => $exceptoId]
            ) !== null;
        }

        return $this->db->scalar('SELECT id FROM momentos_liturgicos WHERE slug = :slug', ['slug' => $slug]) !== null;
    }

    public function siguienteOrden(): int
    {
        return (int) ($this->db->scalar('SELECT MAX(orden) FROM momentos_liturgicos') ?? 0) + 1;
    }

    public function contarCantosQueLoUsan(int $id): int
    {
        return (int) $this->db->scalar(
            'SELECT COUNT(*) FROM canto_momentos WHERE momento_id = :id',
            ['id' => $id]
        );
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function crear(array $datos): int
    {
        return $this->db->insert('momentos_liturgicos', $datos);
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function actualizar(int $id, array $datos): void
    {
        $datos['updated_at'] = date('Y-m-d H:i:s');
        $asignaciones = implode(', ', array_map(static fn (string $c): string => "{$c} = :{$c}", array_keys($datos)));

        $this->db->execute("UPDATE momentos_liturgicos SET {$asignaciones} WHERE id = :id", [...$datos, 'id' => $id]);
    }

    public function eliminar(int $id): void
    {
        $this->db->execute('DELETE FROM momentos_liturgicos WHERE id = :id', ['id' => $id]);
    }
}
