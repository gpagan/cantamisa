<?php

declare(strict_types=1);

namespace CantaMisa\Repositories;

use CantaMisa\Core\Database;

final class DocumentoRepository
{
    private const SELECT_BASE = 'SELECT d.*, a.ruta AS archivo_ruta, a.bytes AS archivo_bytes FROM documentos d LEFT JOIN archivos a ON a.ulid = d.archivo';

    public function __construct(private readonly Database $db)
    {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarTodosAdmin(?string $busqueda = null): array
    {
        $condiciones = ['d.deleted_at IS NULL'];
        $parametros = [];

        if ($busqueda !== null) {
            $condiciones[] = 'd.titulo LIKE :q';
            $parametros['q'] = '%' . $busqueda . '%';
        }

        $sql = self::SELECT_BASE . ' WHERE ' . implode(' AND ', $condiciones) . ' ORDER BY d.created_at DESC';

        return $this->conExtension($this->db->select($sql, $parametros));
    }

    public function contarTodos(): int
    {
        return (int) $this->db->scalar('SELECT COUNT(*) FROM documentos WHERE deleted_at IS NULL');
    }

    /**
     * Cifras globales del repositorio, independientes del filtro de búsqueda:
     * cuántos documentos hay, cuántos tipos de archivo distintos y cuánto
     * pesan entre todos.
     *
     * @return array{totalDocumentos: int, tipos: int, pesoTotal: int}
     */
    public function resumen(): array
    {
        $fila = $this->db->first(
            "SELECT COUNT(*) AS total_documentos,
                    COUNT(DISTINCT LOWER(SUBSTRING_INDEX(a.ruta, '.', -1))) AS tipos,
                    COALESCE(SUM(a.bytes), 0) AS peso_total
               FROM documentos d
               LEFT JOIN archivos a ON a.ulid = d.archivo
              WHERE d.deleted_at IS NULL"
        ) ?? [];

        return [
            'totalDocumentos' => (int) ($fila['total_documentos'] ?? 0),
            'tipos' => (int) ($fila['tipos'] ?? 0),
            'pesoTotal' => (int) ($fila['peso_total'] ?? 0),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarRecientes(int $limite = 20): array
    {
        return $this->conExtension($this->db->select(
            self::SELECT_BASE . ' WHERE d.deleted_at IS NULL ORDER BY d.created_at DESC LIMIT ' . max(1, $limite)
        ));
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarPorId(int $id): ?array
    {
        $documento = $this->db->first(self::SELECT_BASE . ' WHERE d.id = :id AND d.deleted_at IS NULL', ['id' => $id]);

        return $documento !== null ? $this->conExtension([$documento])[0] : null;
    }

    /**
     * @param array<int, array<string, mixed>> $documentos
     * @return array<int, array<string, mixed>>
     */
    private function conExtension(array $documentos): array
    {
        return array_map(static function (array $documento): array {
            $documento['extension'] = pathinfo((string) ($documento['archivo_ruta'] ?? ''), PATHINFO_EXTENSION);

            return $documento;
        }, $documentos);
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function crear(array $datos): int
    {
        return $this->db->insert('documentos', $datos);
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function actualizar(int $id, array $datos): void
    {
        $datos['updated_at'] = date('Y-m-d H:i:s');
        $asignaciones = implode(', ', array_map(static fn (string $c): string => "{$c} = :{$c}", array_keys($datos)));

        $this->db->execute("UPDATE documentos SET {$asignaciones} WHERE id = :id", [...$datos, 'id' => $id]);
    }

    public function eliminar(int $id): void
    {
        $this->db->execute(
            'UPDATE documentos SET deleted_at = :ahora WHERE id = :id',
            ['ahora' => date('Y-m-d H:i:s'), 'id' => $id]
        );
    }
}
