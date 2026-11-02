<?php

declare(strict_types=1);

namespace CantaMisa\Services;

use CantaMisa\Core\Exceptions\NoEncontradoException;
use CantaMisa\Repositories\ListaRepository;

/**
 * Lecturas públicas de las misas sugeridas: el landing (próxima misa, §0.4
 * "Lista") y la página de la misa en sí (el acordeón con todos sus cantos).
 * Las mutaciones (crear/editar/eliminar desde /admin) viven en
 * ListaAdminService.
 */
final class ListaService
{
    public function __construct(
        private readonly ListaRepository $listas,
        private readonly LiturgiaService $liturgia,
    ) {
    }

    /**
     * @return array{lista: array<string, mixed>, items: array<int, array<string, mixed>>}|null
     */
    public function proximaSugerida(): ?array
    {
        $lista = $this->listas->proximaOUltima(hoyLocal());

        if ($lista === null) {
            return null;
        }

        return ['lista' => $lista, 'items' => $this->listas->itemsDe((int) $lista['id'])];
    }

    /**
     * @return array{lista: array<string, mixed>, items: array<int, array<string, mixed>>, lecturas: array<int, array<string, mixed>>}
     */
    public function obtenerPorUlid(string $ulid): array
    {
        $lista = $this->listas->buscarPorUlid($ulid);

        if ($lista === null) {
            throw new NoEncontradoException("La misa «{$ulid}» no existe.");
        }

        return [
            'lista' => $lista,
            'items' => $this->listas->itemsDe((int) $lista['id']),
            'lecturas' => $this->liturgia->lecturasDelDia((string) $lista['fecha_celebracion']),
        ];
    }
}
