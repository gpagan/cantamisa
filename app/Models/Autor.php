<?php

declare(strict_types=1);

namespace CantaMisa\Models;

final class Autor
{
    public function __construct(
        public readonly int $id,
        public readonly string $ulid,
        public readonly string $nombre,
        public readonly string $slug,
        public readonly bool $esVerificado,
        public readonly bool $esPublico = true,
        public readonly ?string $rol = null,
        public readonly ?string $foto = null,
        public readonly ?string $paisNombre = null,
        public readonly ?string $paisIso2 = null,
        public readonly ?string $bio = null,
        public readonly int $totalCantos = 0,
    ) {
    }

    /**
     * @param array<string, mixed> $fila
     */
    public static function desdeFila(array $fila): self
    {
        return new self(
            id: (int) $fila['id'],
            ulid: (string) $fila['ulid'],
            nombre: (string) $fila['nombre'],
            slug: (string) $fila['slug'],
            esVerificado: (bool) $fila['es_verificado'],
            esPublico: (bool) ($fila['es_publico'] ?? true),
            rol: isset($fila['rol']) ? (string) $fila['rol'] : null,
            foto: isset($fila['foto']) && $fila['foto'] !== null ? (string) $fila['foto'] : null,
            paisNombre: isset($fila['pais_nombre']) && $fila['pais_nombre'] !== null ? (string) $fila['pais_nombre'] : null,
            paisIso2: isset($fila['pais_iso2']) && $fila['pais_iso2'] !== null ? (string) $fila['pais_iso2'] : null,
            bio: isset($fila['bio']) && $fila['bio'] !== null ? (string) $fila['bio'] : null,
            totalCantos: (int) ($fila['total_cantos'] ?? 0),
        );
    }
}
