<?php

declare(strict_types=1);

namespace CantaMisa\Http\Middleware;

use CantaMisa\Core\Middleware;
use CantaMisa\Core\Request;
use CantaMisa\Core\Response;

final class SecurityHeadersMiddleware implements Middleware
{
    public function manejar(Request $request, callable $siguiente): Response
    {
        header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; font-src 'self'; img-src 'self' data:; connect-src 'self'; frame-src 'self' https://www.youtube.com https://open.spotify.com");
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header('Permissions-Policy: microphone=(self)');

        return $siguiente($request);
    }
}
