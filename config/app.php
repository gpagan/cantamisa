<?php

declare(strict_types=1);

use CantaMisa\Core\Env;

return [
    'name' => Env::get('APP_NAME', 'CantaMisa'),
    'url' => Env::get('APP_URL', 'http://localhost:8000'),
    'env' => Env::get('APP_ENV', 'production'),
    'debug' => Env::getBool('APP_DEBUG', false),
    'key' => Env::get('APP_KEY', ''),
    'eslogan' => 'Que cada acorde sea oración.',
];
