<?php

declare(strict_types=1);

namespace CantaMisa\Core;

final class Container
{
    /** @var array<string, callable> */
    private array $fabricas = [];

    /** @var array<string, object> */
    private array $instancias = [];

    public function set(string $clave, callable $fabrica): void
    {
        $this->fabricas[$clave] = $fabrica;
        unset($this->instancias[$clave]);
    }

    public function get(string $clave): object
    {
        if (isset($this->instancias[$clave])) {
            return $this->instancias[$clave];
        }

        if (!isset($this->fabricas[$clave])) {
            throw new \RuntimeException("No hay una fábrica registrada para «{$clave}».");
        }

        $instancia = ($this->fabricas[$clave])($this);
        $this->instancias[$clave] = $instancia;

        return $instancia;
    }
}
