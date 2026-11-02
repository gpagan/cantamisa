<?php

declare(strict_types=1);

use CantaMisa\Core\Database;

return new class {
    public function arriba(Database $db): void
    {
        $db->execute(
            "CREATE TABLE cantos (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                ulid CHAR(26) NOT NULL UNIQUE,
                titulo VARCHAR(200) NOT NULL,
                slug VARCHAR(220) NOT NULL UNIQUE,
                titulo_alternativo VARCHAR(200) NULL,
                primera_linea VARCHAR(255) NULL,
                idioma VARCHAR(10) NOT NULL DEFAULT 'es',
                texto_liturgico ENUM('fiel','parafrasis','no_aplica') NOT NULL DEFAULT 'no_aplica',
                nota_liturgica TEXT NULL,
                cita_biblica VARCHAR(255) NULL,
                estado ENUM('borrador','en_revision','publicado','rechazado','archivado') NOT NULL DEFAULT 'borrador',
                motivo_estado TEXT NULL,
                version_principal_id BIGINT UNSIGNED NULL,
                total_vistas INT UNSIGNED NOT NULL DEFAULT 0,
                total_favoritos INT UNSIGNED NOT NULL DEFAULT 0,
                total_me_gusta INT UNSIGNED NOT NULL DEFAULT 0,
                total_en_listas INT UNSIGNED NOT NULL DEFAULT 0,
                creado_por BIGINT UNSIGNED NULL,
                actualizado_por BIGINT UNSIGNED NULL,
                publicado_at DATETIME NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                deleted_at DATETIME NULL,
                CONSTRAINT fk_cantos_creado_por FOREIGN KEY (creado_por) REFERENCES usuarios (id),
                CONSTRAINT fk_cantos_actualizado_por FOREIGN KEY (actualizado_por) REFERENCES usuarios (id),
                FULLTEXT KEY ft_cantos_titulo (titulo, primera_linea)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    public function abajo(Database $db): void
    {
        $db->execute('DROP TABLE IF EXISTS cantos');
    }
};
