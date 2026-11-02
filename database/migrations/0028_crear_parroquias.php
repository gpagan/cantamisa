<?php

declare(strict_types=1);

use CantaMisa\Core\Database;

/**
 * Página pública por parroquia (CLAUDE.md §6: cada parroquia tendrá su
 * propia página con información práctica para los fieles). El slug es la
 * URL raíz (p. ej. cantamisa.com/cristo-resucitado), no un recurso anidado.
 */
return new class {
    public function arriba(Database $db): void
    {
        $db->execute(
            "CREATE TABLE parroquias (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                ulid CHAR(26) NOT NULL UNIQUE,
                nombre VARCHAR(150) NOT NULL,
                slug VARCHAR(100) NOT NULL UNIQUE,
                diocesis VARCHAR(150) NULL,
                pais_id BIGINT UNSIGNED NULL,
                direccion VARCHAR(255) NULL,
                telefono VARCHAR(50) NULL,
                email VARCHAR(180) NULL,
                sitio_web VARCHAR(255) NULL,
                portada VARCHAR(255) NULL,
                descripcion MEDIUMTEXT NULL,
                sacramentos MEDIUMTEXT NULL,
                actividades MEDIUMTEXT NULL,
                estado ENUM('borrador','publicado') NOT NULL DEFAULT 'borrador',
                creado_por BIGINT UNSIGNED NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                deleted_at DATETIME NULL,
                CONSTRAINT fk_parroquias_pais FOREIGN KEY (pais_id) REFERENCES paises (id),
                CONSTRAINT fk_parroquias_creado_por FOREIGN KEY (creado_por) REFERENCES usuarios (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    public function abajo(Database $db): void
    {
        $db->execute('DROP TABLE IF EXISTS parroquias');
    }
};
