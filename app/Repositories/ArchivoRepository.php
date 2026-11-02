<?php

declare(strict_types=1);

namespace CantaMisa\Repositories;

use CantaMisa\Core\Database;

final class ArchivoRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function crear(array $datos): int
    {
        return $this->db->insert('archivos', $datos);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarPorUlid(string $ulid): ?array
    {
        return $this->db->first('SELECT * FROM archivos WHERE ulid = :ulid', ['ulid' => $ulid]);
    }

    public function eliminarPorUlid(string $ulid): void
    {
        $this->db->execute('DELETE FROM archivos WHERE ulid = :ulid', ['ulid' => $ulid]);
    }
}
