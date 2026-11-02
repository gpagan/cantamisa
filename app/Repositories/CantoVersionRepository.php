<?php

declare(strict_types=1);

namespace CantaMisa\Repositories;

use CantaMisa\Core\Database;
use CantaMisa\Models\CantoVersion;

final class CantoVersionRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarFilaPorId(int $id): ?array
    {
        return $this->db->first('SELECT * FROM canto_versiones WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);
    }

    /**
     * La versión que el sitio muestra: la que el canto tiene marcada como
     * principal y, si no hay ninguna, la oficial más antigua.
     *
     * @return array<string, mixed>|null
     */
    public function principalDe(int $cantoId, ?int $versionPrincipalId = null): ?array
    {
        if ($versionPrincipalId !== null && $versionPrincipalId > 0) {
            $marcada = $this->buscarFilaPorId($versionPrincipalId);

            if ($marcada !== null) {
                return $marcada;
            }
        }

        return $this->db->first(
            "SELECT * FROM canto_versiones
              WHERE canto_id = :canto_id AND deleted_at IS NULL
              ORDER BY (tipo = 'oficial') DESC, id ASC
              LIMIT 1",
            ['canto_id' => $cantoId]
        );
    }

    public function principalModel(int $cantoId): ?CantoVersion
    {
        $fila = $this->principalDe($cantoId);

        return $fila !== null ? CantoVersion::desdeFila($fila) : null;
    }

    /**
     * La versión cover de un canto: la que no es la principal. Por ahora el
     * formulario de admin solo ofrece una (§AdminCantoController), así que
     * basta con la primera que no sea la marcada como principal.
     *
     * @return array<string, mixed>|null
     */
    public function coverDe(int $cantoId, ?int $versionPrincipalId): ?array
    {
        $principalId = $versionPrincipalId ?? 0;

        return $this->db->first(
            'SELECT * FROM canto_versiones
              WHERE canto_id = :canto_id AND deleted_at IS NULL AND id != :principal_id
              ORDER BY id ASC
              LIMIT 1',
            ['canto_id' => $cantoId, 'principal_id' => $principalId]
        );
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function crear(array $datos): int
    {
        return $this->db->insert('canto_versiones', $datos);
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function actualizar(int $id, array $datos): void
    {
        $datos['updated_at'] = date('Y-m-d H:i:s');
        $asignaciones = implode(', ', array_map(static fn (string $c): string => "{$c} = :{$c}", array_keys($datos)));

        $this->db->execute("UPDATE canto_versiones SET {$asignaciones} WHERE id = :id", [...$datos, 'id' => $id]);
    }

    /**
     * Baja lógica: se usa cuando el administrador vacía la letra de la
     * versión cover, para "quitarla" sin perder el historial.
     */
    public function eliminar(int $id): void
    {
        $this->db->execute(
            'UPDATE canto_versiones SET deleted_at = :ahora WHERE id = :id',
            ['ahora' => date('Y-m-d H:i:s'), 'id' => $id]
        );
    }
}
