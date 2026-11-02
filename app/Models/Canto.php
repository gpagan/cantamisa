<?php

declare(strict_types=1);

namespace CantaMisa\Models;

final class Canto
{
    public function __construct(
        public readonly int $id,
        public readonly string $ulid,
        public readonly string $titulo,
        public readonly string $slug,
        public readonly string $idioma,
        public readonly string $estado,
        public readonly ?string $citaBiblica = null,
        public readonly int $totalMeGusta = 0,
        /** @var array<int, string> */
        public readonly array $momentos = [],
        /** @var array<int, string> */
        public readonly array $tiempos = [],
        /** @var array<int, string> */
        public readonly array $tags = [],
        /** @var array<int, Autor> */
        public readonly array $creditos = [],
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
            titulo: (string) $fila['titulo'],
            slug: (string) $fila['slug'],
            idioma: (string) $fila['idioma'],
            estado: (string) $fila['estado'],
            citaBiblica: $fila['cita_biblica'] !== null ? (string) $fila['cita_biblica'] : null,
            totalMeGusta: (int) ($fila['total_me_gusta'] ?? 0),
        );
    }

    /**
     * @param array<int, string> $momentos
     * @param array<int, string> $tiempos
     * @param array<int, string> $tags
     * @param array<int, Autor> $creditos
     */
    public function conRelaciones(array $momentos, array $tiempos, array $creditos, array $tags = []): self
    {
        return new self(
            id: $this->id,
            ulid: $this->ulid,
            titulo: $this->titulo,
            slug: $this->slug,
            idioma: $this->idioma,
            estado: $this->estado,
            citaBiblica: $this->citaBiblica,
            totalMeGusta: $this->totalMeGusta,
            momentos: $momentos,
            tiempos: $tiempos,
            tags: $tags,
            creditos: $creditos,
        );
    }
}
