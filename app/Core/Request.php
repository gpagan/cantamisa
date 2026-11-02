<?php

declare(strict_types=1);

namespace CantaMisa\Core;

final class Request
{
    /** @var array<string, mixed> */
    private array $query;

    /** @var array<string, mixed> */
    private array $body;

    /** @var array<string, mixed> */
    private array $servidor;

    /** @var array<string, mixed> */
    private array $archivos;

    private string $metodo;

    private string $ruta;

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $body
     * @param array<string, mixed> $servidor
     * @param array<string, mixed> $archivos
     */
    public function __construct(array $query, array $body, array $servidor, array $archivos = [])
    {
        $this->query = $query;
        $this->body = $body;
        $this->servidor = $servidor;
        $this->archivos = $archivos;

        $metodo = strtoupper((string) ($servidor['REQUEST_METHOD'] ?? 'GET'));

        if ($metodo === 'POST' && isset($body['_method'])) {
            $metodo = strtoupper((string) $body['_method']);
        }

        $this->metodo = $metodo;

        $rutaCruda = (string) ($servidor['REQUEST_URI'] ?? '/');
        $ruta = parse_url($rutaCruda, PHP_URL_PATH) ?: '/';
        $this->ruta = rtrim($ruta, '/') ?: '/';
    }

    public static function desdeGlobales(): self
    {
        return new self($_GET, $_POST, $_SERVER, $_FILES);
    }

    public function metodo(): string
    {
        return $this->metodo;
    }

    public function ruta(): string
    {
        return $this->ruta;
    }

    public function input(string $clave, mixed $porDefecto = null): mixed
    {
        return $this->body[$clave] ?? $this->query[$clave] ?? $porDefecto;
    }

    /** @return array<string, mixed> */
    public function todos(): array
    {
        return array_merge($this->query, $this->body);
    }

    /**
     * @return array<string, mixed>|null una entrada de $_FILES (con error, tmp_name, size…)
     */
    public function archivo(string $clave): ?array
    {
        $archivo = $this->archivos[$clave] ?? null;

        return is_array($archivo) ? $archivo : null;
    }

    public function encabezado(string $nombre): ?string
    {
        $clave = 'HTTP_' . str_replace('-', '_', strtoupper($nombre));

        return isset($this->servidor[$clave]) ? (string) $this->servidor[$clave] : null;
    }

    public function esHttps(): bool
    {
        return (($this->servidor['HTTPS'] ?? '') !== '' && ($this->servidor['HTTPS'] ?? '') !== 'off')
            || ($this->servidor['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    }
}
