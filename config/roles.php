<?php

declare(strict_types=1);

/**
 * Jerarquía de roles de CantaMisa (§5 de CLAUDE.md). El middleware `role:` y
 * las Policies (app/Services/Policies/) se construirán cuando exista algo que
 * proteger (panel admin, revisión, etc.) — por ahora solo se fija el nivel
 * de cada rol para que `usuarios.rol` tenga un significado consistente.
 */
return [
    'visitante' => 0,
    'miembro' => 1,
    'pro' => 2,
    'ministerio' => 2,
    'revisor' => 3,
    'editor' => 4,
    'admin' => 5,
];
