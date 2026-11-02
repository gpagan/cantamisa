<?php

declare(strict_types=1);

use CantaMisa\Core\Database;

return new class {
    public function arriba(Database $db): void
    {
        $db->execute(
            "CREATE TABLE canto_medios (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                canto_id BIGINT UNSIGNED NOT NULL,
                tipo ENUM('youtube','spotify','partitura_pdf') NOT NULL,
                url VARCHAR(255) NULL,
                portada_url VARCHAR(255) NULL,
                orden SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                CONSTRAINT fk_canto_medios_canto FOREIGN KEY (canto_id) REFERENCES cantos (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    public function abajo(Database $db): void
    {
        $db->execute('DROP TABLE IF EXISTS canto_medios');
    }
};
