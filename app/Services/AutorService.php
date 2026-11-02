<?php

declare(strict_types=1);

namespace CantaMisa\Services;

use CantaMisa\Core\Exceptions\NoEncontradoException;
use CantaMisa\Models\Autor;
use CantaMisa\Models\Canto;
use CantaMisa\Repositories\AutorRepository;
use CantaMisa\Repositories\CantoRepository;

final class AutorService
{
    public function __construct(
        private readonly AutorRepository $autores,
        private readonly CantoRepository $cantos,
    ) {
    }

    /**
     * @return array<int, Autor>
     */
    public function destacados(int $limite = 8): array
    {
        return $this->autores->listarDestacados($limite);
    }

    /**
     * @return array{autor: Autor, cantos: array<int, Canto>}
     */
    public function obtenerPorSlug(string $slug): array
    {
        $autor = $this->autores->buscarPorSlug($slug);

        if ($autor === null) {
            throw new NoEncontradoException("El autor «{$slug}» no existe.");
        }

        return [
            'autor' => $autor,
            'cantos' => $this->cantos->listarPublicadosDeAutor($autor->id),
        ];
    }

    /**
     * @return array{autores: array<int, Autor>, total: int, pagina: int, porPagina: int, busqueda: string|null}
     */
    public function listarPublicos(int $pagina = 1, int $porPagina = 24, ?string $busqueda = null): array
    {
        $total = $this->autores->contarPublicos($busqueda);
        $autores = $this->autores->listarPublicos($porPagina, $pagina, $busqueda);

        return [
            'autores' => $autores,
            'total' => $total,
            'pagina' => $pagina,
            'porPagina' => $porPagina,
            'busqueda' => $busqueda,
        ];
    }
}
