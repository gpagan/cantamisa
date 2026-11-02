<?php

declare(strict_types=1);

use CantaMisa\Core\Database;

/**
 * "Cancionero": cualquier usuario puede armar su propia lista de cantos y
 * compartirla (WhatsApp, enlace, QR) — reutiliza `listas`/`lista_items`
 * (hasta ahora solo para las "misas sugeridas" que arma el admin) en vez de
 * duplicar esa tabla y toda la lógica de PDF/visor que ya tienen. `tipo`
 * distingue quién la creó y con qué fin; `descripcion` es propia del
 * cancionero (el admin no la usa). `deleted_at` para poder borrar sin
 * romper el historial de "ya se cantó antes" (ListaRepository::usosPasadosPorCanto).
 */
return new class {
    public function arriba(Database $db): void
    {
        $db->execute("ALTER TABLE listas ADD COLUMN descripcion TEXT NULL AFTER titulo");
        $db->execute("ALTER TABLE listas ADD COLUMN tipo ENUM('sugerida','personal') NOT NULL DEFAULT 'sugerida' AFTER descripcion");
        $db->execute("ALTER TABLE listas ADD COLUMN deleted_at DATETIME NULL AFTER updated_at");
    }

    public function abajo(Database $db): void
    {
        $db->execute('ALTER TABLE listas DROP COLUMN deleted_at');
        $db->execute('ALTER TABLE listas DROP COLUMN tipo');
        $db->execute('ALTER TABLE listas DROP COLUMN descripcion');
    }
};
