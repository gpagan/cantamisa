<?php

declare(strict_types=1);

namespace CantaMisa\Services;

use CantaMisa\Core\Exceptions\NoEncontradoException;
use CantaMisa\Core\Exceptions\ValidacionException;
use CantaMisa\Repositories\CategoriaBlogRepository;
use CantaMisa\Support\Slug;

final class CategoriaBlogAdminService
{
    public function __construct(private readonly CategoriaBlogRepository $categorias)
    {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarTodas(?string $busqueda = null): array
    {
        return $this->categorias->listarTodas($busqueda);
    }

    public function contarTodas(): int
    {
        return $this->categorias->contarTodas();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarTodasConConteo(?string $busqueda = null): array
    {
        return $this->categorias->listarTodasConConteo($busqueda);
    }

    /**
     * @return array{totalCategorias: int, categoriasEnUso: int, articulosClasificados: int}
     */
    public function resumenUso(): array
    {
        return $this->categorias->resumenUso();
    }

    /**
     * @return array<string, mixed>
     */
    public function obtener(int $id): array
    {
        $fila = $this->categorias->buscarPorId($id);

        if ($fila === null) {
            throw new NoEncontradoException("La categoría #{$id} no existe.");
        }

        return $fila;
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function crear(array $datos): int
    {
        $ahora = date('Y-m-d H:i:s');

        return $this->categorias->crear([
            'nombre' => $datos['nombre'],
            'slug' => $this->generarSlugUnico((string) $datos['nombre']),
            'orden' => $this->categorias->siguienteOrden(),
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

        $slug = $existente['slug'];
        if ($datos['nombre'] !== $existente['nombre']) {
            $slug = $this->generarSlugUnico((string) $datos['nombre'], $id);
        }

        $this->categorias->actualizar($id, [
            'nombre' => $datos['nombre'],
            'slug' => $slug,
            'orden' => (int) $datos['orden'],
        ]);
    }

    public function eliminar(int $id): void
    {
        $this->obtener($id);
        $totalEnUso = $this->categorias->contarArticulosQueLaUsan($id);

        if ($totalEnUso > 0) {
            $plural = $totalEnUso === 1 ? 'artículo usa' : 'artículos usan';

            throw new ValidacionException([
                'categoria' => ["No se puede eliminar: {$totalEnUso} {$plural} esta categoría. Cámbiasela primero a esos artículos."],
            ]);
        }

        $this->categorias->eliminar($id);
    }

    private function generarSlugUnico(string $nombre, ?int $exceptoId = null): string
    {
        $base = Slug::generar($nombre);
        $slug = $base !== '' ? $base : 'categoria-' . bin2hex(random_bytes(6));
        $sufijo = 2;

        while ($this->categorias->existeSlug($slug, $exceptoId)) {
            $slug = $base . '-' . $sufijo;
            $sufijo++;
        }

        return $slug;
    }
}
