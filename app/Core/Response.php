<?php

declare(strict_types=1);

namespace CantaMisa\Core;

final class Response
{
    private int $codigo;

    private string $contenido;

    /** @var array<string, string> */
    private array $encabezados;

    /**
     * @param array<string, string> $encabezados
     */
    public function __construct(string $contenido = '', int $codigo = 200, array $encabezados = [])
    {
        $this->contenido = $contenido;
        $this->codigo = $codigo;
        $this->encabezados = $encabezados;
    }

    public static function html(string $contenido, int $codigo = 200): self
    {
        return new self($contenido, $codigo, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    /**
     * @param array<string, mixed> $datos
     */
    public static function json(array $datos, int $codigo = 200): self
    {
        return new self(
            (string) json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $codigo,
            ['Content-Type' => 'application/json; charset=UTF-8']
        );
    }

    public static function redireccion(string $url, int $codigo = 302): self
    {
        return new self('', $codigo, ['Location' => $url]);
    }

    public function enviar(): void
    {
        http_response_code($this->codigo);

        foreach ($this->encabezados as $nombre => $valor) {
            header("{$nombre}: {$valor}");
        }

        echo $this->contenido;
    }
}
