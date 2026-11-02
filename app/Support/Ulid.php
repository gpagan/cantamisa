<?php

declare(strict_types=1);

namespace CantaMisa\Support;

final class Ulid
{
    private const ALFABETO = '0123456789ABCDEFGHJKMNPQRSTVWXYZ';

    public static function generar(): string
    {
        $tiempoMs = (int) floor(microtime(true) * 1000);
        $tiempo = self::codificarTiempo($tiempoMs);
        $aleatorio = self::codificarAleatorio(random_bytes(10));

        return $tiempo . $aleatorio;
    }

    private static function codificarTiempo(int $tiempoMs): string
    {
        $caracteres = '';

        for ($i = 9; $i >= 0; $i--) {
            $caracteres = self::ALFABETO[$tiempoMs % 32] . $caracteres;
            $tiempoMs = intdiv($tiempoMs, 32);
        }

        return $caracteres;
    }

    private static function codificarAleatorio(string $bytes): string
    {
        $bits = '';

        foreach (str_split($bytes) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }

        $bits = str_pad($bits, 80, '0', STR_PAD_RIGHT);
        $caracteres = '';

        for ($i = 0; $i < 16; $i++) {
            $trozo = substr($bits, $i * 5, 5);
            $caracteres .= self::ALFABETO[bindec($trozo)];
        }

        return $caracteres;
    }
}
