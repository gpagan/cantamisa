<?php

declare(strict_types=1);

namespace CantaMisa\Repositories;

use CantaMisa\Core\Database;

final class LecturaReferenciaRepository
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
            return $this->db->select('SELECT * FROM lecturas_referencias ORDER BY fecha ASC, tipo ASC');
        }

        $comodin = '%' . trim($busqueda) . '%';

        return $this->db->select(
            'SELECT * FROM lecturas_referencias
             WHERE cita LIKE :q1 OR resumen LIKE :q2 OR fecha LIKE :q3
             ORDER BY fecha ASC, tipo ASC',
            ['q1' => $comodin, 'q2' => $comodin, 'q3' => $comodin]
        );
    }

    public function contarTodos(): int
    {
        return (int) $this->db->scalar('SELECT COUNT(*) FROM lecturas_referencias');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarPorFecha(string $fecha): array
    {
        return $this->db->select(
            "SELECT * FROM lecturas_referencias
             WHERE fecha = :fecha
             ORDER BY FIELD(tipo, 'primera', 'salmo', 'segunda', 'aclamacion', 'evangelio')",
            ['fecha' => $fecha]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarPorId(int $id): ?array
    {
        return $this->db->first('SELECT * FROM lecturas_referencias WHERE id = :id', ['id' => $id]);
    }

    public function existeParaFechaYTipo(string $fecha, string $tipo, ?int $exceptoId = null): bool
    {
        if ($exceptoId !== null) {
            return $this->db->scalar(
                'SELECT id FROM lecturas_referencias WHERE fecha = :fecha AND tipo = :tipo AND id != :id',
                ['fecha' => $fecha, 'tipo' => $tipo, 'id' => $exceptoId]
            ) !== null;
        }

        return $this->db->scalar(
            'SELECT id FROM lecturas_referencias WHERE fecha = :fecha AND tipo = :tipo',
            ['fecha' => $fecha, 'tipo' => $tipo]
        ) !== null;
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function crear(array $datos): int
    {
        return $this->db->insert('lecturas_referencias', $datos);
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function actualizar(int $id, array $datos): void
    {
        $datos['updated_at'] = date('Y-m-d H:i:s');
        $asignaciones = implode(', ', array_map(static fn (string $c): string => "{$c} = :{$c}", array_keys($datos)));

        $this->db->execute("UPDATE lecturas_referencias SET {$asignaciones} WHERE id = :id", [...$datos, 'id' => $id]);
    }

    public function eliminar(int $id): void
    {
        $this->db->execute('DELETE FROM lecturas_referencias WHERE id = :id', ['id' => $id]);
    }
}
