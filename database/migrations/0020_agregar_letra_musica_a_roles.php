<?php

declare(strict_types=1);

use CantaMisa\Core\Database;

return new class {
    public function arriba(Database $db): void
    {
        $db->execute(
            "ALTER TABLE canto_creditos
             MODIFY COLUMN rol ENUM('letra','musica','letra_musica','arreglo','traduccion','adaptacion') NOT NULL"
        );
    }

    public function abajo(Database $db): void
    {
        $db->execute(
            "ALTER TABLE canto_creditos
             MODIFY COLUMN rol ENUM('letra','musica','arreglo','traduccion','adaptacion') NOT NULL"
        );
    }
};