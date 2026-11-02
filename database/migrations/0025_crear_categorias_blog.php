<?php

declare(strict_types=1);

use CantaMisa\Core\Database;
use CantaMisa\Support\Slug;

/**
 * Catálogo de categorías del blog (hasta ahora `articulos.categoria` era
 * texto libre — "Formación", "Magisterio", "Ministerios"… tecleado cada vez,
 * sin evitar duplicados como "formación" / "Formación "). Pasa a ser un
 * catálogo administrable, igual que momentos_liturgicos: una por artículo
 * (categoria_id), no muchas-a-muchas como los tags.
 */
return new class {
    public function arriba(Database $db): void
    {
        $db->execute(
            "CREATE TABLE categorias_blog (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(100) NOT NULL,
                slug VARCHAR(100) NOT NULL UNIQUE,
                orden SMALLINT UNSIGNED NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $db->execute('ALTER TABLE articulos ADD COLUMN categoria_id BIGINT UNSIGNED NULL AFTER categoria');

        // Las categorías que ya existan como texto libre se vuelven filas del
        // catálogo (una por nombre distinto, sin duplicar), y cada artículo
        // queda enlazado a la suya — nada se pierde al migrar.
        $categorias = $db->select('SELECT DISTINCT categoria FROM articulos WHERE categoria IS NOT NULL');
        $orden = 1;

        foreach ($categorias as $fila) {
            $nombre = trim((string) $fila['categoria']);

            if ($nombre === '') {
                continue;
            }

            $slug = Slug::generar($nombre);
            $slug = $slug !== '' ? $slug : 'categoria-' . $orden;
            $ahora = date('Y-m-d H:i:s');

            $id = $db->insert('categorias_blog', [
                'nombre' => $nombre,
                'slug' => $slug,
                'orden' => $orden,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]);

            $db->execute(
                'UPDATE articulos SET categoria_id = :id WHERE categoria = :nombre',
                ['id' => $id, 'nombre' => $nombre]
            );

            $orden++;
        }

        $db->execute(
            'ALTER TABLE articulos
             ADD CONSTRAINT fk_articulos_categoria FOREIGN KEY (categoria_id) REFERENCES categorias_blog (id)'
        );
        $db->execute('ALTER TABLE articulos DROP COLUMN categoria');
    }

    public function abajo(Database $db): void
    {
        $db->execute('ALTER TABLE articulos ADD COLUMN categoria VARCHAR(100) NULL');
        $db->execute(
            'UPDATE articulos a JOIN categorias_blog c ON c.id = a.categoria_id SET a.categoria = c.nombre'
        );
        $db->execute('ALTER TABLE articulos DROP FOREIGN KEY fk_articulos_categoria');
        $db->execute('ALTER TABLE articulos DROP COLUMN categoria_id');
        $db->execute('DROP TABLE IF EXISTS categorias_blog');
    }
};
