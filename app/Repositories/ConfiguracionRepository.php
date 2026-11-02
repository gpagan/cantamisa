<?php

declare(strict_types=1);

namespace CantaMisa\Repositories;

use CantaMisa\Core\Database;

final class ConfiguracionRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    public function obtener(string $clave): ?string
    {
        $fila = $this->db->first('SELECT valor FROM configuraciones WHERE clave = :clave', ['clave' => $clave]);

        return $fila['valor'] ?? null;
    }

    public function guardar(string $clave, ?string $valor): void
    {
        $this->db->execute(
            'INSERT INTO configuraciones (clave, valor, updated_at) VALUES (:clave, :valor, :ahora)
             ON DUPLICATE KEY UPDATE valor = :valor2, updated_at = :ahora2',
            ['clave' => $clave, 'valor' => $valor, 'ahora' => date('Y-m-d H:i:s'), 'valor2' => $valor, 'ahora2' => date('Y-m-d H:i:s')]
        );
    }
}
