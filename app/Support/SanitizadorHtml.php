<?php

declare(strict_types=1);

namespace CantaMisa\Support;

/**
 * Sanitizador de lista blanca para HTML enriquecido guardado por el editor
 * Tiptap (biografías de autor, por ahora) — §10 de CLAUDE.md: "las
 * biografías/artículos con formato pasan por un sanitizador de lista
 * blanca". Nunca se hace `echo` directo de HTML del usuario sin pasar por
 * aquí primero.
 */
final class SanitizadorHtml
{
    /** @var array<int, string> */
    private const ETIQUETAS_PERMITIDAS = [
        'p', 'strong', 'em', 's', 'h2', 'h3', 'ul', 'ol', 'li', 'blockquote', 'a', 'br', 'code', 'pre',
    ];

    /** @var array<string, array<int, string>> */
    private const ATRIBUTOS_PERMITIDOS = [
        'a' => ['href'],
    ];

    /**
     * Estas nunca se "desenvuelven" conservando su texto — se descartan por
     * completo con todo su contenido, porque ese contenido no es texto para
     * mostrar (es código o markup peligroso).
     *
     * @var array<int, string>
     */
    private const ETIQUETAS_A_ELIMINAR_POR_COMPLETO = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'form', 'noscript'];

    public static function limpiar(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $dom = new \DOMDocument();
        $erroresPrevios = libxml_use_internal_errors(true);
        $dom->loadHTML(
            '<?xml encoding="utf-8" ?><div>' . $html . '</div>',
            LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_HTML_NODEFDTD | LIBXML_HTML_NOIMPLIED
        );
        libxml_clear_errors();
        libxml_use_internal_errors($erroresPrevios);

        $contenedor = $dom->getElementsByTagName('div')->item(0);

        if ($contenedor === null) {
            return '';
        }

        self::limpiarHijos($dom, $contenedor);

        $resultado = '';
        foreach (iterator_to_array($contenedor->childNodes) as $hijo) {
            $resultado .= (string) $dom->saveHTML($hijo);
        }

        return trim($resultado);
    }

    private static function limpiarHijos(\DOMDocument $dom, \DOMNode $nodo): void
    {
        foreach (iterator_to_array($nodo->childNodes) as $hijo) {
            if ($hijo instanceof \DOMText) {
                continue;
            }

            if (!$hijo instanceof \DOMElement) {
                $nodo->removeChild($hijo);

                continue;
            }

            $nombreEtiqueta = strtolower($hijo->tagName);

            if (in_array($nombreEtiqueta, self::ETIQUETAS_A_ELIMINAR_POR_COMPLETO, true)) {
                $nodo->removeChild($hijo);

                continue;
            }

            if (!in_array($nombreEtiqueta, self::ETIQUETAS_PERMITIDAS, true)) {
                // No es una etiqueta permitida: se descarta la etiqueta pero
                // se conserva su contenido (para no borrar texto legítimo).
                // Se limpia ANTES de desenvolver, para no dejar sin revisar
                // a los hijos que suben de nivel en este mismo recorrido.
                self::limpiarHijos($dom, $hijo);

                while ($hijo->firstChild !== null) {
                    $nodo->insertBefore($hijo->firstChild, $hijo);
                }

                $nodo->removeChild($hijo);

                continue;
            }

            self::limpiarAtributos($hijo, $nombreEtiqueta);
            self::limpiarHijos($dom, $hijo);
        }
    }

    private static function limpiarAtributos(\DOMElement $elemento, string $nombreEtiqueta): void
    {
        $permitidos = self::ATRIBUTOS_PERMITIDOS[$nombreEtiqueta] ?? [];

        foreach (iterator_to_array($elemento->attributes ?? new \DOMNamedNodeMap()) as $atributo) {
            if (!in_array(strtolower($atributo->name), $permitidos, true)) {
                $elemento->removeAttribute($atributo->name);
            }
        }

        if ($nombreEtiqueta === 'a') {
            self::limpiarEnlace($elemento);
        }
    }

    private static function limpiarEnlace(\DOMElement $enlace): void
    {
        $href = trim($enlace->getAttribute('href'));

        if ($href === '' || preg_match('#^(https?://|mailto:)#i', $href) !== 1) {
            $enlace->removeAttribute('href');

            return;
        }

        $enlace->setAttribute('rel', 'noopener nofollow ugc');
        $enlace->setAttribute('target', '_blank');
    }
}
