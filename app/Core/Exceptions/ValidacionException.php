<?php

declare(strict_types=1);

namespace CantaMisa\Core\Exceptions;

final class ValidacionException extends \RuntimeException
{
    /**
     * @param array<string, array<int, string>> $errores
     */
    public function __construct(private readonly array $errores)
    {
        parent::__construct('Revisa los campos marcados.');
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function errores(): array
    {
        return $this->errores;
    }
}
