<?php

declare(strict_types=1);

namespace CantaMisa\Http\Middleware;

use CantaMisa\Core\Middleware;
use CantaMisa\Core\Request;
use CantaMisa\Core\Response;
use CantaMisa\Core\Session;

final class AuthMiddleware implements Middleware
{
    public function manejar(Request $request, callable $siguiente): Response
    {
        if (Session::get('usuario_id') === null) {
            return Response::redireccion(route('auth.login'));
        }

        return $siguiente($request);
    }
}
