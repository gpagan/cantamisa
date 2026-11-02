<?php

declare(strict_types=1);

use CantaMisa\Core\Database;
use CantaMisa\Support\Ulid;

return new class {
    public function ejecutar(Database $db): void
    {
        $paises = [
            ['Honduras', 'HN'],
            ['Guatemala', 'GT'],
            ['El Salvador', 'SV'],
            ['Nicaragua', 'NI'],
            ['Costa Rica', 'CR'],
            ['Panamá', 'PA'],
            ['México', 'MX'],
            ['Colombia', 'CO'],
            ['Venezuela', 'VE'],
            ['Ecuador', 'EC'],
            ['Perú', 'PE'],
            ['Bolivia', 'BO'],
            ['Chile', 'CL'],
            ['Argentina', 'AR'],
            ['Paraguay', 'PY'],
            ['Uruguay', 'UY'],
            ['Cuba', 'CU'],
            ['República Dominicana', 'DO'],
            ['Puerto Rico', 'PR'],
            ['España', 'ES'],
            ['Estados Unidos', 'US'],
        ];

        foreach ($paises as [$nombre, $codigo]) {
            $existe = $db->scalar('SELECT id FROM paises WHERE codigo_iso2 = :codigo', ['codigo' => $codigo]);

            if ($existe !== null) {
                continue;
            }

            $db->insert('paises', [
                'ulid' => Ulid::generar(),
                'nombre' => $nombre,
                'codigo_iso2' => $codigo,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }
};
