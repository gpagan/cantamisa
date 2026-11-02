<?php

declare(strict_types=1);

namespace CantaMisa\Tests\Unit\Support;

use CantaMisa\Support\ChordProDesdeEncima;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Los fixtures de aquí llevan la columna a propósito: los acordes van justo
 * encima de la palabra que deben preceder y el resultado esperado enseña dónde
 * acaba cayendo cada uno. Se cuenta en caracteres, que es como viene pegado el
 * texto de un cancionario.
 */
final class ChordProDesdeEncimaTest extends TestCase
{
    public function test_anota_el_acorde_antes_de_la_palabra_que_le_toca(): void
    {
        // La A está en la columna 9, que es el espacio detrás de «me».
        self::assertSame(
            '[D]Señor, me [A]ha visto',
            ChordProDesdeEncima::convertir('D        A' . "\n" . 'Señor, me ha visto')
        );
    }

    public function test_convierte_varias_lineas_seguidas(): void
    {
        $contenido = ChordProDesdeEncima::convertir(
            'D' . str_repeat(' ', 15) . 'A' . "\n"
            . 'Tú has venido a la orilla,' . "\n"
            . 'G' . str_repeat(' ', 6) . 'Bm' . str_repeat(' ', 11) . 'G' . "\n"
            . 'no has buscado ni a sabios'
        );

        $lineas = explode("\n", $contenido);

        self::assertSame('[D]Tú has venido a [A]la orilla,', $lineas[0]);
        self::assertSame('[G]no has [Bm]buscado ni a [G]sabios', $lineas[1]);
    }

    public function test_el_acorde_nunca_se_come_una_letra_por_muy_cerca_que_este(): void
    {
        // El acorde cae dentro de una palabra, que es lo normal en un cancionario.
        $salida = ChordProDesdeEncima::convertir('G     Eb' . "\n" . 'Salvanos, Señor');

        self::assertSame('Salvanos, Señor', self::sinAcordes($salida));
        self::assertSame('[G]Salvan[Eb]os, Señor', $salida);
    }

    /**
     * La regla que de verdad importa: por muy raro que venga el cancionario,
     * convertir no puede cambiar ni una palabra de la letra.
     */
    #[DataProvider('cancionariosVariados')]
    public function test_nunca_altera_la_letra(string $entrada, string $letraEsperada): void
    {
        $salida = ChordProDesdeEncima::convertir($entrada);
        $letra = [];

        foreach (explode("\n", $salida) as $linea) {
            $letra[] = self::sinAcordes($linea);
        }

        self::assertSame($letraEsperada, implode("\n", $letra));
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function cancionariosVariados(): array
    {
        return [
            'acordes desalignados' => ["D            A\nSeñor, me has mirado", 'Señor, me has mirado'],
            'un acorde y ya' => ["Am7\nDime que me amas", 'Dime que me amas'],
            'palabras que empiezan por nota' => ["      G\nAleluya, aleluya", 'Aleluya, aleluya'],
            'acentos y signos' => ["     Lam       Sol/Do\nDime que me amas", 'Dime que me amas'],
        ];
    }

    private static function sinAcordes(string $linea): string
    {
        return (string) preg_replace('/\[[^\]]*\]/', '', $linea);
    }

    public function test_reconoce_los_acordes_en_notacion_latina(): void
    {
        self::assertTrue(ChordProDesdeEncima::esLineaDeAcordes('La   Mi   Sol   Re'));
        self::assertTrue(ChordProDesdeEncima::esLineaDeAcordes('Lam    Mib7    Sol/Do'));

        self::assertSame(
            '[Lam]gloria a [Mib7]Dios',
            ChordProDesdeEncima::convertir('  Lam' . str_repeat(' ', 6) . 'Mib7' . "\n" . 'gloria a Dios')
        );
    }

    public function test_no_confunde_una_palabra_del_canto_con_una_nota_latina(): void
    {
        // «Mi», «La» y «Si» son palabras del canto. Sueltas en una línea no se
        // toman por acordes: es más probable una letra mal pegada que un acorde
        // suelto, y equivocarse aquí parte la frase en dos.
        self::assertFalse(ChordProDesdeEncima::esLineaDeAcordes('Mi'));
        self::assertFalse(ChordProDesdeEncima::esLineaDeAcordes('La'));
        self::assertFalse(ChordProDesdeEncima::esLineaDeAcordes('Si'));

        // Y una nota con algo encima (calidad, alteración o bajo) sí cuenta,
        // porque ya no se confunde con una palabra.
        self::assertTrue(ChordProDesdeEncima::esLineaDeAcordes('Lam'));
        self::assertTrue(ChordProDesdeEncima::esLineaDeAcordes('Mib7'));
    }

    public function test_normaliza_el_sangrado_entre_las_dos_lineas(): void
    {
        // Ocho columnas de sangrado en la línea de acordes: el primer acorde
        // tiene que caer en la columna 0 de la letra, no flotando en medio.
        self::assertSame(
            '[D]Tú has venido a [A]la orilla',
            ChordProDesdeEncima::convertir(
                str_repeat(' ', 8) . 'D' . str_repeat(' ', 14) . 'A' . "\n" . 'Tú has venido a la orilla'
            )
        );
    }

    public function test_un_acorde_mas_alla_del_final_de_la_letra_queda_al_final(): void
    {
        self::assertSame(
            '[G]Gloria[Bm]',
            ChordProDesdeEncima::convertir('G      Bm' . "\n" . 'Gloria')
        );
    }

    public function test_una_linea_solo_de_letra_no_se_toca(): void
    {
        self::assertSame(
            'Hosanna en el Cielo, hoja de tu santa ley',
            ChordProDesdeEncima::convertir('Hosanna en el Cielo, hoja de tu santa ley')
        );
    }

    public function test_una_linea_de_acordes_sola_conserva_su_sangrado(): void
    {
        // Un bloque de acordes sin letra debajo (intro, instrumental) se deja
        // como línea de acordes, con sus espacios, para que ChordProSimple lo
        // pinte como fila de acordes.
        self::assertSame(
            '   [G]    [Bm/D]' . "\n" . '   [Am]    [C]',
            ChordProDesdeEncima::convertir('   G    Bm/D' . "\n" . '   Am    C')
        );
    }

    public function test_no_toma_por_acorde_una_linea_de_texto_que_empieza_por_una_nota(): void
    {
        // «Aleluya» empieza por nota (A) y «Amén» por acorde (Am). Si la
        // gramática fuera floja, estas dos líneas se leerían como acordes.
        self::assertFalse(ChordProDesdeEncima::esLineaDeAcordes('Aleluya al mundo'));
        self::assertFalse(ChordProDesdeEncima::esLineaDeAcordes('Amén'));

        // Al no ser una línea de acordes, pasa entera tal cual: ni se fusiona
        // con la de abajo ni se le pone corchetes a la «A» suelta.
        self::assertSame(
            'Aleluya      A' . "\n" . 'Aleluya al mundo',
            ChordProDesdeEncima::convertir('Aleluya      A' . "\n" . 'Aleluya al mundo')
        );
    }

    public function test_reconoce_las_calidades_largas_antes_que_las_cortas(): void
    {
        self::assertTrue(ChordProDesdeEncima::esLineaDeAcordes('Cmaj7  F#m7  Bbmaj7  Gsus4  D7  Am  E/B'));
        self::assertTrue(ChordProDesdeEncima::esLineaDeAcordes('C/E  Fsus2  Bdim7  Aaug'));
    }

    public function test_las_directivas_chordpro_se_conservan(): void
    {
        $contenido = ChordProDesdeEncima::convertir(
            "{title: Pescador de hombres}\n{key: D}\n\n      D\nTú has venido a la orilla"
        );

        self::assertSame(
            "{title: Pescador de hombres}\n{key: D}\n\n[D]Tú has venido a la orilla",
            $contenido
        );
    }

    public function test_es_idempotente_sobre_un_chordpro_ya_convertido(): void
    {
        $original = '[D]Tú has venido a la [Em]orilla';

        self::assertSame($original, ChordProDesdeEncima::convertir($original));
    }

    public function test_acepta_fin_de_linea_de_windows(): void
    {
        // La A de la segunda prueba no viene aquí: esto va solo de que el \r no
        // se cuele en la letra.
        self::assertSame(
            '[D]Señor, me ha visto',
            ChordProDesdeEncima::convertir("  D\r\nSeñor, me ha visto")
        );
    }

    public function test_una_sola_linea_no_produce_nada_raro(): void
    {
        self::assertSame('Amén', ChordProDesdeEncima::convertir('Amén'));
        // Una línea de acordes sin letra debajo igual se normaliza: así el
        // acorde suelto del final no se queda sin convertir.
        self::assertSame('  [G]', ChordProDesdeEncima::convertir('  G'));
        self::assertSame('', ChordProDesdeEncima::convertir(''));
    }

    public function test_un_acorde_pegado_al_final_de_una_linea_de_texto_no_se_convierte(): void
    {
        // Aquí no hay forma de saber si el «G» final es un acorde o parte de la
        // letra, y adivinar la dejaría mal sola. Se deja tal cual para que quien
        // pegó el texto lo corrija; en el editor se ven los corchetes al lado.
        self::assertSame(
            'Aleluya      G' . "\n" . 'Gloria',
            ChordProDesdeEncima::convertir('Aleluya      G' . "\n" . 'Gloria')
        );
    }
}
