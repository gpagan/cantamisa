<?php

declare(strict_types=1);

use CantaMisa\Core\Database;

return new class {
    public function arriba(Database $db): void
    {
        $db->execute(
            'CREATE TABLE tags (
                id BIGINT UNSIGNED AUTO_INCREMENT,
                nombre VARCHAR(60) NOT NULL,
                slug VARCHAR(60) NOT NULL,
                creado_por BIGINT UNSIGNED NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                PRIMARY KEY (id),
                UNIQUE KEY uq_tags_slug (slug),
                CONSTRAINT fk_tags_usuario FOREIGN KEY (creado_por) REFERENCES usuarios (id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );

        $db->execute(
            'CREATE TABLE canto_tags (
                canto_id BIGINT UNSIGNED NOT NULL,
                tag_id BIGINT UNSIGNED NOT NULL,
                PRIMARY KEY (canto_id, tag_id),
                INDEX idx_canto_tags_tag (tag_id),
                CONSTRAINT fk_canto_tags_canto FOREIGN KEY (canto_id) REFERENCES cantos (id) ON DELETE CASCADE,
                CONSTRAINT fk_canto_tags_tag FOREIGN KEY (tag_id) REFERENCES tags (id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    public function abajo(Database $db): void
    {
        $db->execute('DROP TABLE IF EXISTS canto_tags');
        $db->execute('DROP TABLE IF EXISTS tags');
    }
};
