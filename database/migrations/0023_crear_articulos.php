<?php

declare(strict_types=1);

use CantaMisa\Core\Database;

/**
 * Blog / formación — "Escuela de música litúrgica" (§6.9 y §9.6 de
 * CLAUDE.md): artículos y tutoriales. El contenido se guarda tal como lo
 * entrega el editor de texto enriquecido (igual que `autores.bio`) y se
 * sanea con SanitizadorHtml al mostrarlo, no al guardarlo.
 */
return new class {
    public function arriba(Database $db): void
    {
        $db->execute(
            "CREATE TABLE articulos (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                ulid CHAR(26) NOT NULL UNIQUE,
                titulo VARCHAR(200) NOT NULL,
                slug VARCHAR(220) NOT NULL UNIQUE,
                categoria VARCHAR(100) NOT NULL,
                resumen VARCHAR(300) NULL,
                contenido MEDIUMTEXT NULL,
                estado ENUM('borrador','publicado') NOT NULL DEFAULT 'borrador',
                publicado_at DATETIME NULL,
                creado_por BIGINT UNSIGNED NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                deleted_at DATETIME NULL,
                CONSTRAINT fk_articulos_creado_por FOREIGN KEY (creado_por) REFERENCES usuarios (id),
                FULLTEXT KEY ft_articulos_titulo (titulo, resumen)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    public function abajo(Database $db): void
    {
        $db->execute('DROP TABLE IF EXISTS articulos');
    }
};
