<?php

declare(strict_types=1);

namespace CantaMisa\Http\Middleware;

use CantaMisa\Core\Exceptions\NoAutorizadoException;
use CantaMisa\Core\Middleware;
use CantaMisa\Core\Request;
use CantaMisa\Core\Response;
use CantaMisa\Core\Session;

/**
 * Compara por nivel jerárquico (§5 de CLAUDE.md): "role:editor" deja pasar
 * también a "admin", no solo a "editor" exacto.
 */
final class RoleMiddleware implements Middleware
{
    public function __construct(private readonly string $rolRequerido)
    {
    }

    public function manejar(Request $request, callable $siguiente): Response
    {
        $niveles = config('roles', []);
        $rolActual = (string) Session::get('usuario_rol', 'visitante');

        $nivelActual = $niveles[$rolActual] ?? -1;
        $nivelRequerido = $niveles[$this->rolRequerido] ?? PHP_INT_MAX;

        if ($nivelActual < $nivelRequerido) {
            throw new NoAutorizadoException('No tienes permiso para acceder a esta sección.');
        }

        return $siguiente($request);
    }
}
