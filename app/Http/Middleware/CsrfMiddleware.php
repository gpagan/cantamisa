<?php

declare(strict_types=1);

namespace CantaMisa\Http\Middleware;

use CantaMisa\Core\Csrf;
use CantaMisa\Core\Exceptions\NoAutorizadoException;
use CantaMisa\Core\Middleware;
use CantaMisa\Core\Request;
use CantaMisa\Core\Response;

final class CsrfMiddleware implements Middleware
{
    private const METODOS_PROTEGIDOS = ['POST', 'PUT', 'PATCH', 'DELETE'];

    public function manejar(Request $request, callable $siguiente): Response
    {
        if (in_array($request->metodo(), self::METODOS_PROTEGIDOS, true)) {
            $token = $request->input('_csrf_token') ?? $request->encabezado('X-CSRF-Token');

            if (!Csrf::verificar(is_string($token) ? $token : null)) {
                throw new NoAutorizadoException('El token CSRF no es válido o expiró.');
            }
        }

        return $siguiente($request);
    }
}
