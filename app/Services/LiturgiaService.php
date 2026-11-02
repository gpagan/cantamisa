<?php

declare(strict_types=1);

namespace CantaMisa\Services;

use CantaMisa\Repositories\LecturaReferenciaRepository;

final class LiturgiaService
{
    public function __construct(private readonly LecturaReferenciaRepository $lecturas)
    {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function lecturasDelDia(string $fecha): array
    {
        return $this->lecturas->listarPorFecha($fecha);
    }
}
