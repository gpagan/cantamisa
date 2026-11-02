<?php

declare(strict_types=1);

use CantaMisa\Core\Database;
use CantaMisa\Support\Ulid;

/**
 * Un canto de ejemplo para poder ver el catálogo funcionando de punta a
 * punta en este incremento. El contenido ChordPro y los datos del autor son
 * solo de demostración para desarrollo local.
 */
return new class {
    public function ejecutar(Database $db): void
    {
        $slugCanto = 'pescador-de-hombres';
        $existe = $db->scalar('SELECT id FROM cantos WHERE slug = :slug', ['slug' => $slugCanto]);

        if ($existe !== null) {
            return;
        }

        $autorId = $this->autorDemo($db);
        $cantoId = $this->cantoDemo($db, $slugCanto);

        $db->insert('canto_creditos', [
            'canto_id' => $cantoId,
            'autor_id' => $autorId,
            'rol' => 'letra',
            'orden' => 1,
        ]);
        $db->insert('canto_creditos', [
            'canto_id' => $cantoId,
            'autor_id' => $autorId,
            'rol' => 'musica',
            'orden' => 2,
        ]);

        $versionId = $this->versionDemo($db, $cantoId);

        $db->execute(
            'UPDATE cantos SET version_principal_id = :version_id WHERE id = :id',
            ['version_id' => $versionId, 'id' => $cantoId]
        );

        $momentoEntradaId = $db->scalar("SELECT id FROM momentos_liturgicos WHERE slug = 'entrada'");
        $tiempoOrdinarioId = $db->scalar("SELECT id FROM tiempos_liturgicos WHERE slug = 'tiempo-ordinario'");

        if ($momentoEntradaId !== null) {
            $db->insert('canto_momentos', ['canto_id' => $cantoId, 'momento_id' => $momentoEntradaId]);
        }

        if ($tiempoOrdinarioId !== null) {
            $db->insert('canto_tiempos', ['canto_id' => $cantoId, 'tiempo_id' => $tiempoOrdinarioId]);
        }
    }

    private function autorDemo(Database $db): int
    {
        $slug = 'cesareo-gabarain';
        $existente = $db->scalar('SELECT id FROM autores WHERE slug = :slug', ['slug' => $slug]);

        if ($existente !== null) {
            return (int) $existente;
        }

        return $db->insert('autores', [
            'ulid' => Ulid::generar(),
            'nombre' => 'Cesáreo Gabaráin',
            'slug' => $slug,
            'es_verificado' => 0,
            'es_publico' => 1,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    private function cantoDemo(Database $db, string $slug): int
    {
        return $db->insert('cantos', [
            'ulid' => Ulid::generar(),
            'titulo' => 'Pescador de hombres',
            'slug' => $slug,
            'idioma' => 'es',
            'texto_liturgico' => 'no_aplica',
            'cita_biblica' => 'Mt 4, 18-22',
            'estado' => 'publicado',
            'publicado_at' => date('Y-m-d H:i:s'),
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    private function versionDemo(Database $db, int $cantoId): int
    {
        $chordpro = <<<'CHORDPRO'
{title: Pescador de hombres}
{key: D}
{capo: 0}
{tempo: 72}
{start_of_verse: Estrofa 1}
[D]Tú has venido a la [Em]orilla,
no has bus[A]cado ni a sabios ni a [D]ricos,
tan solo quieres que [Em]yo te [A]siga.
{end_of_verse}
{start_of_chorus}
[D]Señor, me has mirado a los [G]ojos,
sonriendo has dicho mi [D]nombre;
en la arena he dejado mi [Em]barca,
junto a ti buscaré otro [A7]mar.
{end_of_chorus}
CHORDPRO;

        return $db->insert('canto_versiones', [
            'ulid' => Ulid::generar(),
            'canto_id' => $cantoId,
            'tipo' => 'oficial',
            'nombre' => 'Versión original',
            'contenido_chordpro' => $chordpro,
            'letra_indexada' => preg_replace('/\[[^\]]+\]/', '', $chordpro),
            'tono' => 'D',
            'capo' => 0,
            'bpm' => 72,
            'dificultad' => 'facil',
            'licencia' => 'uso_liturgico_libre',
            'estado' => 'publicado',
            'es_verificada' => 1,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }
};
