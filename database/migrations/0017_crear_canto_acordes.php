<?php

declare(strict_types=1);

use CantaMisa\Core\Database;

return new class {
    public function arriba(Database $db): void
    {
        // Elección de acordes "relacionados" de cada canto: qué diagramas se
        // muestran en el visor. `nombre` es la grafía tal cual aparece entre
        // corchetes en la letra ("Bb", "Emin") y `acorde_id` apunta al acorde
        // canónico de la tabla `acordes` cuyo diagrama se dibuja; puede ir
        // NULL cuando el catálogo todavía no conoce esa grafía.
        //
        // El nombre va holgado porque lo escribe la gente al pegar el texto, y
        // va en la clave primaria junto a canto_id para que no haya dos filas
        // del mismo canto con el mismo acorde. La colación no distingue
        // mayúsculas, así que "Em" y "em" son el mismo acorde.
        $db->execute(
            "CREATE TABLE canto_acordes (
                canto_id BIGINT UNSIGNED NOT NULL,
                nombre VARCHAR(32) NOT NULL,
                acorde_id BIGINT UNSIGNED NULL,
                PRIMARY KEY (canto_id, nombre),
                CONSTRAINT fk_canto_acordes_canto FOREIGN KEY (canto_id) REFERENCES cantos (id) ON DELETE CASCADE,
                CONSTRAINT fk_canto_acordes_acorde FOREIGN KEY (acorde_id) REFERENCES acordes (id) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    public function abajo(Database $db): void
    {
        $db->execute('DROP TABLE IF EXISTS canto_acordes');
    }
};
