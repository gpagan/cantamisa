<?php

declare(strict_types=1);

use CantaMisa\Core\Database;
use CantaMisa\Support\Slug;

/**
 * Categorías base del blog / "Escuela de música litúrgica" (§6.9 de
 * CLAUDE.md): cubren los tipos de contenido que ya aparecían como ejemplo en
 * el landing (Formación, Magisterio, Ministerios) más los que les faltaban
 * para no quedarse cortos — liturgia, autores y novedades de la plataforma.
 */
return new class {
    /**
     * @var array<int, string>
     */
    private const CATEGORIAS = [
        'Formación',
        'Liturgia',
        'Magisterio',
        'Ministerios',
        'Autores',
        'Noticias',
    ];

    public function ejecutar(Database $db): void
    {
        foreach (self::CATEGORIAS as $orden => $nombre) {
            $slug = Slug::generar($nombre);
            $existe = $db->scalar('SELECT id FROM categorias_blog WHERE slug = :slug', ['slug' => $slug]);

            if ($existe !== null) {
                continue;
            }

            $ahora = date('Y-m-d H:i:s');

            $db->insert('categorias_blog', [
                'nombre' => $nombre,
                'slug' => $slug,
                'orden' => $orden + 1,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]);
        }
    }
};
