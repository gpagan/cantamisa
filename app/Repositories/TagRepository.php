<?php

declare(strict_types=1);

namespace CantaMisa\Repositories;

use CantaMisa\Core\Database;
use CantaMisa\Support\Slug;

/**
 * Tags temáticos de los cantos: misericordia, envío, fe, María, vocación…
 *
 * Son un eje distinto al momento y al tiempo litúrgicos: aquellos dicen
 * *cuándo* se canta el canto, estos *de qué trata*.
 */
final class TagRepository
{
    private const MAX_NOMBRE = 60;
    private const MAX_TAGS_POR_CANTO = 12;

    public function __construct(private readonly Database $db)
    {
    }

    /**
     * Todos los tags, con la cantidad de cantos que los usan. El orden por uso
     * ayuda a que las sugerencias del formulario ofrezcan primero lo habitual.
     *
     * @return array<int, array{id: int, nombre: string, slug: string, usos: int}>
     */
    public function listar(?string $busqueda = null): array
    {
        if ($busqueda === null || trim($busqueda) === '') {
            return $this->db->select(
                'SELECT t.id, t.nombre, t.slug, COUNT(ct.canto_id) AS usos
                 FROM tags t
                 LEFT JOIN canto_tags ct ON ct.tag_id = t.id
                 GROUP BY t.id, t.nombre, t.slug
                 ORDER BY usos DESC, t.nombre ASC'
            );
        }

        return $this->db->select(
            'SELECT t.id, t.nombre, t.slug, COUNT(ct.canto_id) AS usos
             FROM tags t
             LEFT JOIN canto_tags ct ON ct.tag_id = t.id
             WHERE t.nombre LIKE :q
             GROUP BY t.id, t.nombre, t.slug
             ORDER BY usos DESC, t.nombre ASC',
            ['q' => '%' . trim($busqueda) . '%']
        );
    }

    public function contarTodos(): int
    {
        return (int) $this->db->scalar('SELECT COUNT(*) FROM tags');
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarPorId(int $id): ?array
    {
        return $this->db->first('SELECT * FROM tags WHERE id = :id', ['id' => $id]);
    }

    public function existeSlug(string $slug, ?int $exceptoId = null): bool
    {
        if ($exceptoId !== null) {
            return $this->db->scalar(
                'SELECT id FROM tags WHERE slug = :slug AND id != :id',
                ['slug' => $slug, 'id' => $exceptoId]
            ) !== null;
        }

        return $this->db->scalar('SELECT id FROM tags WHERE slug = :slug', ['slug' => $slug]) !== null;
    }

    public function contarCantosQueLoUsan(int $id): int
    {
        return (int) $this->db->scalar('SELECT COUNT(*) FROM canto_tags WHERE tag_id = :id', ['id' => $id]);
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function crear(array $datos): int
    {
        return $this->db->insert('tags', $datos);
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function actualizar(int $id, array $datos): void
    {
        $datos['updated_at'] = date('Y-m-d H:i:s');
        $asignaciones = implode(', ', array_map(static fn (string $c): string => "{$c} = :{$c}", array_keys($datos)));

        $this->db->execute("UPDATE tags SET {$asignaciones} WHERE id = :id", [...$datos, 'id' => $id]);
    }

    public function eliminar(int $id): void
    {
        $this->db->execute('DELETE FROM tags WHERE id = :id', ['id' => $id]);
    }

    /**
     * Nombres sueltos, para rellenar el <datalist> del formulario sin instalar
     * JavaScript.
     *
     * @return array<int, string>
     */
    public function nombres(): array
    {
        return array_column($this->listar(), 'nombre');
    }

    /**
     * @return array<int, string> nombres de los tags de un canto
     */
    public function deCanto(int $cantoId): array
    {
        $filas = $this->db->select(
            'SELECT t.nombre FROM canto_tags ct
             JOIN tags t ON t.id = ct.tag_id
             WHERE ct.canto_id = :canto_id
             ORDER BY t.nombre ASC',
            ['canto_id' => $cantoId]
        );

        return array_map(static fn (array $fila): string => (string) $fila['nombre'], $filas);
    }

    /**
     * Traduce los nombres escritos por el administrador a ids, creando el tag
     * si no existía todavía.
     *
     * La clave de deduplicación es el slug, así que «Misericordia»,
     * «misericordia» y «misericórdia» terminan siendo el mismo tag. La escritura
     * va en la transacción del service: si el resto del guardado falla, el tag
     * nuevo tampoco queda.
     *
     * @param array<int, string> $nombres
     * @return array<int, int> ids, en el orden en que se enviaron
     */
    public function idsDesdeNombres(array $nombres, ?int $creadoPor = null): array
    {
        $ids = [];
        $vistos = [];

        foreach ($nombres as $nombre) {
            $nombre = $this->normalizar($nombre);

            if ($nombre === '' || isset($vistos[$nombre])) {
                continue;
            }

            $vistos[$nombre] = true;
            $id = $this->crearOEncontrar($nombre, $creadoPor);
            $ids[] = $id;

            if (count($ids) >= self::MAX_TAGS_POR_CANTO) {
                break;
            }
        }

        return $ids;
    }

    /**
     * @param array<int, int> $tagIds
     */
    public function reemplazarDeCanto(int $cantoId, array $tagIds): void
    {
        $this->db->execute('DELETE FROM canto_tags WHERE canto_id = :canto_id', ['canto_id' => $cantoId]);

        foreach (array_unique(array_map('intval', $tagIds)) as $tagId) {
            if ($tagId > 0) {
                $this->db->execute(
                    'INSERT INTO canto_tags (canto_id, tag_id) VALUES (:canto_id, :tag_id)',
                    ['canto_id' => $cantoId, 'tag_id' => $tagId]
                );
            }
        }
    }

    /**
     * @return array<int, int> ids de los cantos con un tag concreto
     */
    public function cantosConTag(int $tagId): array
    {
        $filas = $this->db->select('SELECT canto_id FROM canto_tags WHERE tag_id = :tag_id', ['tag_id' => $tagId]);

        return array_map(static fn (array $fila): int => (int) $fila['canto_id'], $filas);
    }

    /**
     * Deja el nombre presentable: minúsculas y espacios colapsados, pero con
     * las tildes y la ñ intactas, que un tag temático sí debe llevar
     * («alegría», «niñez»).
     */
    public function normalizar(string $nombre): string
    {
        $nombre = trim($nombre);
        $nombre = preg_replace('/\s+/u', ' ', $nombre) ?? $nombre;

        if ($nombre === '') {
            return '';
        }

        // 60 caracteres es el límite de la columna, contando de forma
        // aproximada pero nunca partiendo una letra a la mitad.
        if (function_exists('mb_substr')) {
            return mb_substr($nombre, 0, self::MAX_NOMBRE);
        }

        return substr($nombre, 0, self::MAX_NOMBRE);
    }

    /**
     * Busca por slug y, si no está, crea el tag. Devuelve siempre el id.
     */
    private function crearOEncontrar(string $nombre, ?int $creadoPor): int
    {
        $slug = Slug::generar($nombre);

        // Si el texto no deja nada aprovechable para el slug (puro emoji o
        // símbolos) se guarda igual con un slug derivado del id.
        if ($slug === '') {
            $slug = 'tag-' . bin2hex(random_bytes(6));
        }

        $existente = $this->db->scalar('SELECT id FROM tags WHERE slug = :slug', ['slug' => $slug]);

        if ($existente !== null) {
            return (int) $existente;
        }

        $ahora = date('Y-m-d H:i:s');

        $this->db->execute(
            'INSERT INTO tags (nombre, slug, creado_por, created_at, updated_at)
             VALUES (:nombre, :slug, :creado_por, :created_at, :updated_at)',
            [
                'nombre' => $nombre,
                'slug' => $slug,
                'creado_por' => $creadoPor,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]
        );

        return (int) $this->db->scalar('SELECT id FROM tags WHERE slug = :slug', ['slug' => $slug]);
    }
}
