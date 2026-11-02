<?php

declare(strict_types=1);

use CantaMisa\Core\Env;

return [
    'host' => Env::get('DB_HOST', '127.0.0.1'),
    'puerto' => (int) Env::get('DB_PORT', '3306'),
    'nombre' => Env::get('DB_DATABASE', 'cantamisa'),
    'usuario' => Env::get('DB_USERNAME', 'root'),
    'clave' => Env::get('DB_PASSWORD', ''),
];
