<?php

declare(strict_types=1);

namespace CantaMisa\Services;

use CantaMisa\Core\Exceptions\NoEncontradoException;
use CantaMisa\Core\Exceptions\ValidacionException;
use CantaMisa\Repositories\TagRepository;
use CantaMisa\Support\Slug;

/**
 * CRUD del catálogo de tags. Distinto de TagRepository::idsDesdeNombres(), que
 * el formulario de cantos usa para crear un tag al vuelo si no existía: aquí
 * el administrador gestiona el catálogo a propósito, así que un nombre
 * duplicado es un error y no un alta silenciosa.
 */
final class TagAdminService
{
    public function __construct(private readonly TagRepository $tags)
    {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarTodos(?string $busqueda = null): array
    {
        return $this->tags->listar($busqueda);
    }

    public function contarTodos(): int
    {
        return $this->tags->contarTodos();
    }

    /**
     * @return array<string, mixed>
     */
    public function obtener(int $id): array
    {
        $fila = $this->tags->buscarPorId($id);

        if ($fila === null) {
            throw new NoEncontradoException("El tag #{$id} no existe.");
        }

        return $fila;
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function crear(array $datos, ?int $creadoPor): int
    {
        $nombre = $this->tags->normalizar((string) ($datos['nombre'] ?? ''));

        if ($nombre === '') {
            throw new ValidacionException(['nombre' => ['Es obligatorio.']]);
        }

        $slug = $this->generarSlug($nombre);

        if ($this->tags->existeSlug($slug)) {
            throw new ValidacionException(['nombre' => ['Ya existe un tag con ese nombre.']]);
        }

        $ahora = date('Y-m-d H:i:s');

        return $this->tags->crear([
            'nombre' => $nombre,
            'slug' => $slug,
            'creado_por' => $creadoPor,
            'created_at' => $ahora,
            'updated_at' => $ahora,
        ]);
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function actualizar(int $id, array $datos): void
    {
        $existente = $this->obtener($id);
        $nombre = $this->tags->normalizar((string) ($datos['nombre'] ?? ''));

        if ($nombre === '') {
            throw new ValidacionException(['nombre' => ['Es obligatorio.']]);
        }

        $slug = (string) $existente['slug'];

        if ($nombre !== $existente['nombre']) {
            $slug = $this->generarSlug($nombre);

            if ($this->tags->existeSlug($slug, $id)) {
                throw new ValidacionException(['nombre' => ['Ya existe otro tag con ese nombre.']]);
            }
        }

        $this->tags->actualizar($id, ['nombre' => $nombre, 'slug' => $slug]);
    }

    public function eliminar(int $id): void
    {
        $this->obtener($id);
        $totalEnUso = $this->tags->contarCantosQueLoUsan($id);

        if ($totalEnUso > 0) {
            $plural = $totalEnUso === 1 ? 'canto usa' : 'cantos usan';

            throw new ValidacionException([
                'tag' => ["No se puede eliminar: {$totalEnUso} {$plural} este tag. Quítaselo primero a esos cantos."],
            ]);
        }

        $this->tags->eliminar($id);
    }

    private function generarSlug(string $nombre): string
    {
        $slug = Slug::generar($nombre);

        // Un nombre de puros símbolos o emoji no deja nada aprovechable para
        // el slug: se guarda igual con uno derivado al azar.
        return $slug !== '' ? $slug : 'tag-' . bin2hex(random_bytes(6));
    }
}
