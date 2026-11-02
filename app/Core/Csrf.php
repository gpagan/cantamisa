<?php

declare(strict_types=1);

namespace CantaMisa\Core;

final class Csrf
{
    private const CLAVE_SESION = '_csrf_token';

    public static function token(): string
    {
        $token = Session::get(self::CLAVE_SESION);

        if (!is_string($token)) {
            $token = bin2hex(random_bytes(32));
            Session::set(self::CLAVE_SESION, $token);
        }

        return $token;
    }

    public static function verificar(?string $tokenRecibido): bool
    {
        $tokenSesion = Session::get(self::CLAVE_SESION);

        if (!is_string($tokenSesion) || !is_string($tokenRecibido)) {
            return false;
        }

        return hash_equals($tokenSesion, $tokenRecibido);
    }
}
