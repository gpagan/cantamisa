<?php

declare(strict_types=1);

use CantaMisa\Core\Database;

return new class {
    public function arriba(Database $db): void
    {
        $db->execute(
            'CREATE TABLE autores (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                ulid CHAR(26) NOT NULL UNIQUE,
                nombre VARCHAR(150) NOT NULL,
                slug VARCHAR(150) NOT NULL UNIQUE,
                usuario_id BIGINT UNSIGNED NULL,
                es_verificado TINYINT(1) NOT NULL DEFAULT 0,
                bio TEXT NULL,
                foto VARCHAR(255) NULL,
                pais_id BIGINT UNSIGNED NULL,
                sitio_web VARCHAR(255) NULL,
                enlace_donacion VARCHAR(255) NULL,
                enlaces JSON NULL,
                es_publico TINYINT(1) NOT NULL DEFAULT 1,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                deleted_at DATETIME NULL,
                CONSTRAINT fk_autores_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id),
                CONSTRAINT fk_autores_pais FOREIGN KEY (pais_id) REFERENCES paises (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    public function abajo(Database $db): void
    {
        $db->execute('DROP TABLE IF EXISTS autores');
    }
};
