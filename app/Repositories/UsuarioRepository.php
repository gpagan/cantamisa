<?php

declare(strict_types=1);

namespace CantaMisa\Repositories;

use CantaMisa\Core\Database;
use CantaMisa\Models\Usuario;

final class UsuarioRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    public function buscarPorEmail(string $email): ?Usuario
    {
        $fila = $this->db->first(
            'SELECT * FROM usuarios WHERE email = :email AND deleted_at IS NULL',
            ['email' => $email]
        );

        return $fila !== null ? Usuario::desdeFila($fila) : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarFilaPorEmail(string $email): ?array
    {
        return $this->db->first(
            'SELECT * FROM usuarios WHERE email = :email AND deleted_at IS NULL',
            ['email' => $email]
        );
    }

    public function buscarPorId(int $id): ?Usuario
    {
        $fila = $this->db->first(
            'SELECT u.*, p.nombre AS pais_nombre FROM usuarios u
             LEFT JOIN paises p ON p.id = u.pais_id
             WHERE u.id = :id AND u.deleted_at IS NULL',
            ['id' => $id]
        );

        return $fila !== null ? Usuario::desdeFila($fila) : null;
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function crear(array $datos): int
    {
        return $this->db->insert('usuarios', $datos);
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function actualizarPerfil(int $id, array $datos): void
    {
        $datos['updated_at'] = date('Y-m-d H:i:s');
        $asignaciones = implode(', ', array_map(static fn (string $c): string => "{$c} = :{$c}", array_keys($datos)));

        $this->db->execute(
            "UPDATE usuarios SET {$asignaciones} WHERE id = :id",
            [...$datos, 'id' => $id]
        );
    }

    public function actualizarPassword(int $id, string $hashNuevo): void
    {
        $this->db->execute(
            'UPDATE usuarios SET password = :password, updated_at = :updated_at WHERE id = :id',
            ['password' => $hashNuevo, 'updated_at' => date('Y-m-d H:i:s'), 'id' => $id]
        );
    }

    public function actualizarUltimoLogin(int $id): void
    {
        $this->db->execute(
            'UPDATE usuarios SET ultimo_login_at = :ahora WHERE id = :id',
            ['ahora' => date('Y-m-d H:i:s'), 'id' => $id]
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarFilaPorId(int $id): ?array
    {
        return $this->db->first('SELECT * FROM usuarios WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);
    }

    public function contarTotal(): int
    {
        return (int) $this->db->scalar('SELECT COUNT(*) FROM usuarios WHERE deleted_at IS NULL');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarTodosAdmin(?string $busqueda = null, ?string $rol = null): array
    {
        $condiciones = ['u.deleted_at IS NULL'];
        $parametros = [];

        if ($busqueda !== null) {
            $condiciones[] = '(u.nombre LIKE :q OR u.apellido LIKE :q OR u.email LIKE :q OR u.username LIKE :q)';
            $parametros['q'] = '%' . $busqueda . '%';
        }

        if ($rol !== null) {
            $condiciones[] = 'u.rol = :rol';
            $parametros['rol'] = $rol;
        }

        $sql = 'SELECT u.*, p.nombre AS pais_nombre, p.codigo_iso2 AS pais_iso2 FROM usuarios u
                LEFT JOIN paises p ON p.id = u.pais_id
                WHERE ' . implode(' AND ', $condiciones) . '
                ORDER BY u.created_at DESC';

        return $this->db->select($sql, $parametros);
    }

    public function contarTodosAdmin(?string $rol = null): int
    {
        if ($rol !== null) {
            return (int) $this->db->scalar(
                'SELECT COUNT(*) FROM usuarios WHERE deleted_at IS NULL AND rol = :rol',
                ['rol' => $rol]
            );
        }

        return (int) $this->db->scalar('SELECT COUNT(*) FROM usuarios WHERE deleted_at IS NULL');
    }

    public function eliminar(int $id): void
    {
        $this->db->execute(
            'UPDATE usuarios SET deleted_at = :ahora WHERE id = :id',
            ['ahora' => date('Y-m-d H:i:s'), 'id' => $id]
        );
    }

    /**
     * @return array<int, array{pais: string, iso2: ?string, total: int}>
     */
    public function contarPorPais(int $limite = 6): array
    {
        // LIMIT no se parametriza: PDO con ATTR_EMULATE_PREPARES=false envía los
        // parámetros como string y MySQL rechaza un LIMIT no entero nativo. El
        // valor es un entero controlado internamente, nunca entrada del usuario.
        $filas = $this->db->select(
            "SELECT COALESCE(p.nombre, 'Sin país') AS pais, p.codigo_iso2 AS iso2, COUNT(*) AS total
             FROM usuarios u
             LEFT JOIN paises p ON p.id = u.pais_id
             WHERE u.deleted_at IS NULL
             GROUP BY pais, iso2
             ORDER BY total DESC, pais ASC
             LIMIT " . $limite
        );

        return array_map(
            static fn (array $fila): array => [
                'pais' => (string) $fila['pais'],
                'iso2' => isset($fila['iso2']) && $fila['iso2'] !== null ? (string) $fila['iso2'] : null,
                'total' => (int) $fila['total'],
            ],
            $filas
        );
    }
}
