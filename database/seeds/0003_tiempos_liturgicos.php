<?php

declare(strict_types=1);

use CantaMisa\Core\Database;
use CantaMisa\Support\Slug;

return new class {
    public function ejecutar(Database $db): void
    {
        $tiempos = [
            ['Adviento', 'morado'],
            ['Navidad', 'blanco'],
            ['Tiempo Ordinario', 'verde'],
            ['Cuaresma', 'morado'],
            ['Triduo Pascual', 'rojo'],
            ['Pascua', 'blanco'],
        ];

        foreach ($tiempos as $orden => [$nombre, $color]) {
            $slug = Slug::generar($nombre);
            $existe = $db->scalar('SELECT id FROM tiempos_liturgicos WHERE slug = :slug', ['slug' => $slug]);

            if ($existe !== null) {
                continue;
            }

            $db->insert('tiempos_liturgicos', [
                'nombre' => $nombre,
                'slug' => $slug,
                'color' => $color,
                'orden' => $orden + 1,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }
};
