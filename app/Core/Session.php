<?php

declare(strict_types=1);

namespace CantaMisa\Core;

final class Session
{
    public static function iniciar(bool $esHttps): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'secure' => $esHttps,
            'samesite' => 'Lax',
        ]);

        session_name('cantamisa_session');
        session_start();
    }

    public static function regenerar(): void
    {
        session_regenerate_id(true);
    }

    public static function set(string $clave, mixed $valor): void
    {
        $_SESSION[$clave] = $valor;
    }

    public static function get(string $clave, mixed $porDefecto = null): mixed
    {
        return $_SESSION[$clave] ?? $porDefecto;
    }

    public static function olvidar(string $clave): void
    {
        unset($_SESSION[$clave]);
    }

    /**
     * Mensaje de un solo uso: se guarda en la redirección y se lee una única
     * vez en la siguiente página. Sin esto, guardar un formulario largo que
     * falla la validación perdería todo lo que el administrador escribió, y
     * sin un aviso de éxito nadie confirmaría que el guardado ocurrió.
     *
     * @param array<string, mixed>|string $mensajes
     */
    public static function flash(string $clave, array|string $mensajes): void
    {
        $_SESSION['_flash'][$clave] = $mensajes;
    }

    /**
     * @return array<string, mixed>|string|null se consume: la segunda llamada
     *         a la misma clave ya devuelve null
     */
    public static function leerFlash(string $clave): array|string|null
    {
        $valor = $_SESSION['_flash'][$clave] ?? null;
        unset($_SESSION['_flash'][$clave]);

        return $valor;
    }

    public static function destruir(): void
    {
        $_SESSION = [];
        session_destroy();
    }
}
