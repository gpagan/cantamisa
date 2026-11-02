<?php

declare(strict_types=1);

use CantaMisa\Core\Database;

/**
 * Tabla clave/valor genérica (§9.6 de CLAUDE.md) para ajustes sueltos de la
 * plataforma que no necesitan su propia tabla. El primer uso es el banner
 * "Estás en Tiempo Ordinario · Semana 26" del inicio — hoy fijo en
 * HomeController, aquí pasa a ser editable desde /admin/inicio.
 */
return new class {
    public function arriba(Database $db): void
    {
        $db->execute(
            "CREATE TABLE configuraciones (
                clave VARCHAR(100) NOT NULL PRIMARY KEY,
                valor TEXT NULL,
                updated_at DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    public function abajo(Database $db): void
    {
        $db->execute('DROP TABLE IF EXISTS configuraciones');
    }
};
