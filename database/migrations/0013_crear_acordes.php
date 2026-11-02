<?php

declare(strict_types=1);

use CantaMisa\Core\Database;

return new class {
    public function arriba(Database $db): void
    {
        $db->execute(
            "CREATE TABLE acordes (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                ulid CHAR(26) NOT NULL UNIQUE,
                nombre_canonico VARCHAR(10) NOT NULL UNIQUE,
                calidad VARCHAR(50) NOT NULL,
                notas VARCHAR(150) NOT NULL,
                formula VARCHAR(50) NOT NULL,
                teoria_musical TEXT NULL,
                frets JSON NOT NULL,
                traste_base TINYINT UNSIGNED NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    public function abajo(Database $db): void
    {
        $db->execute('DROP TABLE IF EXISTS acordes');
    }
};
