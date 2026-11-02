<?php

declare(strict_types=1);

namespace CantaMisa\Models;

final class CantoVersion
{
    public function __construct(
        public readonly int $id,
        public readonly string $ulid,
        public readonly int $cantoId,
        public readonly string $tipo,
        public readonly string $contenidoChordpro,
        public readonly ?string $tono,
        public readonly ?int $capo,
        public readonly string $licencia,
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
            cantoId: (int) $fila['canto_id'],
            tipo: (string) $fila['tipo'],
            contenidoChordpro: (string) $fila['contenido_chordpro'],
            tono: $fila['tono'] !== null ? (string) $fila['tono'] : null,
            capo: $fila['capo'] !== null ? (int) $fila['capo'] : null,
            licencia: (string) $fila['licencia'],
        );
    }
}
