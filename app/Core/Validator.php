<?php

declare(strict_types=1);

namespace CantaMisa\Core;

use CantaMisa\Core\Exceptions\ValidacionException;

final class Validator
{
    /**
     * @param array<string, mixed> $datos
     * @param array<string, string> $reglas Ej: ['email' => 'required|email', 'nombre' => 'required|string|max:100']
     * @return array<string, mixed> los datos validados
     *
     * @throws ValidacionException
     */
    public static function validar(array $datos, array $reglas): array
    {
        $errores = [];
        $validados = [];

        foreach ($reglas as $campo => $reglaLinea) {
            $valor = $datos[$campo] ?? null;
            $reglasCampo = explode('|', $reglaLinea);
            $errorescampo = self::validarCampo($campo, $valor, $reglasCampo);

            if ($errorescampo !== []) {
                $errores[$campo] = $errorescampo;

                continue;
            }

            $validados[$campo] = is_string($valor) ? trim($valor) : $valor;
        }

        if ($errores !== []) {
            throw new ValidacionException($errores);
        }

        return $validados;
    }

    /**
     * @param array<int, string> $reglas
     * @return array<int, string>
     */
    private static function validarCampo(string $campo, mixed $valor, array $reglas): array
    {
        $errores = [];
        $esRequerido = in_array('required', $reglas, true);
        $estaVacio = $valor === null || $valor === '';

        if ($esRequerido && $estaVacio) {
            $errores[] = 'Es obligatorio.';

            return $errores;
        }

        if ($estaVacio) {
            return [];
        }

        foreach ($reglas as $regla) {
            $parametro = null;

            if (str_contains($regla, ':')) {
                [$regla, $parametro] = explode(':', $regla, 2);
            }

            $error = match ($regla) {
                'string' => is_string($valor) ? null : 'Debe ser texto.',
                'array' => is_array($valor) ? null : 'Debe ser una lista.',
                'email' => filter_var($valor, FILTER_VALIDATE_EMAIL) !== false ? null : 'Debe ser un correo válido.',
                'max' => mb_strlen((string) $valor) <= (int) $parametro ? null : "Debe tener como máximo {$parametro} caracteres.",
                'min' => mb_strlen((string) $valor) >= (int) $parametro ? null : "Debe tener al menos {$parametro} caracteres.",
                'in' => in_array($valor, explode(',', (string) $parametro), true) ? null : 'El valor no es válido.',
                'ulid' => is_string($valor) && preg_match('/^[0-9A-HJKMNP-TV-Z]{26}$/', $valor) === 1 ? null : 'El identificador no es válido.',
                default => null,
            };

            if ($error !== null) {
                $errores[] = $error;
            }
        }

        return $errores;
    }
}
