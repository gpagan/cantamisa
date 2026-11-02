<?php

declare(strict_types=1);

namespace CantaMisa\Services;

use CantaMisa\Core\Exceptions\NoEncontradoException;
use CantaMisa\Repositories\ArticuloRepository;

final class ArticuloService
{
    public function __construct(private readonly ArticuloRepository $articulos)
    {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarPublicados(int $limite = 20): array
    {
        return $this->articulos->listarPublicados(null, $limite);
    }

    /**
     * Listado público de /blog, opcionalmente filtrado por categoría (slug).
     *
     * @return array<int, array<string, mixed>>
     */
    public function catalogo(?string $categoria = null, int $limite = 20): array
    {
        return $this->articulos->listarPublicados($categoria, $limite);
    }

    /**
     * Categorías con artículos publicados, para las píldoras de filtro.
     *
     * @return array<int, array{nombre: string, slug: string, total: int}>
     */
    public function categoriasConArticulos(): array
    {
        return $this->articulos->categoriasConConteo();
    }

    /**
     * @return array<string, mixed>
     */
    public function obtenerPorSlug(string $slug): array
    {
        $articulo = $this->articulos->buscarPorSlug($slug);

        if ($articulo === null || $articulo['estado'] !== 'publicado') {
            throw new NoEncontradoException("El artículo «{$slug}» no existe.");
        }

        return $articulo;
    }
}
