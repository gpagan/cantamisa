<?php

declare(strict_types=1);

namespace CantaMisa\Support;

final class Slug
{
    public static function generar(string $texto): string
    {
        $texto = trim($texto);
        $texto = self::quitarAcentos($texto);
        $texto = strtolower($texto);
        $texto = preg_replace('/[^a-z0-9]+/', '-', $texto) ?? '';

        return trim($texto, '-');
    }

    /**
     * Transliteración con tabla propia, no con iconv('ASCII//TRANSLIT').
     *
     * El comportamiento de //TRANSLIT depende del sistema: en Linux «México»
     * sale «Mexico», pero en Windows sale «M?xico» o «M'eexico» y el guion
     * resulting se colaba en el slug (m-exico, b-elgica, canad-a). Con esta
     * tabla el resultado es idéntico en cualquier servidor.
     */
    private static function quitarAcentos(string $texto): string
    {
        static $mapa = [
            'á' => 'a', 'à' => 'a', 'ä' => 'a', 'â' => 'a', 'ã' => 'a', 'å' => 'a', 'ā' => 'a',
            'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e', 'ē' => 'e', 'ė' => 'e',
            'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'î' => 'i', 'ī' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ö' => 'o', 'ô' => 'o', 'õ' => 'o', 'ø' => 'o', 'ō' => 'o',
            'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'û' => 'u', 'ū' => 'u',
            'ñ' => 'n', 'ń' => 'n',
            'ý' => 'y', 'ÿ' => 'y',
            'ç' => 'c', 'ć' => 'c', 'č' => 'c',
            'š' => 's', 'ś' => 's',
            'ž' => 'z', 'ź' => 'z', 'ż' => 'z',
            'ł' => 'l', 'ľ' => 'l',
            'ř' => 'r', 'ę' => 'e', 'ě' => 'e', 'ď' => 'd', 'ť' => 't', 'ů' => 'u', 'ğ' => 'g',
            'þ' => 'th', 'ð' => 'd', 'æ' => 'ae', 'œ' => 'oe', 'ß' => 'ss',
        ];

        // La tabla está en minúsculas: se baja el texto con mb_strtolower porque
        // strtolower() de PHP 8 solo toca ASCII y «É» o «Å» llegarían sin
        // traducir. mbstring ya es requisito del validador del proyecto.
        if (function_exists('mb_strtolower')) {
            $texto = mb_strtolower($texto, 'UTF-8');
        }

        return strtr($texto, $mapa);
    }
}
