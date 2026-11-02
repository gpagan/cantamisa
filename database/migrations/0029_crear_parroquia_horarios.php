<?php

declare(strict_types=1);

use CantaMisa\Core\Database;

/**
 * Horarios de misa y otras celebraciones por parroquia — la única parte de
 * la página que de verdad es tabular (día + hora); el resto (sacramentos,
 * actividades) es texto libre en `parroquias`.
 */
return new class {
    public function arriba(Database $db): void
    {
        $db->execute(
            "CREATE TABLE parroquia_horarios (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                parroquia_id BIGINT UNSIGNED NOT NULL,
                dia_semana TINYINT UNSIGNED NOT NULL COMMENT '1=lunes … 7=domingo (ISO-8601)',
                hora TIME NOT NULL,
                tipo VARCHAR(100) NOT NULL,
                notas VARCHAR(255) NULL,
                orden INT UNSIGNED NOT NULL DEFAULT 0,
                CONSTRAINT fk_parroquia_horarios_parroquia FOREIGN KEY (parroquia_id) REFERENCES parroquias (id) ON DELETE CASCADE,
                INDEX idx_parroquia_horarios_parroquia (parroquia_id, dia_semana, hora)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    public function abajo(Database $db): void
    {
        $db->execute('DROP TABLE IF EXISTS parroquia_horarios');
    }
};
