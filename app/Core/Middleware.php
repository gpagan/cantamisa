<?php

declare(strict_types=1);

namespace CantaMisa\Core;

interface Middleware
{
    /**
     * @param callable(Request): Response $siguiente
     */
    public function manejar(Request $request, callable $siguiente): Response;
}
