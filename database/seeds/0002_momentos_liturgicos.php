<?php

declare(strict_types=1);

use CantaMisa\Core\Database;
use CantaMisa\Support\Slug;

/**
 * Las descripciones son un resumen propio (no una cita textual) apoyado en
 * la Instrucción General del Misal Romano (IGMR, nn. 47-48, 61-63, 79c, 83,
 * 86-88) y Sacrosanctum Concilium — la guía litúrgica por momento de §6.4.
 */
return new class {
    public function ejecutar(Database $db): void
    {
        $momentos = [
            ['Entrada', false, 'Acompaña la procesión de entrada: abre la celebración, une a la asamblea que se reúne e introduce en el misterio del tiempo litúrgico o de la fiesta que se celebra (IGMR 47-48).'],
            ['Acto penitencial', true, 'La asamblea reconoce su pecado ante Dios y le suplica misericordia — «Señor, ten piedad» — antes de escuchar su Palabra. No es un simple estribillo: es una súplica confiada.'],
            ['Gloria', true, 'Himno antiquísimo con el que la Iglesia, reunida en el Espíritu Santo, glorifica a Dios Padre y al Cordero y le suplica. Se canta los domingos fuera de Adviento y Cuaresma, y en solemnidades y fiestas (IGMR 53).'],
            ['Salmo', false, 'El salmo responsorial es parte integral de la Liturgia de la Palabra, de gran importancia litúrgica y pastoral: ayuda a meditar lo que Dios acaba de decir. Conviene cantar al menos la respuesta del pueblo (IGMR 61).'],
            ['Aclamación', false, 'Antes del Evangelio la asamblea acoge y saluda cantando al Señor que va a hablarle, profesando su fe en ese mismo canto. Fuera de Cuaresma se usa el Aleluya (IGMR 62-63).'],
            ['Ofertorio', false, 'Acompaña la procesión de los dones y la preparación del altar — no describe el gesto, sino que lo sostiene con canto mientras el pan y el vino quedan dispuestos.'],
            ['Santo', true, 'Aclamación con la que toda la asamblea se une a los coros del cielo para proclamar la santidad de Dios, al concluir el Prefacio y dar paso al centro de la Plegaria Eucarística.'],
            ['Aclamación memorial', true, 'Después de la consagración el pueblo proclama el misterio de la fe: la Iglesia hace memoria de la pasión, la resurrección y la ascensión de Cristo, y espera su vuelta (anamnesis).'],
            ['Cordero', true, 'Acompaña la fracción del pan y puede repetirse las veces que haga falta; solo en la última invocación «ten piedad de nosotros» se cambia por «danos la paz» (IGMR 83).'],
            ['Comunión', false, 'Acompaña la procesión de los fieles hacia el altar: expresa con la unión de las voces la unión espiritual de quienes comulgan, y prolonga el gozo de la comunión con Cristo (IGMR 86-88).'],
            ['Acción de gracias', false, 'Espacio de silencio o de canto después de la Comunión para la oración personal y comunitaria de gratitud, antes de la oración final.'],
            ['Salida', false, 'Acompaña la despedida de la asamblea. Sin una función litúrgica tan estricta como los cantos anteriores, envía a los fieles a vivir en el mundo lo que acaban de celebrar.'],
        ];

        foreach ($momentos as $orden => [$nombre, $esOrdinario, $descripcion]) {
            $slug = Slug::generar($nombre);
            $existente = $db->first('SELECT id, descripcion_guia FROM momentos_liturgicos WHERE slug = :slug', ['slug' => $slug]);

            if ($existente !== null) {
                // Ya existe (de una siembra anterior): solo se completa la
                // descripción si todavía no la tenía, sin tocar lo demás.
                if ($existente['descripcion_guia'] === null) {
                    $db->execute(
                        'UPDATE momentos_liturgicos SET descripcion_guia = :descripcion, updated_at = :ahora WHERE id = :id',
                        ['descripcion' => $descripcion, 'ahora' => date('Y-m-d H:i:s'), 'id' => $existente['id']]
                    );
                }

                continue;
            }

            $db->insert('momentos_liturgicos', [
                'nombre' => $nombre,
                'slug' => $slug,
                'orden' => $orden + 1,
                'descripcion_guia' => $descripcion,
                'es_ordinario' => $esOrdinario ? 1 : 0,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }
};
