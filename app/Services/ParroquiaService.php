<?php

declare(strict_types=1);

namespace CantaMisa\Services;

use CantaMisa\Core\Exceptions\NoEncontradoException;
use CantaMisa\Repositories\ParroquiaRepository;

final class ParroquiaService
{
    public function __construct(private readonly ParroquiaRepository $parroquias)
    {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarPublicadas(): array
    {
        return $this->parroquias->listarPublicadas();
    }

    /**
     * @return array{parroquia: array<string, mixed>, horarios: array<int, array<string, mixed>>, imagenes: array<int, array<string, mixed>>}
     */
    public function obtenerPorSlug(string $slug): array
    {
        $parroquia = $this->parroquias->buscarPorSlug($slug);

        if ($parroquia === null || $parroquia['estado'] !== 'publicado') {
            throw new NoEncontradoException("La parroquia «{$slug}» no existe.");
        }

        return [
            'parroquia' => $parroquia,
            'horarios' => $this->parroquias->listarHorarios((int) $parroquia['id']),
            'imagenes' => $this->parroquias->listarImagenes((int) $parroquia['id']),
        ];
    }
}
