<?php

declare(strict_types=1);

use CantaMisa\Core\Database;

/**
 * Galería de fotos de la parroquia. Guarda el ulid del archivo en
 * `archivos` (igual que articulos.portada), no un FK.
 */
return new class {
    public function arriba(Database $db): void
    {
        $db->execute(
            "CREATE TABLE parroquia_imagenes (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                parroquia_id BIGINT UNSIGNED NOT NULL,
                archivo VARCHAR(255) NOT NULL,
                orden INT UNSIGNED NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                CONSTRAINT fk_parroquia_imagenes_parroquia FOREIGN KEY (parroquia_id) REFERENCES parroquias (id) ON DELETE CASCADE,
                INDEX idx_parroquia_imagenes_parroquia (parroquia_id, orden)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    public function abajo(Database $db): void
    {
        $db->execute('DROP TABLE IF EXISTS parroquia_imagenes');
    }
};
