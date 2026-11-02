<?php

declare(strict_types=1);

use CantaMisa\Core\Database;
use CantaMisa\Support\Slug;

return new class {
    /**
     * Catalogo base de tags tematicos. Se siembran para que el campo de tags del
     * formulario tenga sugerencias desde el primer dia; el administrador puede
     * crear los que falten escribiendolos.
     *
     * @var array<int, string>
     */
    private const TAGS = [
        'Aclamación',
        'Adoración',
        'Alegría',
        'Amor',
        'Anunciación',
        'Caridad',
        'Comunión',
        'Confesión',
        'Contemplación',
        'Creación',
        'Cuaresma',
        'Eucaristía',
        'Esperanza',
        'Fe',
        'Fiesta',
        'Humildad',
        'Luz',
        'María',
        'Misericordia',
        'Misión',
        'Nacimiento',
        'Oración',
        'Pascua',
        'Penitencia',
        'Perdón',
        'Piedad',
        'Resurrección',
        'Sacrificio',
        'Salvación',
        'Sentido',
        'Servicio',
        'Siguiente',
        'Solidaridad',
        'Unidad',
        'Vocación',
    ];

    public function ejecutar(Database $db): void
    {
        foreach (self::TAGS as $nombre) {
            $slug = Slug::generar($nombre);
            $existe = $db->scalar('SELECT id FROM tags WHERE slug = :slug', ['slug' => $slug]);

            if ($existe !== null) {
                continue;
            }

            $ahora = date('Y-m-d H:i:s');

            $db->insert('tags', [
                'nombre' => $nombre,
                'slug' => $slug,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]);
        }
    }
};
