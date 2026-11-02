<?php

declare(strict_types=1);

use CantaMisa\Core\Database;

/**
 * Referencia al registro original del sistema heredado.
 *
 * La importación desde `lecantare_db` tiene que poder repetirse sin duplicar
 * cantos. El título no sirve como identificador —hay decenas de «Cordero de
 * Dios» distintos—, así que se guarda el uuid de la fila de origen con un
 * prefijo (`lecantare:<uuid>`). La columna es única para que una segunda
 * ejecución encuentre el canto ya importado y lo omita.
 */
return new class {
    public function arriba(Database $db): void
    {
        $db->execute(
            "ALTER TABLE cantos
                ADD COLUMN referencia_externa VARCHAR(100) NULL AFTER slug,
                ADD UNIQUE KEY uq_cantos_referencia_externa (referencia_externa)"
        );
    }

    public function abajo(Database $db): void
    {
        $db->execute('ALTER TABLE cantos DROP INDEX uq_cantos_referencia_externa');
        $db->execute('ALTER TABLE cantos DROP COLUMN referencia_externa');
    }
};
