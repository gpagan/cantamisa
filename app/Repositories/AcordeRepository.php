<?php

declare(strict_types=1);

namespace CantaMisa\Repositories;

use CantaMisa\Core\Database;

final class AcordeRepository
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
            return $this->db->select('SELECT * FROM acordes ORDER BY nombre_canonico ASC');
        }

        $comodin = '%' . trim($busqueda) . '%';

        // PDO con ATTR_EMULATE_PREPARES=false (prepares nativos) no acepta
        // reutilizar el mismo marcador con nombre varias veces en una consulta
        // — cada aparición necesita su propio nombre aunque el valor sea igual.
        return $this->db->select(
            'SELECT * FROM acordes
             WHERE nombre_canonico LIKE :q1 OR calidad LIKE :q2 OR notas LIKE :q3
             ORDER BY nombre_canonico ASC',
            ['q1' => $comodin, 'q2' => $comodin, 'q3' => $comodin]
        );
    }

    public function contarTodos(): int
    {
        return (int) $this->db->scalar('SELECT COUNT(*) FROM acordes');
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarPorNombre(string $nombreCanonico): ?array
    {
        return $this->db->first('SELECT * FROM acordes WHERE nombre_canonico = :nombre', ['nombre' => $nombreCanonico]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarPorId(int $id): ?array
    {
        return $this->db->first('SELECT * FROM acordes WHERE id = :id', ['id' => $id]);
    }

    public function existeNombre(string $nombreCanonico, ?int $exceptoId = null): bool
    {
        if ($exceptoId !== null) {
            return $this->db->scalar(
                'SELECT id FROM acordes WHERE nombre_canonico = :nombre AND id != :id',
                ['nombre' => $nombreCanonico, 'id' => $exceptoId]
            ) !== null;
        }

        return $this->db->scalar('SELECT id FROM acordes WHERE nombre_canonico = :nombre', ['nombre' => $nombreCanonico]) !== null;
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function crear(array $datos): int
    {
        return $this->db->insert('acordes', $datos);
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function actualizar(int $id, array $datos): void
    {
        $datos['updated_at'] = date('Y-m-d H:i:s');
        $asignaciones = implode(', ', array_map(static fn (string $c): string => "{$c} = :{$c}", array_keys($datos)));

        $this->db->execute("UPDATE acordes SET {$asignaciones} WHERE id = :id", [...$datos, 'id' => $id]);
    }

    public function eliminar(int $id): void
    {
        $this->db->execute('DELETE FROM acordes WHERE id = :id', ['id' => $id]);
    }
}
