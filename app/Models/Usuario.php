<?php

declare(strict_types=1);

namespace CantaMisa\Models;

final class Usuario
{
    public function __construct(
        public readonly int $id,
        public readonly string $ulid,
        public readonly string $nombre,
        public readonly string $apellido,
        public readonly string $email,
        public readonly string $rol,
        public readonly ?int $paisId = null,
        public readonly ?string $paisNombre = null,
        public readonly string $zonaHoraria = 'America/Tegucigalpa',
        public readonly ?string $parroquia = null,
        public readonly ?string $avatar = null,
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
            apellido: (string) $fila['apellido'],
            email: (string) $fila['email'],
            rol: (string) $fila['rol'],
            paisId: isset($fila['pais_id']) && $fila['pais_id'] !== null ? (int) $fila['pais_id'] : null,
            paisNombre: isset($fila['pais_nombre']) && $fila['pais_nombre'] !== null ? (string) $fila['pais_nombre'] : null,
            zonaHoraria: isset($fila['zona_horaria']) ? (string) $fila['zona_horaria'] : 'America/Tegucigalpa',
            parroquia: isset($fila['parroquia']) && $fila['parroquia'] !== null ? (string) $fila['parroquia'] : null,
            avatar: isset($fila['avatar']) && $fila['avatar'] !== null ? (string) $fila['avatar'] : null,
        );
    }

    public function nombreCompleto(): string
    {
        return trim($this->nombre . ' ' . $this->apellido);
    }
}
