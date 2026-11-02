<?php

declare(strict_types=1);

use CantaMisa\Core\Database;
use CantaMisa\Support\Slug;
use CantaMisa\Support\Ulid;

/**
 * Catálogo de países de América y Europa con su bandera local
 * (public/assets/img/banderas/{iso2}.svg — ver CREDITOS.md en esa carpeta).
 *
 * Es idempotente: inserta lo que falte y completa/actualiza el continente, el
 * nombre en inglés, el ISO-3 y el slug de lo que ya existía (los 21 países del
 * seed 0001). Volver a ejecutar `php bin/cm seed` es seguro.
 */
return new class {
    /**
     * @return array<int, array{0: string, 1: string, 2: string, 3: string}>
     *         [nombre en español, nombre en inglés, ISO-2, ISO-3]
     */
    private function paises(): array
    {
        return [
            // ---- América del Norte ----
            ['México', 'Mexico', 'MX', 'MEX'],
            ['Canadá', 'Canada', 'CA', 'CAN'],
            ['Estados Unidos', 'United States', 'US', 'USA'],

            // ---- América Central ----
            ['Guatemala', 'Guatemala', 'GT', 'GTM'],
            ['El Salvador', 'El Salvador', 'SV', 'SLV'],
            ['Honduras', 'Honduras', 'HN', 'HND'],
            ['Nicaragua', 'Nicaragua', 'NI', 'NIC'],
            ['Costa Rica', 'Costa Rica', 'CR', 'CRI'],
            ['Panamá', 'Panama', 'PA', 'PAN'],

            // ---- Caribe ----
            ['Antigua y Barbuda', 'Antigua and Barbuda', 'AG', 'ATG'],
            ['Bahamas', 'Bahamas', 'BS', 'BHS'],
            ['Barbados', 'Barbados', 'BB', 'BRB'],
            ['Cuba', 'Cuba', 'CU', 'CUB'],
            ['Dominica', 'Dominica', 'DM', 'DMA'],
            ['República Dominicana', 'Dominican Republic', 'DO', 'DOM'],
            ['Granada', 'Grenada', 'GD', 'GRD'],
            ['Haití', 'Haiti', 'HT', 'HTI'],
            ['Jamaica', 'Jamaica', 'JM', 'JAM'],
            ['San Cristóbal y Nieves', 'Saint Kitts and Nevis', 'KN', 'KNA'],
            ['Santa Lucía', 'Saint Lucia', 'LC', 'LCA'],
            ['San Vicente y las Granadinas', 'Saint Vincent and the Grenadines', 'VC', 'VCT'],
            ['Trinidad y Tobago', 'Trinidad and Tobago', 'TT', 'TTO'],
            ['Puerto Rico', 'Puerto Rico', 'PR', 'PRI'],

            // ---- América del Sur ----
            ['Argentina', 'Argentina', 'AR', 'ARG'],
            ['Bolivia', 'Bolivia', 'BO', 'BOL'],
            ['Brasil', 'Brazil', 'BR', 'BRA'],
            ['Chile', 'Chile', 'CL', 'CHL'],
            ['Colombia', 'Colombia', 'CO', 'COL'],
            ['Ecuador', 'Ecuador', 'EC', 'ECU'],
            ['Guyana', 'Guyana', 'GY', 'GUY'],
            ['Paraguay', 'Paraguay', 'PY', 'PRY'],
            ['Perú', 'Peru', 'PE', 'PER'],
            ['Surinam', 'Suriname', 'SR', 'SUR'],
            ['Uruguay', 'Uruguay', 'UY', 'URY'],
            ['Venezuela', 'Venezuela', 'VE', 'VEN'],

            // ---- Europa ----
            ['Albania', 'Albania', 'AL', 'ALB'],
            ['Andorra', 'Andorra', 'AD', 'AND'],
            ['Austria', 'Austria', 'AT', 'AUT'],
            ['Bielorrusia', 'Belarus', 'BY', 'BLR'],
            ['Bélgica', 'Belgium', 'BE', 'BEL'],
            ['Bosnia y Herzegovina', 'Bosnia and Herzegovina', 'BA', 'BIH'],
            ['Bulgaria', 'Bulgaria', 'BG', 'BGR'],
            ['Croacia', 'Croatia', 'HR', 'HRV'],
            ['Chipre', 'Cyprus', 'CY', 'CYP'],
            ['República Checa', 'Czechia', 'CZ', 'CZE'],
            ['Dinamarca', 'Denmark', 'DK', 'DNK'],
            ['Estonia', 'Estonia', 'EE', 'EST'],
            ['Finlandia', 'Finland', 'FI', 'FIN'],
            ['Francia', 'France', 'FR', 'FRA'],
            ['Alemania', 'Germany', 'DE', 'DEU'],
            ['Gibraltar', 'Gibraltar', 'GI', 'GIB'],
            ['Grecia', 'Greece', 'GR', 'GRC'],
            ['Hungría', 'Hungary', 'HU', 'HUN'],
            ['Islas Feras', 'Faroe Islands', 'FO', 'FRO'],
            ['Isla de Man', 'Isle of Man', 'IM', 'IMN'],
            ['Islas Åland', 'Åland Islands', 'AX', 'ALA'],
            ['Islandia', 'Iceland', 'IS', 'ISL'],
            ['Irlanda', 'Ireland', 'IE', 'IRL'],
            ['Italia', 'Italy', 'IT', 'ITA'],
            ['Kosovo', 'Kosovo', 'XK', 'XKX'],
            ['Letonia', 'Latvia', 'LV', 'LVA'],
            ['Liechtenstein', 'Liechtenstein', 'LI', 'LIE'],
            ['Lituania', 'Lithuania', 'LT', 'LTU'],
            ['Luxemburgo', 'Luxembourg', 'LU', 'LUX'],
            ['Malta', 'Malta', 'MT', 'MLT'],
            ['Moldavia', 'Moldova', 'MD', 'MDA'],
            ['Mónaco', 'Monaco', 'MC', 'MCO'],
            ['Montenegro', 'Montenegro', 'ME', 'MNE'],
            ['Países Bajos', 'Netherlands', 'NL', 'NLD'],
            ['Macedonia del Norte', 'North Macedonia', 'MK', 'MKD'],
            ['Noruega', 'Norway', 'NO', 'NOR'],
            ['Polonia', 'Poland', 'PL', 'POL'],
            ['Portugal', 'Portugal', 'PT', 'PRT'],
            ['Rumanía', 'Romania', 'RO', 'ROU'],
            ['Rusia', 'Russia', 'RU', 'RUS'],
            ['San Marino', 'San Marino', 'SM', 'SMR'],
            ['Serbia', 'Serbia', 'RS', 'SRB'],
            ['Eslovaquia', 'Slovakia', 'SK', 'SVK'],
            ['Eslovenia', 'Slovenia', 'SI', 'SVN'],
            ['España', 'Spain', 'ES', 'ESP'],
            ['Suecia', 'Sweden', 'SE', 'SWE'],
            ['Suiza', 'Switzerland', 'CH', 'CHE'],
            ['Ucrania', 'Ukraine', 'UA', 'UKR'],
            ['Reino Unido', 'United Kingdom', 'GB', 'GBR'],
            ['Ciudad del Vaticano', 'Vatican City', 'VA', 'VAT'],
        ];
    }

    /**
     * Los códigos ISO-2 de Europa (más los territorios europeos que se incluyen
     * en el catálogo). Lo que no está en esta lista es América.
     *
     * @var array<int, string>
     */
    private const EUROPA = [
        'AL', 'AD', 'AT', 'BY', 'BE', 'BA', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR', 'DE',
        'GI', 'GR', 'HU', 'FO', 'IM', 'AX', 'IS', 'IE', 'IT', 'XK', 'LV', 'LI', 'LT', 'LU', 'MT',
        'MD', 'MC', 'ME', 'NL', 'MK', 'NO', 'PL', 'PT', 'RO', 'RU', 'SM', 'RS', 'SK', 'SI', 'ES',
        'SE', 'CH', 'UA', 'GB', 'VA',
    ];

    public function ejecutar(Database $db): void
    {
        $ahora = date('Y-m-d H:i:s');
        $ordenPorContinente = [];
        $insertados = 0;
        $actualizados = 0;

        foreach ($this->paises() as [$nombre, $nombreEn, $iso2, $iso3]) {
            $continente = in_array($iso2, self::EUROPA, true) ? 'europa' : 'america';
            $ordenPorContinente[$continente] = ($ordenPorContinente[$continente] ?? 0) + 1;
            $orden = $ordenPorContinente[$continente];

            $existente = $db->first('SELECT id FROM paises WHERE codigo_iso2 = :codigo', ['codigo' => $iso2]);
            $idExistente = $existente === null ? null : (int) $existente['id'];
            $slug = $this->slugLibre($db, Slug::generar($nombre), $idExistente);

            if ($existente === null) {
                $db->insert('paises', [
                    'ulid' => Ulid::generar(),
                    'nombre' => $nombre,
                    'nombre_en' => $nombreEn,
                    'codigo_iso2' => $iso2,
                    'codigo_iso3' => $iso3,
                    'slug' => $slug,
                    'continente' => $continente,
                    'bandera' => null,
                    'es_activo' => 1,
                    'orden' => $orden,
                    'created_at' => $ahora,
                    'updated_at' => $ahora,
                ]);
                $insertados++;

                continue;
            }

            $db->execute(
                'UPDATE paises
                 SET nombre = :nombre,
                     nombre_en = :nombre_en,
                     codigo_iso3 = :codigo_iso3,
                     slug = :slug,
                     continente = :continente,
                     orden = :orden,
                     updated_at = :ahora
                 WHERE id = :id',
                [
                    'nombre' => $nombre,
                    'nombre_en' => $nombreEn,
                    'codigo_iso3' => $iso3,
                    'slug' => $slug,
                    'continente' => $continente,
                    'orden' => $orden,
                    'ahora' => $ahora,
                    'id' => (int) $existente['id'],
                ]
            );
            $actualizados++;
        }

        echo "  → países: {$insertados} nuevos, {$actualizados} actualizados (América y Europa)\n";
    }

    /**
     * Un slug que no choque con otro país ya registrado. Se excluye el propio
     * país que se está actualizando: si su slug ya era correcto, debe
     * conservarse en vez de ganar un sufijo -2.
     */
    private function slugLibre(Database $db, string $base, ?int $exceptoId = null): string
    {
        $slug = $base;
        $sufijo = 2;

        while ($this->slugTomado($db, $slug, $exceptoId)) {
            $slug = $base . '-' . $sufijo;
            $sufijo++;
        }

        return $slug;
    }

    private function slugTomado(Database $db, string $slug, ?int $exceptoId): bool
    {
        if ($exceptoId !== null) {
            return $db->scalar(
                'SELECT id FROM paises WHERE slug = :slug AND id != :id',
                ['slug' => $slug, 'id' => $exceptoId]
            ) !== null;
        }

        return $db->scalar('SELECT id FROM paises WHERE slug = :slug', ['slug' => $slug]) !== null;
    }
};
