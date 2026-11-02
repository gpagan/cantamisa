<?php

declare(strict_types=1);

use CantaMisa\Core\Database;

return new class {
    public function arriba(Database $db): void
    {
        $db->execute('ALTER TABLE lecturas_referencias ADD COLUMN texto LONGTEXT NULL AFTER resumen');
    }

    public function abajo(Database $db): void
    {
        $db->execute('ALTER TABLE lecturas_referencias DROP COLUMN texto');
    }
};
