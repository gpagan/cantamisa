<?php

declare(strict_types=1);

use CantaMisa\Core\Database;
use CantaMisa\Support\Ulid;

/**
 * Diccionario de acordes de guitarra en posición abierta / cejilla básica.
 * Cada digitación fue verificada nota por nota contra la fórmula del acorde
 * (afinación estándar E-A-D-G-B-e) — no son imágenes descargadas de internet
 * (§7.3 y §15 de CLAUDE.md: los diagramas se generan en SVG desde datos
 * propios para no repetir el problema de imágenes faltantes de Le Cantaré).
 */
return new class {
    public function ejecutar(Database $db): void
    {
        $teoriaPorCalidad = [
            'Mayor' => 'Tríada mayor: fundamental, tercera mayor y quinta justa. Sonido brillante y estable — el acorde más usado en la música popular y litúrgica.',
            'Menor' => 'Tríada menor: fundamental, tercera menor y quinta justa. Un color más introspectivo que el mayor, frecuente en cantos penitenciales o contemplativos.',
            'Séptima dominante' => 'Tríada mayor más séptima menor. Genera una tensión que resuelve de forma natural al acorde situado una cuarta justa arriba (o una quinta abajo).',
            'Séptima mayor' => 'Tríada mayor más séptima mayor. Un color suave y cálido, muy usado en cantos contemplativos y de acción de gracias.',
            'Séptima menor' => 'Tríada menor más séptima menor. Sonido suave, con menos tensión que el acorde menor simple.',
        ];

        $formulaPorCalidad = [
            'Mayor' => '1 - 3 - 5',
            'Menor' => '1 - b3 - 5',
            'Séptima dominante' => '1 - 3 - 5 - b7',
            'Séptima mayor' => '1 - 3 - 5 - 7',
            'Séptima menor' => '1 - b3 - 5 - b7',
        ];

        // [nombre, calidad, notas, frets (6ª→1ª: null=silenciada), trasteBase]
        $acordes = [
            // Mayores (12)
            ['C', 'Mayor', 'Do, Mi, Sol', [null, 3, 2, 0, 1, 0], 1],
            ['C#', 'Mayor', 'Reb, Fa, Lab', [null, 4, 6, 6, 6, 4], 4],
            ['D', 'Mayor', 'Re, Fa#, La', [null, null, 0, 2, 3, 2], 1],
            ['D#', 'Mayor', 'Mib, Sol, Sib', [null, 6, 8, 8, 8, 6], 6],
            ['E', 'Mayor', 'Mi, Sol#, Si', [0, 2, 2, 1, 0, 0], 1],
            ['F', 'Mayor', 'Fa, La, Do', [1, 3, 3, 2, 1, 1], 1],
            ['F#', 'Mayor', 'Fa#, La#, Do#', [2, 4, 4, 3, 2, 2], 2],
            ['G', 'Mayor', 'Sol, Si, Re', [3, 2, 0, 0, 0, 3], 1],
            ['G#', 'Mayor', 'Lab, Do, Mib', [4, 6, 6, 5, 4, 4], 4],
            ['A', 'Mayor', 'La, Do#, Mi', [null, 0, 2, 2, 2, 0], 1],
            ['A#', 'Mayor', 'Sib, Re, Fa', [null, 1, 3, 3, 3, 1], 1],
            ['B', 'Mayor', 'Si, Re#, Fa#', [null, 2, 4, 4, 4, 2], 2],

            // Menores (11 — se omite Re#m/Mib m por ser poco común en este repertorio)
            ['Am', 'Menor', 'La, Do, Mi', [null, 0, 2, 2, 1, 0], 1],
            ['A#m', 'Menor', 'Sib, Reb, Fa', [null, 1, 3, 3, 2, 1], 1],
            ['Bm', 'Menor', 'Si, Re, Fa#', [null, 2, 4, 4, 3, 2], 2],
            ['Cm', 'Menor', 'Do, Mib, Sol', [null, 3, 5, 5, 4, 3], 3],
            ['C#m', 'Menor', 'Do#, Mi, Sol#', [null, 4, 6, 6, 5, 4], 4],
            ['Dm', 'Menor', 'Re, Fa, La', [null, null, 0, 2, 3, 1], 1],
            ['Em', 'Menor', 'Mi, Sol, Si', [0, 2, 2, 0, 0, 0], 1],
            ['Fm', 'Menor', 'Fa, Lab, Do', [1, 3, 3, 1, 1, 1], 1],
            ['F#m', 'Menor', 'Fa#, La, Do#', [2, 4, 4, 2, 2, 2], 2],
            ['Gm', 'Menor', 'Sol, Sib, Re', [3, 5, 5, 3, 3, 3], 3],
            ['G#m', 'Menor', 'Sol#, Si, Re#', [4, 6, 6, 4, 4, 4], 4],

            // Séptima dominante (6 más comunes en posición abierta)
            ['A7', 'Séptima dominante', 'La, Do#, Mi, Sol', [null, 0, 2, 0, 2, 0], 1],
            ['B7', 'Séptima dominante', 'Si, Re#, Fa#, La', [null, 2, 1, 2, 0, 2], 1],
            ['C7', 'Séptima dominante', 'Do, Mi, Sol, Sib', [null, 3, 2, 3, 1, 0], 1],
            ['D7', 'Séptima dominante', 'Re, Fa#, La, Do', [null, null, 0, 2, 1, 2], 1],
            ['E7', 'Séptima dominante', 'Mi, Sol#, Si, Re', [0, 2, 0, 1, 0, 0], 1],
            ['G7', 'Séptima dominante', 'Sol, Si, Re, Fa', [3, 2, 0, 0, 0, 1], 1],

            // Séptima mayor (4)
            ['Cmaj7', 'Séptima mayor', 'Do, Mi, Sol, Si', [null, 3, 2, 0, 0, 0], 1],
            ['Dmaj7', 'Séptima mayor', 'Re, Fa#, La, Do#', [null, null, 0, 2, 2, 2], 1],
            ['Gmaj7', 'Séptima mayor', 'Sol, Si, Re, Fa#', [3, 2, 0, 0, 0, 2], 1],
            ['Amaj7', 'Séptima mayor', 'La, Do#, Mi, Sol#', [null, 0, 2, 1, 2, 0], 1],

            // Séptima menor (3)
            ['Am7', 'Séptima menor', 'La, Do, Mi, Sol', [null, 0, 2, 0, 1, 0], 1],
            ['Dm7', 'Séptima menor', 'Re, Fa, La, Do', [null, null, 0, 2, 1, 1], 1],
            ['Em7', 'Séptima menor', 'Mi, Sol, Si, Re', [0, 2, 0, 0, 0, 0], 1],
        ];

        foreach ($acordes as [$nombre, $calidad, $notas, $frets, $trasteBase]) {
            if ($db->scalar('SELECT id FROM acordes WHERE nombre_canonico = :n', ['n' => $nombre]) !== null) {
                continue;
            }

            $ahora = date('Y-m-d H:i:s');

            $db->insert('acordes', [
                'ulid' => Ulid::generar(),
                'nombre_canonico' => $nombre,
                'calidad' => $calidad,
                'notas' => $notas,
                'formula' => $formulaPorCalidad[$calidad],
                'teoria_musical' => $teoriaPorCalidad[$calidad],
                'frets' => json_encode($frets),
                'traste_base' => $trasteBase,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]);
        }
    }
};
