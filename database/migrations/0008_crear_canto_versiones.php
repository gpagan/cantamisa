<?php

declare(strict_types=1);

use CantaMisa\Core\Database;

return new class {
    public function arriba(Database $db): void
    {
        $db->execute(
            "CREATE TABLE canto_versiones (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                ulid CHAR(26) NOT NULL UNIQUE,
                canto_id BIGINT UNSIGNED NOT NULL,
                tipo ENUM('oficial','arreglo') NOT NULL DEFAULT 'oficial',
                nombre VARCHAR(150) NULL,
                contenido_chordpro MEDIUMTEXT NOT NULL,
                letra_indexada MEDIUMTEXT NULL,
                tono VARCHAR(10) NULL,
                capo TINYINT UNSIGNED NULL,
                bpm SMALLINT UNSIGNED NULL,
                compas VARCHAR(10) NULL,
                dificultad ENUM('facil','intermedio','avanzado') NULL,
                licencia ENUM('todos_derechos_con_permiso','uso_liturgico_libre','cc_by_nc_nd','cc_by_sa','dominio_publico') NOT NULL DEFAULT 'todos_derechos_con_permiso',
                permiso_origen VARCHAR(255) NULL,
                permiso_fecha DATE NULL,
                estado ENUM('borrador','en_revision','publicado','rechazado','archivado') NOT NULL DEFAULT 'borrador',
                es_verificada TINYINT(1) NOT NULL DEFAULT 0,
                creado_por BIGINT UNSIGNED NULL,
                revisado_por BIGINT UNSIGNED NULL,
                revisado_at DATETIME NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                deleted_at DATETIME NULL,
                CONSTRAINT fk_canto_versiones_canto FOREIGN KEY (canto_id) REFERENCES cantos (id) ON DELETE CASCADE,
                CONSTRAINT fk_canto_versiones_creado_por FOREIGN KEY (creado_por) REFERENCES usuarios (id),
                CONSTRAINT fk_canto_versiones_revisado_por FOREIGN KEY (revisado_por) REFERENCES usuarios (id),
                FULLTEXT KEY ft_canto_versiones_letra (letra_indexada)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $db->execute(
            'ALTER TABLE cantos
             ADD CONSTRAINT fk_cantos_version_principal FOREIGN KEY (version_principal_id) REFERENCES canto_versiones (id)'
        );
    }

    public function abajo(Database $db): void
    {
        $db->execute('ALTER TABLE cantos DROP FOREIGN KEY fk_cantos_version_principal');
        $db->execute('DROP TABLE IF EXISTS canto_versiones');
    }
};
