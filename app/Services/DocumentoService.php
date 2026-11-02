<?php

declare(strict_types=1);

namespace CantaMisa\Services;

use CantaMisa\Repositories\DocumentoRepository;

final class DocumentoService
{
    public function __construct(private readonly DocumentoRepository $documentos)
    {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarRecientes(int $limite = 20): array
    {
        return $this->documentos->listarRecientes($limite);
    }
}
