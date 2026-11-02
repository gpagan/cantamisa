<?php

declare(strict_types=1);

use CantaMisa\Core\Database;

return new class {
    public function arriba(Database $db): void
    {
        // Antes el YouTube/Spotify de un canto era uno solo para todo el
        // canto. Con la versión cover (§CLAUDE.md 6.1, "Versión Oficial del
        // Autor" vs. arreglos de la comunidad) cada versión puede tener su
        // propio enlace — NULL sigue significando "aplica al canto entero",
        // que es el caso de la partitura en PDF.
        $db->execute(
            'ALTER TABLE canto_medios
                ADD COLUMN version_id BIGINT UNSIGNED NULL AFTER canto_id,
                ADD CONSTRAINT fk_canto_medios_version FOREIGN KEY (version_id) REFERENCES canto_versiones (id) ON DELETE CASCADE'
        );
    }

    public function abajo(Database $db): void
    {
        $db->execute('ALTER TABLE canto_medios DROP FOREIGN KEY fk_canto_medios_version, DROP COLUMN version_id');
    }
};
