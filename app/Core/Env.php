<?php

declare(strict_types=1);

namespace CantaMisa\Core;

final class Env
{
    /** @var array<string, string> */
    private static array $valores = [];

    private static bool $cargado = false;

    public static function load(string $rutaArchivo): void
    {
        if (self::$cargado) {
            return;
        }

        self::$cargado = true;

        if (!is_file($rutaArchivo)) {
            return;
        }

        $lineas = file($rutaArchivo, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        foreach ($lineas as $linea) {
            $linea = trim($linea);

            if ($linea === '' || str_starts_with($linea, '#')) {
                continue;
            }

            if (!str_contains($linea, '=')) {
                continue;
            }

            [$clave, $valor] = explode('=', $linea, 2);
            $clave = trim($clave);
            $valor = trim($valor);

            if (
                (str_starts_with($valor, '"') && str_ends_with($valor, '"'))
                || (str_starts_with($valor, "'") && str_ends_with($valor, "'"))
            ) {
                $valor = substr($valor, 1, -1);
            }

            self::$valores[$clave] = $valor;
        }
    }

    public static function get(string $clave, ?string $porDefecto = null): ?string
    {
        return self::$valores[$clave] ?? $porDefecto;
    }

    public static function getBool(string $clave, bool $porDefecto = false): bool
    {
        $valor = self::get($clave);

        if ($valor === null) {
            return $porDefecto;
        }

        return in_array(strtolower($valor), ['1', 'true', 'si', 'sí', 'yes'], true);
    }
}
