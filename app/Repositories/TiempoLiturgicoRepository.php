<?php

declare(strict_types=1);

namespace CantaMisa\Repositories;

use CantaMisa\Core\Database;

final class TiempoLiturgicoRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarTodos(): array
    {
        return $this->db->select('SELECT * FROM tiempos_liturgicos ORDER BY orden ASC, nombre ASC');
    }

    public function contarTodos(): int
    {
        return (int) $this->db->scalar('SELECT COUNT(*) FROM tiempos_liturgicos');
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarPorId(int $id): ?array
    {
        return $this->db->first('SELECT * FROM tiempos_liturgicos WHERE id = :id', ['id' => $id]);
    }

    /**
     * @return array<int, int>
     */
    public function idsValidos(): array
    {
        return array_map(
            static fn (array $fila): int => (int) $fila['id'],
            $this->listarTodos()
        );
    }
}
