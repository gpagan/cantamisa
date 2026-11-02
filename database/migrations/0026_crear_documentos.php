<?php

declare(strict_types=1);

use CantaMisa\Core\Database;

/**
 * Documentos de la Iglesia (§6.9 de CLAUDE.md): PDF, Word, Excel o
 * PowerPoint que el admin sube desde el panel y que se muestran en la
 * sección "Documentos de la Iglesia" del inicio y en /documentos. Guarda el
 * ulid del archivo en `archivos` (igual que articulos.portada), no un FK.
 */
return new class {
    public function arriba(Database $db): void
    {
        $db->execute(
            "CREATE TABLE documentos (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                ulid CHAR(26) NOT NULL UNIQUE,
                titulo VARCHAR(200) NOT NULL,
                descripcion VARCHAR(500) NULL,
                archivo VARCHAR(255) NOT NULL,
                creado_por BIGINT UNSIGNED NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                deleted_at DATETIME NULL,
                CONSTRAINT fk_documentos_creado_por FOREIGN KEY (creado_por) REFERENCES usuarios (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    public function abajo(Database $db): void
    {
        $db->execute('DROP TABLE IF EXISTS documentos');
    }
};
