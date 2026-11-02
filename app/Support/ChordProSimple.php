<?php

declare(strict_types=1);

namespace CantaMisa\Support;

/**
 * Lectura mínima de ChordPro para el visor de este incremento: separa
 * directivas `{...}` de las líneas de letra y coloca cada acorde `[C]` en una
 * fila propia justo arriba de la sílaba donde va (como una hoja de acordes
 * real), no pegado en línea con la palabra. La transposición, el capo, la
 * notación latina/Nashville y los diagramas SVG son el motor completo de
 * app/Music/ (pendiente para un incremento posterior).
 */
final class ChordProSimple
{
    public static function aHtml(string $contenidoChordpro): string
    {
        $lineas = explode("\n", $contenidoChordpro);
        $html = '';

        foreach ($lineas as $linea) {
            $linea = rtrim($linea);

            if ($linea === '') {
                $html .= "\n";

                continue;
            }

            if (preg_match('/^\{[^}]*\}$/', trim($linea)) === 1) {
                continue;
            }

            $html .= self::renderizarLinea($linea) . "\n";
        }

        return trim($html);
    }

    private static function renderizarLinea(string $linea): string
    {
        $partes = preg_split('/(\[[^\]]+\])/', $linea, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);

        if ($partes === false) {
            return htmlspecialchars($linea, ENT_QUOTES, 'UTF-8');
        }

        $lyricRow = '';
        /** @var array<int, array{col: int, texto: string}> $acordes */
        $acordes = [];

        foreach ($partes as $parte) {
            if (preg_match('/^\[([^\]]+)\]$/', $parte, $coincidencia) === 1) {
                $acordes[] = ['col' => mb_strlen($lyricRow), 'texto' => $coincidencia[1]];

                continue;
            }

            $lyricRow .= $parte;
        }

        if ($acordes === []) {
            return htmlspecialchars($lyricRow, ENT_QUOTES, 'UTF-8');
        }

        $chordRowHtml = '';
        $cursor = 0;

        foreach ($acordes as $acorde) {
            $espacios = $acorde['col'] - $cursor;
            $chordRowHtml .= str_repeat(' ', max(1, $espacios));
            $chordRowHtml .= '<span class="acorde">' . htmlspecialchars($acorde['texto'], ENT_QUOTES, 'UTF-8') . '</span>';
            $cursor = max($acorde['col'], $cursor) + mb_strlen($acorde['texto']);
        }

        // Línea "de solo acordes" (la letra son puros espacios de alineación
        // manual, como en las hojas clásicas): mostramos solo la fila de
        // acordes, sin una fila de letra en blanco debajo.
        if (trim($lyricRow) === '') {
            return $chordRowHtml;
        }

        return $chordRowHtml . "\n" . htmlspecialchars($lyricRow, ENT_QUOTES, 'UTF-8');
    }

    /**
     * @return array<int, string> acordes en el orden en que aparecen, sin repetir
     */
    public static function acordesUnicos(string $contenidoChordpro): array
    {
        preg_match_all('/\[([^\]]+)\]/', $contenidoChordpro, $coincidencias);

        return array_values(array_unique($coincidencias[1]));
    }

    /**
     * La letra desnuda, que es lo que se indexa para buscar ("Tú has venido a
     * la orilla" y no "[D]Tú has venido a la [Em]orilla"). Se quitan los
     * acordes y las directivas `{key: D}`.
     */
    public static function letraSinAcordes(string $contenidoChordpro): string
    {
        $lineas = [];
        $lineaActual = '';

        foreach (explode("\n", str_replace(["\r\n", "\r"], "\n", $contenidoChordpro)) as $linea) {
            $linea = trim($linea);

            if ($linea === '' || preg_match('/^\{[^}]*\}$/', $linea) === 1) {
                continue;
            }

            $sinAcordes = str_replace(
                ['[', ']'],
                '',
                preg_replace('/\[[^\]]+\]/', ' ', $linea) ?? $linea
            );

            $sinAcordes = trim(preg_replace('/\s+/u', ' ', $sinAcordes) ?? $sinAcordes);

            if ($sinAcordes !== '') {
                $lineaActual = $sinAcordes;
                $lineas[] = $lineaActual;
            }
        }

        return implode("\n", $lineas);
    }

    /**
     * Primera línea con letra, para `cantos.primera_linea` (resumen en listados
     * y campo del índice FULLTEXT de búsqueda).
     */
    public static function primeraLinea(string $contenidoChordpro): ?string
    {
        $letra = self::letraSinAcordes($contenidoChordpro);

        if ($letra === '') {
            return null;
        }

        $primeras = explode("\n", $letra);

        return $primeras[0];
    }
}
