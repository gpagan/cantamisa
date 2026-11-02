<?php

declare(strict_types=1);

use CantaMisa\Core\Database;

return new class {
    public function arriba(Database $db): void
    {
        $db->execute(
            "CREATE TABLE canto_creditos (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                canto_id BIGINT UNSIGNED NOT NULL,
                autor_id BIGINT UNSIGNED NOT NULL,
                rol ENUM('letra','musica','arreglo','traduccion','adaptacion') NOT NULL,
                orden SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                CONSTRAINT fk_canto_creditos_canto FOREIGN KEY (canto_id) REFERENCES cantos (id) ON DELETE CASCADE,
                CONSTRAINT fk_canto_creditos_autor FOREIGN KEY (autor_id) REFERENCES autores (id),
                UNIQUE KEY uq_canto_creditos (canto_id, autor_id, rol)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    public function abajo(Database $db): void
    {
        $db->execute('DROP TABLE IF EXISTS canto_creditos');
    }
};
