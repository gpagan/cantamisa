<?php

declare(strict_types=1);

use CantaMisa\Core\Database;

return new class {
    public function arriba(Database $db): void
    {
        $db->execute(
            "CREATE TABLE usuarios (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                ulid CHAR(26) NOT NULL UNIQUE,
                nombre VARCHAR(100) NOT NULL,
                apellido VARCHAR(100) NOT NULL DEFAULT '',
                username VARCHAR(50) NOT NULL UNIQUE,
                email VARCHAR(180) NOT NULL UNIQUE,
                email_verificado_at DATETIME NULL,
                password VARCHAR(255) NOT NULL,
                rol ENUM('visitante','miembro','pro','ministerio','revisor','editor','admin') NOT NULL DEFAULT 'visitante',
                plan ENUM('gratis','pro','ministerio') NOT NULL DEFAULT 'gratis',
                pais_id BIGINT UNSIGNED NULL,
                parroquia VARCHAR(150) NULL,
                diocesis VARCHAR(150) NULL,
                zona_horaria VARCHAR(50) NOT NULL DEFAULT 'America/Tegucigalpa',
                avatar VARCHAR(255) NULL,
                bio TEXT NULL,
                es_perfil_publico TINYINT(1) NOT NULL DEFAULT 0,
                preferencias JSON NULL,
                intentos_fallidos SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                bloqueado_hasta DATETIME NULL,
                ultimo_login_at DATETIME NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                deleted_at DATETIME NULL,
                CONSTRAINT fk_usuarios_pais FOREIGN KEY (pais_id) REFERENCES paises (id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    public function abajo(Database $db): void
    {
        $db->execute('DROP TABLE IF EXISTS usuarios');
    }
};
