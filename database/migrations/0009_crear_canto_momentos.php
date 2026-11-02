<?php

declare(strict_types=1);

use CantaMisa\Core\Database;

return new class {
    public function arriba(Database $db): void
    {
        $db->execute(
            'CREATE TABLE canto_momentos (
                canto_id BIGINT UNSIGNED NOT NULL,
                momento_id BIGINT UNSIGNED NOT NULL,
                PRIMARY KEY (canto_id, momento_id),
                CONSTRAINT fk_canto_momentos_canto FOREIGN KEY (canto_id) REFERENCES cantos (id) ON DELETE CASCADE,
                CONSTRAINT fk_canto_momentos_momento FOREIGN KEY (momento_id) REFERENCES momentos_liturgicos (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    public function abajo(Database $db): void
    {
        $db->execute('DROP TABLE IF EXISTS canto_momentos');
    }
};
