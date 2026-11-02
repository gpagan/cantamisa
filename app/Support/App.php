<?php

declare(strict_types=1);

namespace CantaMisa\Support;

use CantaMisa\Core\Router;

/**
 * Registro mínimo para que los helpers globales (route(), config()) alcancen
 * al Router y a la configuración sin recurrir a variables superglobales.
 * Se rellena una sola vez desde public/index.php.
 */
final class App
{
    private static ?Router $router = null;

    /** @var array<string, array<string, mixed>> */
    private static array $config = [];

    public static function setRouter(Router $router): void
    {
        self::$router = $router;
    }

    public static function router(): Router
    {
        if (self::$router === null) {
            throw new \RuntimeException('El Router aún no ha sido registrado.');
        }

        return self::$router;
    }

    /**
     * @param array<string, array<string, mixed>> $config
     */
    public static function setConfig(array $config): void
    {
        self::$config = $config;
    }

    public static function config(string $clave, mixed $porDefecto = null): mixed
    {
        $segmentos = explode('.', $clave);
        $valor = self::$config;

        foreach ($segmentos as $segmento) {
            if (!is_array($valor) || !array_key_exists($segmento, $valor)) {
                return $porDefecto;
            }

            $valor = $valor[$segmento];
        }

        return $valor;
    }
}
