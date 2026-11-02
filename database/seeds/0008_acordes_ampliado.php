<?php

declare(strict_types=1);

use CantaMisa\Core\Database;
use CantaMisa\Support\Ulid;

/**
 * Segunda ampliación: add9 (muy comunes en música de alabanza), sextas,
 * semidisminuidos (m7b5), séptima suspendida y power chords (5). Verificado
 * nota por nota igual que 0006/0007 — algunas digitaciones abiertas de add9
 * se contrastaron contra referencias públicas de acordes (JamPlay,
 * guitar-chord.org) antes de calcular el resto por fórmula.
 */
return new class {
    public function ejecutar(Database $db): void
    {
        $teoriaPorCalidad = [
            'Add9' => 'Tríada mayor con la novena añadida (la segunda, una octava arriba): un color abierto y luminoso, muy usado en la música contemporánea y de alabanza.',
            'Sexta' => 'Tríada mayor con la sexta añadida: un color cálido y relajado, alternativa suave al acorde con séptima.',
            'Sexta menor' => 'Tríada menor con la sexta añadida: un color melancólico pero con movimiento, típico del jazz y los boleros.',
            'Semidisminuido (m7b5)' => 'Tríada disminuida con séptima menor añadida: tensión que resuelve de forma natural hacia un acorde menor — muy usado como segundo grado en progresiones menores (ii-V-i).',
            'Séptima suspendida' => 'Séptima dominante con la tercera sustituida por la cuarta: el color "suspendido" con el impulso de la séptima, típico para preparar la resolución al acorde mayor.',
            'Power chord (5)' => 'Solo fundamental y quinta, sin tercera — ni mayor ni menor. Sonido limpio y neutro, típico del rock; también sirve para simplificar acordes complejos.',
        ];

        $formulaPorCalidad = [
            'Add9' => '1 - 3 - 5 - 9',
            'Sexta' => '1 - 3 - 5 - 6',
            'Sexta menor' => '1 - b3 - 5 - 6',
            'Semidisminuido (m7b5)' => '1 - b3 - b5 - b7',
            'Séptima suspendida' => '1 - 4 - 5 - b7',
            'Power chord (5)' => '1 - 5',
        ];

        // [nombre, calidad, notas, frets, trasteBase]
        $acordes = [
            // Add9 (5) — digitaciones contrastadas con guitar-chord.org / JamPlay
            ['Cadd9', 'Add9', 'Do, Mi, Sol, Re', [null, 3, 2, 0, 3, 0], 1],
            ['Dadd9', 'Add9', 'Re, Fa#, La, Mi', [null, 5, 7, 7, 7, 0], 5],
            ['Eadd9', 'Add9', 'Mi, Sol#, Si, Fa#', [0, 2, 2, 1, 0, 2], 1],
            ['Gadd9', 'Add9', 'Sol, La, Si, Re', [3, 0, 0, 2, 0, 3], 1],
            ['Aadd9', 'Add9', 'La, Do#, Mi, Si', [null, 0, 2, 4, 2, 0], 1],

            // Sexta (5)
            ['C6', 'Sexta', 'Do, Mi, Sol, La', [null, 3, 2, 2, 1, 3], 1],
            ['D6', 'Sexta', 'Re, Fa#, La, Si', [null, null, 0, 2, 0, 2], 1],
            ['E6', 'Sexta', 'Mi, Sol#, Si, Do#', [0, 2, 2, 1, 2, 0], 1],
            ['G6', 'Sexta', 'Sol, Si, Re, Mi', [3, 2, 0, 0, 0, 0], 1],
            ['A6', 'Sexta', 'La, Do#, Mi, Fa#', [null, 0, 2, 2, 2, 2], 1],

            // Sexta menor (3)
            ['Am6', 'Sexta menor', 'La, Do, Mi, Fa#', [null, 0, 2, 2, 1, 2], 1],
            ['Dm6', 'Sexta menor', 'Re, Fa, La, Si', [null, null, 0, 2, 0, 1], 1],
            ['Em6', 'Sexta menor', 'Mi, Sol, Si, Do#', [0, 2, 2, 0, 2, 0], 1],

            // Semidisminuido / m7b5 (5)
            ['Bm7b5', 'Semidisminuido (m7b5)', 'Si, Re, Fa, La', [null, 2, 3, 2, 3, null], 1],
            ['C#m7b5', 'Semidisminuido (m7b5)', 'Do#, Mi, Sol, Si', [null, 4, 2, 0, 0, null], 1],
            ['Em7b5', 'Semidisminuido (m7b5)', 'Mi, Sol, Sib, Re', [0, 1, 0, 0, null, 0], 1],
            ['F#m7b5', 'Semidisminuido (m7b5)', 'Fa#, La, Do, Mi', [null, null, 4, 2, 1, 0], 1],
            ['Am7b5', 'Semidisminuido (m7b5)', 'La, Do, Mib, Sol', [null, 0, 1, 0, 1, null], 1],

            // Séptima suspendida / 7sus4 (5)
            ['D7sus4', 'Séptima suspendida', 'Re, Sol, La, Do', [null, 0, 0, 0, 1, null], 1],
            ['A7sus4', 'Séptima suspendida', 'La, Mi, Sol, Re', [null, 0, 2, 0, 3, 0], 1],
            ['E7sus4', 'Séptima suspendida', 'Mi, La, Si, Re', [0, 0, 0, null, 0, 0], 1],
            ['G7sus4', 'Séptima suspendida', 'Sol, Do, Re, Fa', [3, 3, 0, 0, 1, 1], 1],
            ['C7sus4', 'Séptima suspendida', 'Do, Fa, Sib (sin la quinta)', [null, 3, 3, 3, 1, 1], 1],

            // Power chords (6) — solo fundamental y quinta
            ['D5', 'Power chord (5)', 'Re, La', [null, null, 0, 2, null, null], 1],
            ['A5', 'Power chord (5)', 'La, Mi', [null, 0, 2, null, null, null], 1],
            ['E5', 'Power chord (5)', 'Mi, Si', [0, 2, null, null, null, null], 1],
            ['G5', 'Power chord (5)', 'Sol, Re', [3, 5, 5, null, null, null], 1],
            ['C5', 'Power chord (5)', 'Do, Sol', [null, 3, 5, null, null, null], 1],
            ['B5', 'Power chord (5)', 'Si, Fa#', [null, 2, 4, null, null, null], 1],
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
