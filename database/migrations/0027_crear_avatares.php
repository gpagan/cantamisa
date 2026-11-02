<?php

declare(strict_types=1);

use CantaMisa\Core\Database;

/**
 * Galería de avatares predeterminados (§6.7 de CLAUDE.md): el admin la
 * carga desde /admin/avatares y los usuarios eligen uno para su perfil en
 * /perfil. Guarda el ulid del archivo en `archivos` (igual que
 * usuarios.avatar), no un FK.
 */
return new class {
    public function arriba(Database $db): void
    {
        $db->execute(
            "CREATE TABLE avatares (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                ulid CHAR(26) NOT NULL UNIQUE,
                archivo VARCHAR(255) NOT NULL,
                creado_por BIGINT UNSIGNED NULL,
                created_at DATETIME NOT NULL,
                deleted_at DATETIME NULL,
                CONSTRAINT fk_avatares_creado_por FOREIGN KEY (creado_por) REFERENCES usuarios (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    public function abajo(Database $db): void
    {
        $db->execute('DROP TABLE IF EXISTS avatares');
    }
};
