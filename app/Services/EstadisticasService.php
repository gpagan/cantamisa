<?php

declare(strict_types=1);

namespace CantaMisa\Services;

use CantaMisa\Repositories\UsuarioRepository;

final class EstadisticasService
{
    public function __construct(private readonly UsuarioRepository $usuarios)
    {
    }

    /**
     * @return array{total: int, porPais: array<int, array{pais: string, iso2: ?string, total: int}>, maxPorPais: int}
     */
    public function resumenMusicos(): array
    {
        $porPais = $this->usuarios->contarPorPais();
        $maximo = array_reduce($porPais, static fn (int $max, array $fila): int => max($max, $fila['total']), 1);

        return [
            'total' => $this->usuarios->contarTotal(),
            'porPais' => $porPais,
            'maxPorPais' => $maximo,
        ];
    }
}
