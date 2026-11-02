<?php

declare(strict_types=1);

namespace CantaMisa\Repositories;

use CantaMisa\Core\Database;

final class ListaRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarTodasAdmin(): array
    {
        return $this->db->select(
            "SELECT l.*, (SELECT COUNT(*) FROM lista_items li WHERE li.lista_id = l.id) AS total_cantos
             FROM listas l
             WHERE l.tipo = 'sugerida' AND l.deleted_at IS NULL
             ORDER BY l.fecha_celebracion DESC"
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarPorId(int $id): ?array
    {
        return $this->db->first('SELECT * FROM listas WHERE id = :id AND deleted_at IS NULL', ['id' => $id]);
    }

    /**
     * @return array<string, mixed>|null
     */
    public function buscarPorUlid(string $ulid): ?array
    {
        return $this->db->first('SELECT * FROM listas WHERE ulid = :ulid AND deleted_at IS NULL', ['ulid' => $ulid]);
    }

    /**
     * La próxima misa sugerida con fecha de hoy en adelante; si no hay
     * ninguna programada, la más reciente ya pasada — así el landing nunca
     * queda vacío apenas se crea la primera. Solo 'sugerida': un cancionero
     * personal de otro usuario no pinta en el landing de nadie.
     *
     * @return array<string, mixed>|null
     */
    public function proximaOUltima(string $hoy): ?array
    {
        $proxima = $this->db->first(
            "SELECT * FROM listas WHERE tipo = 'sugerida' AND deleted_at IS NULL AND fecha_celebracion >= :hoy ORDER BY fecha_celebracion ASC LIMIT 1",
            ['hoy' => $hoy]
        );

        if ($proxima !== null) {
            return $proxima;
        }

        return $this->db->first("SELECT * FROM listas WHERE tipo = 'sugerida' AND deleted_at IS NULL ORDER BY fecha_celebracion DESC LIMIT 1");
    }

    /**
     * Los cancioneros de un usuario — "Mis cancioneros" (/cancioneros).
     *
     * @return array<int, array<string, mixed>>
     */
    public function listarPersonalesDe(int $usuarioId): array
    {
        return $this->db->select(
            "SELECT l.*, (SELECT COUNT(*) FROM lista_items li WHERE li.lista_id = l.id) AS total_cantos
             FROM listas l
             WHERE l.tipo = 'personal' AND l.creado_por = :usuario_id AND l.deleted_at IS NULL
             ORDER BY l.created_at DESC",
            ['usuario_id' => $usuarioId]
        );
    }

    /**
     * Scoped por dueño: evita que alguien edite/borre el cancionero de otro
     * con solo cambiar el id en la URL.
     *
     * @return array<string, mixed>|null
     */
    public function buscarPersonalPorId(int $id, int $usuarioId): ?array
    {
        return $this->db->first(
            "SELECT * FROM listas WHERE id = :id AND tipo = 'personal' AND creado_por = :usuario_id AND deleted_at IS NULL",
            ['id' => $id, 'usuario_id' => $usuarioId]
        );
    }

    /**
     * Los cantos de la misa, ordenados por el momento litúrgico que ya tiene
     * asignado cada uno (el de menor `orden`; sin ninguno, va al final) y
     * luego por título. Solo cantos publicados: si uno se archiva después de
     * agregarse a la misa, desaparece aquí en vez de mostrar algo roto.
     *
     * @return array<int, array{id: int, titulo: string, slug: string, tono: ?string, contenido_chordpro: ?string, momento: ?string, autor: ?string}>
     */
    public function itemsDe(int $listaId): array
    {
        return $this->db->select(
            'SELECT c.id, c.titulo, c.slug, cv.tono, cv.contenido_chordpro,
                    mo.nombre AS momento, au.nombre AS autor
             FROM lista_items li
             JOIN cantos c ON c.id = li.canto_id AND c.estado = :estado AND c.deleted_at IS NULL
             LEFT JOIN canto_versiones cv ON cv.id = c.version_principal_id
             LEFT JOIN (
                 SELECT cm.canto_id, m.nombre, m.orden,
                        ROW_NUMBER() OVER (PARTITION BY cm.canto_id ORDER BY m.orden ASC) AS fila
                 FROM canto_momentos cm
                 JOIN momentos_liturgicos m ON m.id = cm.momento_id
             ) mo ON mo.canto_id = c.id AND mo.fila = 1
             LEFT JOIN (
                 SELECT cc.canto_id, a.nombre, cc.orden,
                        ROW_NUMBER() OVER (PARTITION BY cc.canto_id ORDER BY cc.orden ASC) AS fila
                 FROM canto_creditos cc
                 JOIN autores a ON a.id = cc.autor_id
             ) au ON au.canto_id = c.id AND au.fila = 1
             WHERE li.lista_id = :lista_id
             ORDER BY COALESCE(mo.orden, 999), c.titulo ASC',
            ['estado' => 'publicado', 'lista_id' => $listaId]
        );
    }

    /**
     * @return array<int, int> ids de los cantos ya elegidos (para marcar el formulario de edición)
     */
    public function cantoIdsDe(int $listaId): array
    {
        return array_map(
            static fn (array $fila): int => (int) $fila['canto_id'],
            $this->db->select('SELECT canto_id FROM lista_items WHERE lista_id = :id', ['id' => $listaId])
        );
    }

    /**
     * En qué otra misa (ya pasada) se usó cada canto, la más reciente. Sirve
     * para el formulario de /admin/listas: evita repetir sin querer un canto
     * que ya se cantó hace poco. `$exceptoListaId` excluye la misa que se
     * está editando (si no, se marcaría a sí misma como "uso anterior").
     * Solo 'sugerida': un cancionero personal de un usuario no cuenta como
     * "ya se cantó" para la misa oficial de otro.
     *
     * @return array<int, array{titulo: string, fecha: string}> canto_id => última misa pasada que lo usó
     */
    public function usosPasadosPorCanto(string $hoy, int $exceptoListaId = 0): array
    {
        $filas = $this->db->select(
            "SELECT li.canto_id, l.titulo, l.fecha_celebracion
             FROM lista_items li
             JOIN listas l ON l.id = li.lista_id
             WHERE l.tipo = 'sugerida' AND l.deleted_at IS NULL AND l.fecha_celebracion < :hoy AND l.id != :excepto
             ORDER BY l.fecha_celebracion DESC",
            ['hoy' => $hoy, 'excepto' => $exceptoListaId]
        );

        $usos = [];
        foreach ($filas as $fila) {
            $cantoId = (int) $fila['canto_id'];
            // La primera fila que aparece para cada canto ya es la más
            // reciente (el ORDER BY es descendente) — las siguientes son
            // usos más viejos del mismo canto y no interesan aquí.
            $usos[$cantoId] ??= ['titulo' => (string) $fila['titulo'], 'fecha' => (string) $fila['fecha_celebracion']];
        }

        return $usos;
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function crear(array $datos): int
    {
        return $this->db->insert('listas', $datos);
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function actualizar(int $id, array $datos): void
    {
        $datos['updated_at'] = date('Y-m-d H:i:s');
        $asignaciones = implode(', ', array_map(static fn (string $c): string => "{$c} = :{$c}", array_keys($datos)));

        $this->db->execute("UPDATE listas SET {$asignaciones} WHERE id = :id", [...$datos, 'id' => $id]);
    }

    public function eliminar(int $id): void
    {
        $this->db->execute(
            'UPDATE listas SET deleted_at = :ahora WHERE id = :id',
            ['ahora' => date('Y-m-d H:i:s'), 'id' => $id]
        );
    }

    /**
     * @param array<int, int> $cantoIds
     */
    public function reemplazarCantos(int $listaId, array $cantoIds): void
    {
        $this->db->execute('DELETE FROM lista_items WHERE lista_id = :id', ['id' => $listaId]);

        foreach ($cantoIds as $cantoId) {
            $this->db->insert('lista_items', ['lista_id' => $listaId, 'canto_id' => $cantoId]);
        }
    }
}
