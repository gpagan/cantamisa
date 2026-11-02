<?php

declare(strict_types=1);

namespace CantaMisa\Support;

use CantaMisa\Repositories\AcordeRepository;

/**
 * Dibuja un diagrama SVG de guitarra a partir de la digitación guardada en la
 * tabla `acordes` (administrable desde /admin/acordes — §7.3). Es solo el
 * renderizador del diagrama — la transposición, el capo y la notación
 * latina/Nashville son el motor musical completo, todavía pendiente.
 */
final class DiagramaAcorde
{
    public function __construct(private readonly AcordeRepository $acordes)
    {
    }

    /**
     * `$color` por defecto es la palabra clave CSS `currentColor`: en el
     * visor (HTML real) la hereda del texto que la envuelve y se ve bien en
     * modo claro/oscuro. Para el PDF no sirve — la resolución de
     * `currentColor` de php-svg-lib no hereda el color del HTML que lo rodea
     * (solo el árbol interno del propio SVG) y el diagrama sale en blanco, así
     * que ahí se pasa un color fijo.
     */
    public function svg(string $nombreAcorde, string $color = 'currentColor'): ?string
    {
        $fila = $this->acordes->buscarPorNombre($nombreAcorde);

        if ($fila === null) {
            return null;
        }

        $trastes = json_decode((string) $fila['frets'], true);

        if (!is_array($trastes)) {
            return null;
        }

        return self::dibujar($nombreAcorde, $trastes, (int) $fila['traste_base'], $color);
    }

    /**
     * Diagrama de un acorde del catálogo identificado por id, para cuando la
     * letra escribe el acorde de otra manera ("Bb" donde el catálogo tiene
     * "A#m") y el administrador lo dejó apuntado en /admin/cantos. El
     * `aria-label` sigue nombrando el acorde como aparece en la letra, que es
     * lo que el músico está leyendo.
     */
    public function svgPorId(int $acordeId, string $nombreEnLaLetra, string $color = 'currentColor'): ?string
    {
        $fila = $this->acordes->buscarPorId($acordeId);

        if ($fila === null) {
            return $this->svg($nombreEnLaLetra, $color);
        }

        $trastes = json_decode((string) $fila['frets'], true);

        if (!is_array($trastes)) {
            return null;
        }

        return self::dibujar($nombreEnLaLetra, $trastes, (int) $fila['traste_base'], $color);
    }

    /**
     * @param array<int, int|null> $trastes uno por cuerda, de la 6ª (Mi grave) a la 1ª (Mi agudo)
     */
    public static function dibujar(string $nombreAcorde, array $trastes, int $trasteBase = 1, string $color = 'currentColor'): string
    {
        $anchoDiagrama = 90;
        $altoDiagrama = 100;
        $margenX = 14;
        $margenYSuperior = 26;
        $numCuerdas = 6;
        $numTrastes = 4;
        $pasoX = ($anchoDiagrama - 2 * $margenX) / ($numCuerdas - 1);
        $altoMastil = 70;
        $pasoY = $altoMastil / $numTrastes;

        // width/height además del viewBox: el visor los pisa con la clase de
        // Tailwind "size-16", pero el PDF no carga ninguna hoja de estilos y
        // sin ellos el SVG se queda sin tamaño.
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $anchoDiagrama . ' ' . $altoDiagrama . '" width="' . $anchoDiagrama . '" height="' . $altoDiagrama . '" class="size-16" role="img" aria-label="Diagrama del acorde ' . htmlspecialchars($nombreAcorde, ENT_QUOTES, 'UTF-8') . '">';

        // Indicadores de cuerda al aire (o) o silenciada (x) sobre el diapasón.
        foreach ($trastes as $i => $traste) {
            $x = $margenX + $i * $pasoX;

            if ($traste === null) {
                $svg .= '<text x="' . $x . '" y="' . ($margenYSuperior - 12) . '" font-size="9" text-anchor="middle" fill="' . $color . '" opacity="0.55">×</text>';
            } elseif ($traste === 0) {
                $svg .= '<circle cx="' . $x . '" cy="' . ($margenYSuperior - 15) . '" r="3" fill="none" stroke="' . $color . '" stroke-width="1.2"/>';
            }
        }

        // Cejilla o número de traste base: número grande y sin transparencia,
        // pegado al primer traste del diagrama para que no se confunda con "traste 1".
        if ($trasteBase > 1) {
            $svg .= '<text x="' . ($margenX - 6) . '" y="' . ($margenYSuperior + $pasoY * 0.75) . '" font-size="13" font-weight="bold" text-anchor="end" fill="#D9921A">' . $trasteBase . '</text>';
        }

        // Cuerdas (líneas verticales).
        for ($i = 0; $i < $numCuerdas; $i++) {
            $x = $margenX + $i * $pasoX;
            $svg .= '<line x1="' . $x . '" y1="' . $margenYSuperior . '" x2="' . $x . '" y2="' . ($margenYSuperior + $altoMastil) . '" stroke="' . $color . '" stroke-width="1" opacity="0.6"/>';
        }

        // Trastes (líneas horizontales); la primera más gruesa si es el nut real.
        for ($i = 0; $i <= $numTrastes; $i++) {
            $y = $margenYSuperior + $i * $pasoY;
            $grosor = ($i === 0 && $trasteBase === 1) ? 2.5 : 1;
            $svg .= '<line x1="' . $margenX . '" y1="' . $y . '" x2="' . ($anchoDiagrama - $margenX) . '" y2="' . $y . '" stroke="' . $color . '" stroke-width="' . $grosor . '" opacity="0.6"/>';
        }

        // Cejilla completa: si dos o más cuerdas se tocan en el mismo traste
        // que el primero del diagrama (el dedo acostado cubriéndolas todas,
        // como en Fa), se dibuja una barra entre la más grave y la más aguda
        // de esas cuerdas en vez de un punto suelto por cada una — así se ve
        // como se toca de verdad.
        $cuerdasEnCejilla = [];

        foreach ($trastes as $i => $traste) {
            if ($traste === $trasteBase) {
                $cuerdasEnCejilla[] = $i;
            }
        }

        $hayCejilla = count($cuerdasEnCejilla) >= 2;

        if ($hayCejilla) {
            $xIzquierda = $margenX + min($cuerdasEnCejilla) * $pasoX;
            $xDerecha = $margenX + max($cuerdasEnCejilla) * $pasoX;
            $yCejilla = $margenYSuperior + 0.5 * $pasoY;
            $svg .= '<line x1="' . $xIzquierda . '" y1="' . $yCejilla . '" x2="' . $xDerecha . '" y2="' . $yCejilla . '" stroke="' . $color . '" stroke-width="9" stroke-linecap="round"/>';
        }

        // Puntos de digitación: los que ya quedaron cubiertos por la barra de
        // la cejilla no llevan además un punto suelto encima.
        foreach ($trastes as $i => $traste) {
            if ($traste === null || $traste === 0) {
                continue;
            }

            if ($hayCejilla && in_array($i, $cuerdasEnCejilla, true)) {
                continue;
            }

            $x = $margenX + $i * $pasoX;
            $fila = $traste - $trasteBase + 1;
            $y = $margenYSuperior + ($fila - 0.5) * $pasoY;
            $svg .= '<circle cx="' . $x . '" cy="' . $y . '" r="4.5" fill="' . $color . '"/>';
        }

        $svg .= '</svg>';

        return $svg;
    }
}
