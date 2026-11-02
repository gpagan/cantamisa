<?php

declare(strict_types=1);

use CantaMisa\Core\Database;

/**
 * Imagen de portada del artículo (igual que autores.foto): guarda el ulid
 * del archivo en `archivos`, servido por /media/{ulid}.
 */
return new class {
    public function arriba(Database $db): void
    {
        $db->execute('ALTER TABLE articulos ADD COLUMN portada VARCHAR(255) NULL AFTER resumen');
    }

    public function abajo(Database $db): void
    {
        $db->execute('ALTER TABLE articulos DROP COLUMN portada');
    }
};
