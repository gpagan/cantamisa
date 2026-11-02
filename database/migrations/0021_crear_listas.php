<?php

declare(strict_types=1);

use CantaMisa\Core\Database;

return new class {
    public function arriba(Database $db): void
    {
        $db->execute(
            "CREATE TABLE listas (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                ulid CHAR(26) NOT NULL UNIQUE,
                titulo VARCHAR(200) NOT NULL,
                fecha_celebracion DATE NOT NULL,
                creado_por BIGINT UNSIGNED NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                CONSTRAINT fk_listas_creado_por FOREIGN KEY (creado_por) REFERENCES usuarios (id),
                KEY idx_listas_fecha (fecha_celebracion)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        // Sin columna de orden propia: el orden de los cantos dentro de la
        // misa se deriva del orden de sus momentos litúrgicos ya asignados
        // en /admin/cantos (§9.2 momentos_liturgicos.orden) — un canto no
        // necesita que el admin lo vuelva a ordenar a mano aquí.
        $db->execute(
            'CREATE TABLE lista_items (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                lista_id BIGINT UNSIGNED NOT NULL,
                canto_id BIGINT UNSIGNED NOT NULL,
                CONSTRAINT fk_lista_items_lista FOREIGN KEY (lista_id) REFERENCES listas (id) ON DELETE CASCADE,
                CONSTRAINT fk_lista_items_canto FOREIGN KEY (canto_id) REFERENCES cantos (id),
                UNIQUE KEY uq_lista_items (lista_id, canto_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    public function abajo(Database $db): void
    {
        $db->execute('DROP TABLE IF EXISTS lista_items');
        $db->execute('DROP TABLE IF EXISTS listas');
    }
};
