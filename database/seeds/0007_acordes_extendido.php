<?php

declare(strict_types=1);

use CantaMisa\Core\Database;
use CantaMisa\Support\Ulid;

/**
 * Amplía el diccionario de 0006 con suspendidos, aumentados y disminuidos.
 * Igual que el resto: cada digitación se verificó nota por nota contra la
 * fórmula del acorde (afinación estándar) — nada descargado de internet.
 *
 * Los acordes aumentados y de séptima disminuida son simétricos (se repiten
 * cada 4 y cada 3 trastes respectivamente), así que varios nombres distintos
 * comparten literalmente las mismas notas — se anota expresamente en cada uno.
 */
return new class {
    public function ejecutar(Database $db): void
    {
        $teoriaPorCalidad = [
            'Sus4' => 'Sustituye la tercera por la cuarta justa: un color en suspenso que pide resolver hacia el acorde mayor o menor.',
            'Sus2' => 'Sustituye la tercera por la segunda mayor: un color abierto y suspendido, muy usado en la música contemporánea.',
            'Aumentado' => 'Tríada con la quinta aumentada (medio tono más alta): sonido tenso e inestable que suele resolver por movimiento cromático. Al ser simétrico, comparte notas con otros dos acordes aumentados.',
            'Séptima disminuida' => 'Acorde totalmente simétrico — cada nota está a distancia de tercera menor de la siguiente. Máxima tensión: funciona como acorde de paso hacia el que sigue. Comparte notas con otros tres acordes de séptima disminuida.',
        ];

        $formulaPorCalidad = [
            'Sus4' => '1 - 4 - 5',
            'Sus2' => '1 - 2 - 5',
            'Aumentado' => '1 - 3 - #5',
            'Séptima disminuida' => '1 - b3 - b5 - bb7',
        ];

        // [nombre, calidad, notas, frets, trasteBase]
        $acordes = [
            // Sus4 (8)
            ['Dsus4', 'Sus4', 'Re, Sol, La', [null, null, 0, 2, 3, 3], 1],
            ['Asus4', 'Sus4', 'La, Re, Mi', [null, 0, 2, 2, 3, 0], 1],
            ['Esus4', 'Sus4', 'Mi, La, Si', [0, 2, 2, 2, 0, 0], 1],
            ['Gsus4', 'Sus4', 'Sol, Do, Re', [3, 3, 0, 0, 1, 3], 1],
            ['Csus4', 'Sus4', 'Do, Fa, Sol', [null, 3, 3, 0, 1, 1], 1],
            ['Fsus4', 'Sus4', 'Fa, Sib, Do', [1, 3, 3, 3, 1, 1], 1],
            ['F#sus4', 'Sus4', 'Fa#, Si, Do#', [2, 4, 4, 4, 2, 2], 2],
            ['G#sus4', 'Sus4', 'Sol#, Do#, Re#', [4, 6, 6, 6, 4, 4], 4],

            // Sus2 (5)
            ['Dsus2', 'Sus2', 'Re, Mi, La', [null, null, 0, 2, 3, 0], 1],
            ['Asus2', 'Sus2', 'La, Si, Mi', [null, 0, 2, 2, 0, 0], 1],
            ['Gsus2', 'Sus2', 'Sol, La, Re', [3, 0, 0, 0, null, 3], 1],
            ['Csus2', 'Sus2', 'Do, Re, Sol', [null, 3, 0, 0, 3, 3], 1],
            ['Bsus2', 'Sus2', 'Si, Do#, Fa#', [null, 2, 4, 4, 2, 2], 2],

            // Aumentados (12 nombres — solo 4 conjuntos de notas distintos)
            ['Caug', 'Aumentado', 'Do, Mi, Sol# (mismas notas que Eaug y G#aug)', [null, 3, 2, 1, 1, 0], 1],
            ['Eaug', 'Aumentado', 'Mi, Sol#, Do (mismas notas que Caug y G#aug)', [0, 3, 2, 1, 1, 0], 1],
            ['G#aug', 'Aumentado', 'Sol#, Do, Mi (mismas notas que Caug y Eaug)', [null, 3, 2, 1, 1, 0], 1],
            ['C#aug', 'Aumentado', 'Do#, Fa, La (mismas notas que Faug y Aaug)', [null, 0, 3, 2, 2, 1], 1],
            ['Faug', 'Aumentado', 'Fa, La, Do# (mismas notas que C#aug y Aaug)', [null, 0, 3, 2, 2, 1], 1],
            ['Aaug', 'Aumentado', 'La, Do#, Fa (mismas notas que C#aug y Faug)', [null, 0, 3, 2, 2, 1], 1],
            ['Daug', 'Aumentado', 'Re, Fa#, Sib (mismas notas que F#aug y A#aug)', [null, null, 0, 3, 3, 2], 1],
            ['F#aug', 'Aumentado', 'Fa#, Sib, Re (mismas notas que Daug y A#aug)', [null, null, 0, 3, 3, 2], 1],
            ['A#aug', 'Aumentado', 'Sib, Re, Fa# (mismas notas que Daug y F#aug)', [null, null, 0, 3, 3, 2], 1],
            ['D#aug', 'Aumentado', 'Re#, Sol, Si (mismas notas que Gaug y Baug)', [3, 2, 1, 0, 0, 3], 1],
            ['Gaug', 'Aumentado', 'Sol, Si, Re# (mismas notas que D#aug y Baug)', [3, 2, 1, 0, 0, 3], 1],
            ['Baug', 'Aumentado', 'Si, Re#, Sol (mismas notas que D#aug y Gaug)', [3, 2, 1, 0, 0, 3], 1],

            // Séptima disminuida (12 nombres — solo 3 conjuntos de notas distintos)
            ['Bdim7', 'Séptima disminuida', 'Si, Re, Fa, Sol# (igual que Ddim7, Fdim7, G#dim7)', [1, 2, 0, 1, null, null], 1],
            ['Ddim7', 'Séptima disminuida', 'Re, Fa, Sol#, Si (igual que Bdim7, Fdim7, G#dim7)', [1, 2, 0, 1, null, null], 1],
            ['Fdim7', 'Séptima disminuida', 'Fa, Sol#, Si, Re (igual que Bdim7, Ddim7, G#dim7)', [1, 2, 0, 1, null, null], 1],
            ['G#dim7', 'Séptima disminuida', 'Sol#, Si, Re, Fa (igual que Bdim7, Ddim7, Fdim7)', [1, 2, 0, 1, null, null], 1],
            ['Cdim7', 'Séptima disminuida', 'Do, Re#, Fa#, La (igual que D#dim7, F#dim7, Adim7)', [2, 3, 1, 2, null, null], 1],
            ['D#dim7', 'Séptima disminuida', 'Re#, Fa#, La, Do (igual que Cdim7, F#dim7, Adim7)', [2, 3, 1, 2, null, null], 1],
            ['F#dim7', 'Séptima disminuida', 'Fa#, La, Do, Re# (igual que Cdim7, D#dim7, Adim7)', [2, 3, 1, 2, null, null], 1],
            ['Adim7', 'Séptima disminuida', 'La, Do, Re#, Fa# (igual que Cdim7, D#dim7, F#dim7)', [2, 3, 1, 2, null, null], 1],
            ['C#dim7', 'Séptima disminuida', 'Do#, Mi, Sol, Sib (igual que Edim7, Gdim7, A#dim7)', [3, 4, 2, 3, null, null], 1],
            ['Edim7', 'Séptima disminuida', 'Mi, Sol, Sib, Do# (igual que C#dim7, Gdim7, A#dim7)', [3, 4, 2, 3, null, null], 1],
            ['Gdim7', 'Séptima disminuida', 'Sol, Sib, Do#, Mi (igual que C#dim7, Edim7, A#dim7)', [3, 4, 2, 3, null, null], 1],
            ['A#dim7', 'Séptima disminuida', 'Sib, Do#, Mi, Sol (igual que C#dim7, Edim7, Gdim7)', [3, 4, 2, 3, null, null], 1],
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
