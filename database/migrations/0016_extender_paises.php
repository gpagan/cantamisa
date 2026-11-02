<?php

declare(strict_types=1);

use CantaMisa\Core\Database;

return new class {
    public function arriba(Database $db): void
    {
        $db->execute('ALTER TABLE paises
            ADD COLUMN codigo_iso3 CHAR(3) NULL AFTER codigo_iso2,
            ADD COLUMN nombre_en VARCHAR(100) NULL AFTER nombre,
            ADD COLUMN slug VARCHAR(120) NULL AFTER nombre_en,
            ADD COLUMN continente VARCHAR(30) NULL AFTER slug,
            ADD COLUMN bandera CHAR(26) NULL AFTER continente,
            ADD COLUMN es_activo TINYINT(1) NOT NULL DEFAULT 1 AFTER bandera,
            ADD COLUMN orden SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER es_activo');

        // Relleno de lo que se puede derivar de lo que ya existe, para que los
        // 21 países del seed 0001 queden utilizables aunque no se vuelva a sembrar.
        $db->execute("UPDATE paises SET es_activo = 1 WHERE es_activo IS NULL OR es_activo = 0");
        $db->execute("UPDATE paises SET nombre_en = UPPER(nombre) WHERE nombre_en IS NULL OR nombre_en = ''");

        $db->execute('CREATE UNIQUE INDEX idx_paises_slug ON paises (slug)');
        $db->execute('CREATE INDEX idx_paises_continente ON paises (continente, orden, nombre)');
        $db->execute('CREATE INDEX idx_paises_activo ON paises (es_activo, nombre)');
    }

    public function abajo(Database $db): void
    {
        $db->execute('ALTER TABLE paises
            DROP INDEX idx_paises_activo,
            DROP INDEX idx_paises_continente,
            DROP INDEX idx_paises_slug,
            DROP COLUMN orden,
            DROP COLUMN es_activo,
            DROP COLUMN bandera,
            DROP COLUMN continente,
            DROP COLUMN slug,
            DROP COLUMN nombre_en,
            DROP COLUMN codigo_iso3');
    }
};
