<?php

declare(strict_types=1);

namespace CantaMisa\Repositories;

use CantaMisa\Core\Database;

final class AvatarRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarTodos(): array
    {
        return $this->db->select('SELECT * FROM avatares WHERE deleted_at IS NULL ORDER BY created_at ASC');
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarPorId(int $id): ?array
    {
        return $this->db->first('SELECT * FROM avatares WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);
    }

    public function existeArchivo(string $archivo): bool
    {
        return $this->db->scalar(
            'SELECT id FROM avatares WHERE archivo = :archivo AND deleted_at IS NULL',
            ['archivo' => $archivo]
        ) !== null;
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function crear(array $datos): int
    {
        return $this->db->insert('avatares', $datos);
    }

    public function eliminar(int $id): void
    {
        $this->db->execute(
            'UPDATE avatares SET deleted_at = :ahora WHERE id = :id',
            ['ahora' => date('Y-m-d H:i:s'), 'id' => $id]
        );
    }
}
