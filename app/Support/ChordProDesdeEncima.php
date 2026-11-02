<?php

declare(strict_types=1);

namespace CantaMisa\Support;

/**
 * Convierte el formato de hoja de acordes "acordes encima de la letra" — el que
 * llega pegado desde cuadernos, WhatsApp o partituras de otros programas — al
 * ChordPro que el visor entiende: cada acorde pasa a quedar encerrado entre
 * corchetes en la línea de letra, `[G]Señor`, que es la forma con la que
 * después se identifican, se normalizan y se transponen (§7.1 y §7.2).
 *
 * Todo lo que ya venga en corchetes se respeta tal cual: la conversión solo
 * mira las líneas que son "pura columna de acordes" y nunca toca una línea de
 * letra, así que es idempotente y se puede aplicar sobre un texto ya en
 * ChordPro sin romperlo.
 */
final class ChordProDesdeEncima
{
    /**
     * Gramática de un acorde: raíz (A–G con alteración, o Do Re Mi Fa Sol La Si),
     * calidad y extensiones (m, min, maj, sus2, add9, b13…) y bajo opcional
     * `/G`. El orden de las alternativas importa: se prueban primero las más
     * largas para que `maj` no se coma la `m` de `maj7`. Los `\b` son
     * necesarios porque sin ellos `Aleluya` se leería como el acorde `A`.
     */
    private const ACORDE = '/\b(?:[A-G][#b♯♭]?|(?:Do|Re|Mi|Fa|Sol|La|Si)[#b♯♭]?)(?:(?:maj|min|major|menor|dim|aug|sus|add|M|m|°|\+|-)[0-9]*|[b#][0-9]+|[0-9]+)?(?:\/(?:[A-G][#b♯♭]?|(?:Do|Re|Mi|Fa|Sol|La|Si)[#b♯♭]?))?\b/u';

    /**
     * Nombres que por sí solos no demuestran una línea de acordes: «Mi», «La» y
     * «Si» son palabras del canto tan normales como un acorde. Para que una
     * línea con una sola nota se tome por acordes tiene que traer algo más (una
     * alteración, una calidad o un bajo: «Lam», «Mib7», «Sol/Do»).
     */
    private const NOTA_LATINA = '/^(?:Do|Re|Mi|Fa|Sol|La|Si)$/u';

    /**
     * @param string $texto el texto tal como lo pegó el administrador
     * @return string ChordPro normalizado
     */
    public static function convertir(string $texto): string
    {
        $lineas = explode("\n", str_replace(["\r\n", "\r"], "\n", $texto));
        $salida = [];
        $total = count($lineas);

        for ($i = 0; $i < $total; $i++) {
            $linea = rtrim($lineas[$i]);

            if (!self::esLineaDeAcordes($linea)) {
                $salida[] = $linea;

                continue;
            }

            $letra = $lineas[$i + 1] ?? null;

            // Solo se fusiona con la línea inmediatamente siguiente y solo si
            // esa línea es letra de verdad. Un bloque de acordes solo (intro,
            // o el "puente" instrumental) se deja como línea de acordes.
            if ($letra === null || trim($letra) === '' || self::esLineaDeAcordes(rtrim($letra)) || self::esDirectiva($letra)) {
                $salida[] = self::aLineaChordPro($linea);
                continue;
            }

            $salida[] = self::fusionar(rtrim($letra), $linea);
            $i++;
        }

        return implode("\n", $salida);
    }

    /**
     * Una línea es de acordes si, al quitarle los acordes que se le reconoce,
     * solo quedan espacios: "   G     Bm/D" sí, "Señor, me has" no. Y si trae
     * una sola nota latina sin nada más, no: sería una palabra del canto.
     */
    public static function esLineaDeAcordes(string $linea): bool
    {
        if (trim($linea) === '' || self::esDirectiva($linea)) {
            return false;
        }

        $soloEspacios = preg_replace(self::ACORDE, '', $linea);

        if ($soloEspacios === null || trim($soloEspacios) !== '') {
            return false;
        }

        $tokens = self::tokens($linea);

        if (count($tokens) > 1) {
            return true;
        }

        return $tokens !== [] && preg_match(self::NOTA_LATINA, $tokens[0]['nombre']) !== 1;
    }

    private static function esDirectiva(string $linea): bool
    {
        return preg_match('/^\{[^}]*\}$/', trim($linea)) === 1;
    }

    /**
     * Línea que solo trae acordes: se pasa a ChordPro conservando la
     * separación con espacios, que es lo que usa ChordProSimple para pintar
     * la fila de acordes sin una fila de letra en blanco debajo.
     */
    private static function aLineaChordPro(string $linea): string
    {
        $reemplazo = preg_replace_callback(
            self::ACORDE,
            static fn (array $coincidencia): string => '[' . $coincidencia[0] . ']',
            $linea
        );

        return $reemplazo ?? $linea;
    }

    /**
     * Inserta cada acorde de la línea de acordes en la posición que le
     * corresponde de la línea de letra, medida en caracteres. Los dos
     * márgenes iniciales se restan entre sí para que un bloque de acordes
     * pegado un poco a la izquierda no termine con el primer acorde flotando
     * en mitad de la frase.
     */
    private static function fusionar(string $letra, string $lineaAcordes): string
    {
        $caracteresLetra = mb_str_split($letra, 1, 'UTF-8');
        $total = count($caracteresLetra);
        $margenLetra = self::margen($caracteresLetra);
        $margenAcordes = self::margen(mb_str_split($lineaAcordes, 1, 'UTF-8'));
        $desplazamiento = $margenLetra - $margenAcordes;

        $salida = [];
        $cursor = 0;

        foreach (self::tokens($lineaAcordes) as $token) {
            $inicio = self::siguienteLetra($caracteresLetra, $token['inicio'] + $desplazamiento, $total);
            $inicio = max($cursor, min($total, $inicio));

            while ($cursor < $inicio) {
                $salida[] = $caracteresLetra[$cursor];
                $cursor++;
            }

            // El acorde se superpone a la letra, no la sustituye: el cursor se
            // queda donde se insertó para no comerse ni una letra. Dos acordes
            // que caen en la misma sílaba salen uno detrás del otro ([G][C]),
            // que es justo lo que significa tocarlos a la vez.
            $salida[] = '[' . $token['nombre'] . ']';
        }

        while ($cursor < $total) {
            $salida[] = $caracteresLetra[$cursor];
            $cursor++;
        }

        return implode('', $salida);
    }

    /**
     * Un acorde se anota donde empieza la palabra o la sílaba que le toca. Si la
     * columna cae sobre un espacio —un acorde pegado al centro de una palabra
     * o un poco corrido— se adelanta a la letra siguiente: comerse el espacio
     * juntaría dos palabras («me[A]ha»).
     *
     * @param array<int, string> $caracteresLetra
     */
    private static function siguienteLetra(array $caracteresLetra, int $columna, int $total): int
    {
        $columna = max(0, min($total, $columna));

        while ($columna < $total && trim($caracteresLetra[$columna]) === '') {
            $columna++;
        }

        return $columna;
    }

    /**
     * Acordes de la línea con su columna inicial y final, en caracteres.
     * preg_match_all devuelve desplazamientos en bytes, y el margen de la
     * línea se mide con espacios (ASCII), pero un acorde preceded de una letra
     * acentuada ya vuelve los bytes y los caracteres distintos: por eso se
     * convierte cada desplazamiento con mb_strlen.
     *
     * @return array<int, array{nombre: string, inicio: int}>
     */
    private static function tokens(string $linea): array
    {
        if (preg_match_all(self::ACORDE, $linea, $coincidencias, PREG_OFFSET_CAPTURE) === false) {
            return [];
        }

        $tokens = [];

        foreach ($coincidencias[0] as $coincidencia) {
            $tokens[] = [
                'nombre' => $coincidencia[0],
                'inicio' => mb_strlen(substr($linea, 0, $coincidencia[1]), 'UTF-8'),
            ];
        }

        return $tokens;
    }

    /**
     * @param array<int, string> $caracteres
     */
    private static function margen(array $caracteres): int
    {
        $margen = 0;

        foreach ($caracteres as $caracter) {
            if ($caracter !== ' ') {
                break;
            }

            $margen++;
        }

        return $margen;
    }
}
