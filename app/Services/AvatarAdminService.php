<?php

declare(strict_types=1);

namespace CantaMisa\Services;

use CantaMisa\Core\Exceptions\NoEncontradoException;
use CantaMisa\Repositories\AvatarRepository;
use CantaMisa\Support\SubidaArchivo;
use CantaMisa\Support\Ulid;

final class AvatarAdminService
{
    public function __construct(
        private readonly AvatarRepository $avatares,
        private readonly SubidaArchivo $subidaArchivo,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarTodos(): array
    {
        return $this->avatares->listarTodos();
    }

    /**
     * @param array<string, mixed> $archivoSubido una entrada de $_FILES
     */
    public function crear(array $archivoSubido, ?int $creadoPor): int
    {
        return $this->avatares->crear([
            'ulid' => Ulid::generar(),
            'archivo' => $this->subidaArchivo->guardarImagen($archivoSubido, 'avatares', $creadoPor),
            'creado_por' => $creadoPor,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function eliminar(int $id): void
    {
        $avatar = $this->avatares->buscarPorId($id);

        if ($avatar === null) {
            throw new NoEncontradoException("El avatar #{$id} no existe.");
        }

        $this->avatares->eliminar($id);
        $this->subidaArchivo->eliminar((string) $avatar['archivo']);
    }
}
