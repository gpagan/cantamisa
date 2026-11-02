<?php

declare(strict_types=1);

use CantaMisa\Core\Database;

return new class {
    public function arriba(Database $db): void
    {
        $db->execute(
            'CREATE TABLE lecturas_referencias (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                fecha DATE NOT NULL,
                pais_id BIGINT UNSIGNED NULL,
                tipo ENUM(\'primera\', \'salmo\', \'segunda\', \'aclamacion\', \'evangelio\') NOT NULL,
                cita VARCHAR(255) NOT NULL,
                resumen VARCHAR(255) NULL,
                tags JSON NULL,
                url_fuente VARCHAR(255) NULL,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                UNIQUE KEY uk_lecturas_referencias_fecha_tipo (fecha, tipo),
                CONSTRAINT fk_lecturas_referencias_pais FOREIGN KEY (pais_id) REFERENCES paises (id) ON DELETE SET NULL,
                INDEX idx_lecturas_referencias_fecha (fecha)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    public function abajo(Database $db): void
    {
        $db->execute('DROP TABLE IF EXISTS lecturas_referencias');
    }
};
