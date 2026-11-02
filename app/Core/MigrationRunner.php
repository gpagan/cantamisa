<?php

declare(strict_types=1);

namespace CantaMisa\Core;

final class MigrationRunner
{
    public function __construct(
        private readonly Database $db,
        private readonly string $directorioMigraciones,
    ) {
    }

    public function migrar(): void
    {
        $this->asegurarTablaDeControl();

        $archivos = $this->archivosDeMigracion();
        $yaEjecutadas = $this->migracionesEjecutadas();
        $lote = ((int) ($this->db->scalar('SELECT MAX(lote) FROM migraciones') ?? 0)) + 1;
        $pendientes = 0;

        foreach ($archivos as $archivo) {
            $nombre = basename($archivo, '.php');

            if (in_array($nombre, $yaEjecutadas, true)) {
                continue;
            }

            /** @var object{arriba: callable} $migracion */
            $migracion = require $archivo;
            $migracion->arriba($this->db);

            $this->db->insert('migraciones', [
                'migracion' => $nombre,
                'lote' => $lote,
                'ejecutada_at' => date('Y-m-d H:i:s'),
            ]);

            echo "  Migrada: {$nombre}\n";
            $pendientes++;
        }

        echo $pendientes > 0
            ? "Listo: {$pendientes} migración(es) aplicada(s).\n"
            : "No había migraciones pendientes.\n";
    }

    private function asegurarTablaDeControl(): void
    {
        $this->db->execute(
            'CREATE TABLE IF NOT EXISTS migraciones (
                id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                migracion VARCHAR(255) NOT NULL UNIQUE,
                lote INT UNSIGNED NOT NULL,
                ejecutada_at DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
        );
    }

    /**
     * @return array<int, string>
     */
    private function archivosDeMigracion(): array
    {
        $archivos = glob($this->directorioMigraciones . '/*.php') ?: [];
        sort($archivos);

        return $archivos;
    }

    /**
     * @return array<int, string>
     */
    private function migracionesEjecutadas(): array
    {
        return array_column($this->db->select('SELECT migracion FROM migraciones'), 'migracion');
    }
}
