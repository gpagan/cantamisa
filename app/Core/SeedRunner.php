<?php

declare(strict_types=1);

namespace CantaMisa\Core;

final class SeedRunner
{
    public function __construct(
        private readonly Database $db,
        private readonly string $directorioSeeds,
    ) {
    }

    public function ejecutar(): void
    {
        $archivos = glob($this->directorioSeeds . '/*.php') ?: [];
        sort($archivos);

        foreach ($archivos as $archivo) {
            $nombre = basename($archivo, '.php');

            /** @var object{ejecutar: callable} $seed */
            $seed = require $archivo;
            $seed->ejecutar($this->db);

            echo "  Sembrado: {$nombre}\n";
        }

        echo "Listo: datos base sembrados (es seguro volver a ejecutar este comando).\n";
    }
}
