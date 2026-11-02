<?php

declare(strict_types=1);

namespace CantaMisa\Core;

use PDO;

final class Database
{
    private PDO $pdo;

    public function __construct(string $host, int $puerto, string $nombreBd, string $usuario, string $clave)
    {
        $dsn = "mysql:host={$host};port={$puerto};dbname={$nombreBd};charset=utf8mb4";

        $this->pdo = new PDO($dsn, $usuario, $clave, [
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }

    /**
     * @param array<string, mixed> $params
     * @return array<int, array<string, mixed>>
     */
    public function select(string $sql, array $params = []): array
    {
        $consulta = $this->pdo->prepare($sql);
        $consulta->execute($params);

        return $consulta->fetchAll();
    }

    /**
     * @param array<string, mixed> $params
     * @return array<string, mixed>|null
     */
    public function first(string $sql, array $params = []): ?array
    {
        $consulta = $this->pdo->prepare($sql);
        $consulta->execute($params);
        $fila = $consulta->fetch();

        return $fila === false ? null : $fila;
    }

    /**
     * @param array<string, mixed> $params
     */
    public function scalar(string $sql, array $params = []): mixed
    {
        $consulta = $this->pdo->prepare($sql);
        $consulta->execute($params);

        $valor = $consulta->fetchColumn();

        return $valor === false ? null : $valor;
    }

    /**
     * @param array<string, mixed> $params
     */
    public function execute(string $sql, array $params = []): int
    {
        $consulta = $this->pdo->prepare($sql);
        $consulta->execute($params);

        return $consulta->rowCount();
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function insert(string $tabla, array $datos): int
    {
        $columnas = array_keys($datos);
        $marcadores = array_map(static fn (string $columna): string => ":{$columna}", $columnas);

        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)',
            $tabla,
            implode(', ', $columnas),
            implode(', ', $marcadores)
        );

        $this->execute($sql, $datos);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Una transacción dentro de otra se integra en la de fuera: la de fuera es
     * la que decide si se confirma o se deshace. Sin esto, un service que abre
     * su propia transacción y otro que ya la abrió fallaría con «There is
     * already an active transaction».
     */
    public function transaction(callable $callback): mixed
    {
        if ($this->pdo->inTransaction()) {
            return $callback($this);
        }

        $this->pdo->beginTransaction();

        try {
            $resultado = $callback($this);
            $this->pdo->commit();

            return $resultado;
        } catch (\Throwable $error) {
            $this->pdo->rollBack();

            throw $error;
        }
    }
}
