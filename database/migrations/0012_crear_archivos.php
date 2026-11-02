<?php

declare(strict_types=1);

use CantaMisa\Core\Database;

return new class {
    public function arriba(Database $db): void
    {
        $db->execute(
            'CREATE TABLE archivos (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                ulid CHAR(26) NOT NULL UNIQUE,
                ruta VARCHAR(255) NOT NULL,
                mime VARCHAR(100) NOT NULL,
                bytes INT UNSIGNED NOT NULL,
                sha256 CHAR(64) NOT NULL,
                subido_por BIGINT UNSIGNED NULL,
                created_at DATETIME NOT NULL,
                CONSTRAINT fk_archivos_subido_por FOREIGN KEY (subido_por) REFERENCES usuarios (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    public function abajo(Database $db): void
    {
        $db->execute('DROP TABLE IF EXISTS archivos');
    }
};
