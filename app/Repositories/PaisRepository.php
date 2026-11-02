<?php

declare(strict_types=1);

namespace CantaMisa\Repositories;

use CantaMisa\Core\Database;

final class PaisRepository
{
    /** Continentes aceptados por el catálogo de países (§9.1 `paises`). */
    public const CONTINENTES = ['america', 'europa', 'asia', 'africa', 'oceania', 'antartica'];

    /**
     * Valor centinela para filtrar los países que aún no tienen continente.
     * No es un continente real: `listarParaAdmin()` lo traduce a IS NULL.
     */
    public const SIN_CONTINENTE = 'sin';

    public function __construct(private readonly Database $db)
    {
    }

    /**
     * Listado para el administrador: acepta búsqueda libre y filtro por
     * continente. Devuelve además cuántos usuarios tienen cada país, para que
     * el panel muestre la dependencia antes de intentar borrar.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listarParaAdmin(?string $busqueda = null, ?string $continente = null): array
    {
        $sql = 'SELECT p.*,
                       (SELECT COUNT(*) FROM usuarios u WHERE u.pais_id = p.id) AS total_usuarios
                FROM paises p
                WHERE 1 = 1';
        $params = [];

        if ($busqueda !== null && trim($busqueda) !== '') {
            $comodin = '%' . trim($busqueda) . '%';
            $sql .= ' AND (p.nombre LIKE :q1 OR p.nombre_en LIKE :q2 OR p.codigo_iso2 LIKE :q3 OR p.codigo_iso3 LIKE :q4)';
            $params['q1'] = $comodin;
            $params['q2'] = $comodin;
            $params['q3'] = $comodin;
            $params['q4'] = $comodin;
        }

        if ($continente === self::SIN_CONTINENTE) {
            $sql .= ' AND p.continente IS NULL';
        } elseif ($continente !== null && in_array($continente, self::CONTINENTES, true)) {
            $sql .= ' AND p.continente = :continente';
            $params['continente'] = $continente;
        }

        $sql .= ' ORDER BY p.continente IS NULL, p.continente ASC, p.orden ASC, p.nombre ASC';

        return $this->db->select($sql, $params);
    }

    /**
     * Países activos para los <select> públicos (registro, perfil de autor).
     *
     * @return array<int, array<string, mixed>>
     */
    public function listarActivos(?string $continente = null): array
    {
        if ($continente !== null && in_array($continente, self::CONTINENTES, true)) {
            return $this->db->select(
                'SELECT id, nombre, codigo_iso2, codigo_iso3, bandera, continente
                 FROM paises
                 WHERE es_activo = 1 AND continente = :continente
                 ORDER BY nombre ASC',
                ['continente' => $continente]
            );
        }

        return $this->db->select(
            'SELECT id, nombre, codigo_iso2, codigo_iso3, bandera, continente
             FROM paises
             WHERE es_activo = 1
             ORDER BY nombre ASC'
        );
    }

    /**
     * @deprecated Usar listarActivos(); se conserva porque el registro de usuario
     *             y los perfiles ya la llamaban por su nombre original.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listarTodos(): array
    {
        return $this->listarActivos();
    }

    public function contarTodos(): int
    {
        return (int) $this->db->scalar('SELECT COUNT(*) FROM paises');
    }

    /**
     * Cifras de cabecera del catálogo, independientes de los filtros: cuántos
     * países hay, cuántos están activos y entre cuántos continentes se
     * reparten (los que no tienen continente no cuentan aquí).
     *
     * @return array{totalPaises: int, activos: int, continentes: int}
     */
    public function resumen(): array
    {
        $fila = $this->db->first(
            'SELECT COUNT(*) AS total_paises,
                    COALESCE(SUM(es_activo = 1), 0) AS activos,
                    COUNT(DISTINCT continente) AS continentes
               FROM paises'
        ) ?? [];

        return [
            'totalPaises' => (int) ($fila['total_paises'] ?? 0),
            'activos' => (int) ($fila['activos'] ?? 0),
            'continentes' => (int) ($fila['continentes'] ?? 0),
        ];
    }

    /**
     * Conteo por continente, para las pestañas de filtro del panel.
     *
     * @return array<string, int>
     */
    public function contarPorContinente(): array
    {
        $conteo = [];

        foreach ($this->db->select('SELECT COALESCE(continente, \'\') AS c, COUNT(*) AS n FROM paises GROUP BY c') as $fila) {
            $conteo[(string) $fila['c']] = (int) $fila['n'];
        }

        return $conteo;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarPorId(int $id): ?array
    {
        return $this->db->first('SELECT * FROM paises WHERE id = :id', ['id' => $id]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarPorCodigoIso2(string $codigo): ?array
    {
        return $this->db->first('SELECT * FROM paises WHERE codigo_iso2 = :codigo', ['codigo' => strtoupper($codigo)]);
    }

    public function existeIso2(string $codigo, ?int $exceptoId = null): bool
    {
        $codigo = strtoupper($codigo);

        if ($exceptoId !== null) {
            return $this->db->scalar(
                'SELECT id FROM paises WHERE codigo_iso2 = :codigo AND id != :id',
                ['codigo' => $codigo, 'id' => $exceptoId]
            ) !== null;
        }

        return $this->db->scalar('SELECT id FROM paises WHERE codigo_iso2 = :codigo', ['codigo' => $codigo]) !== null;
    }

    public function existeSlug(string $slug, ?int $exceptoId = null): bool
    {
        if ($exceptoId !== null) {
            return $this->db->scalar(
                'SELECT id FROM paises WHERE slug = :slug AND id != :id',
                ['slug' => $slug, 'id' => $exceptoId]
            ) !== null;
        }

        return $this->db->scalar('SELECT id FROM paises WHERE slug = :slug', ['slug' => $slug]) !== null;
    }

    public function siguienteOrden(?string $continente = null): int
    {
        if ($continente !== null) {
            return (int) ($this->db->scalar(
                'SELECT MAX(orden) FROM paises WHERE continente = :continente',
                ['continente' => $continente]
            ) ?? 0) + 1;
        }

        return (int) ($this->db->scalar('SELECT MAX(orden) FROM paises') ?? 0) + 1;
    }

    public function contarUsuariosQueLoUsan(int $id): int
    {
        return (int) $this->db->scalar(
            'SELECT COUNT(*) FROM usuarios WHERE pais_id = :id',
            ['id' => $id]
        );
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function crear(array $datos): int
    {
        return $this->db->insert('paises', $datos);
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function actualizar(int $id, array $datos): void
    {
        $datos['updated_at'] = date('Y-m-d H:i:s');
        $asignaciones = implode(', ', array_map(static fn (string $c): string => "{$c} = :{$c}", array_keys($datos)));

        $this->db->execute("UPDATE paises SET {$asignaciones} WHERE id = :id", [...$datos, 'id' => $id]);
    }

    public function eliminar(int $id): void
    {
        $this->db->execute('DELETE FROM paises WHERE id = :id', ['id' => $id]);
    }
}
