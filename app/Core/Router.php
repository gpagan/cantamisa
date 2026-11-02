<?php

declare(strict_types=1);

namespace CantaMisa\Core;

final class Router
{
    /**
     * @var array<int, array{
     *     metodo: string,
     *     ruta: string,
     *     patron: string,
     *     parametros: array<int, string>,
     *     accion: array{0: string, 1: string},
     *     nombre: ?string,
     *     middleware: array<int, string>
     * }>
     */
    private array $rutas = [];

    /** @var array<string, string> nombre => ruta original */
    private array $rutasPorNombre = [];

    /** @var array<int, string> middleware activos al declarar rutas dentro de un grupo */
    private array $middlewareGrupoActual = [];

    private string $prefijoGrupoActual = '';

    /**
     * @param array{0: string, 1: string} $accion
     */
    public function get(string $ruta, array $accion): self
    {
        return $this->agregar('GET', $ruta, $accion);
    }

    /**
     * @param array{0: string, 1: string} $accion
     */
    public function post(string $ruta, array $accion): self
    {
        return $this->agregar('POST', $ruta, $accion);
    }

    /**
     * @param array{0: string, 1: string} $accion
     */
    public function put(string $ruta, array $accion): self
    {
        return $this->agregar('PUT', $ruta, $accion);
    }

    /**
     * @param array{0: string, 1: string} $accion
     */
    public function patch(string $ruta, array $accion): self
    {
        return $this->agregar('PATCH', $ruta, $accion);
    }

    /**
     * @param array{0: string, 1: string} $accion
     */
    public function delete(string $ruta, array $accion): self
    {
        return $this->agregar('DELETE', $ruta, $accion);
    }

    /**
     * @param array{prefix?: string, middleware?: array<int, string>} $opciones
     */
    public function grupo(array $opciones, callable $callback): void
    {
        $prefijoAnterior = $this->prefijoGrupoActual;
        $middlewareAnterior = $this->middlewareGrupoActual;

        $this->prefijoGrupoActual = $prefijoAnterior . ($opciones['prefix'] ?? '');
        $this->middlewareGrupoActual = [...$middlewareAnterior, ...($opciones['middleware'] ?? [])];

        $callback($this);

        $this->prefijoGrupoActual = $prefijoAnterior;
        $this->middlewareGrupoActual = $middlewareAnterior;
    }

    /**
     * @param array{0: string, 1: string} $accion
     */
    private function agregar(string $metodo, string $ruta, array $accion): self
    {
        $rutaCompleta = $this->prefijoGrupoActual . $ruta;

        if ($rutaCompleta !== '/') {
            $rutaCompleta = rtrim($rutaCompleta, '/');
        }

        [$patron, $parametros] = $this->compilar($rutaCompleta);

        $this->rutas[] = [
            'metodo' => $metodo,
            'ruta' => $rutaCompleta,
            'patron' => $patron,
            'parametros' => $parametros,
            'accion' => $accion,
            'nombre' => null,
            'middleware' => $this->middlewareGrupoActual,
        ];

        return $this;
    }

    public function name(string $nombre): self
    {
        $indice = array_key_last($this->rutas);

        if ($indice === null) {
            throw new \LogicException('No hay una ruta previa a la cual asignarle nombre.');
        }

        $this->rutas[$indice]['nombre'] = $nombre;
        $this->rutasPorNombre[$nombre] = $this->rutas[$indice]['ruta'];

        return $this;
    }

    /**
     * @return array{0: array{0: string, 1: string}, 1: array<string, string>, 2: array<int, string>}|null
     */
    public function resolver(string $metodo, string $ruta): ?array
    {
        foreach ($this->rutas as $definicion) {
            if ($definicion['metodo'] !== $metodo) {
                continue;
            }

            if (preg_match($definicion['patron'], $ruta, $coincidencias) === 1) {
                $parametros = [];

                foreach ($definicion['parametros'] as $nombreParametro) {
                    $parametros[$nombreParametro] = $coincidencias[$nombreParametro];
                }

                return [$definicion['accion'], $parametros, $definicion['middleware']];
            }
        }

        return null;
    }

    public function existeRuta(string $ruta): bool
    {
        foreach ($this->rutas as $definicion) {
            if (preg_match($definicion['patron'], $ruta) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, string|int> $parametros
     */
    public function url(string $nombre, array $parametros = []): string
    {
        if (!isset($this->rutasPorNombre[$nombre])) {
            throw new \InvalidArgumentException("La ruta con nombre «{$nombre}» no existe.");
        }

        $url = $this->rutasPorNombre[$nombre];

        foreach ($parametros as $clave => $valor) {
            // Misma cautela que en compilar(): la restricción puede traer un
            // cuantificador con llave literal ({26}, {6,8}…), así que no basta
            // con "todo lo que no sea llave" para reconocer dónde termina.
            $url = preg_replace(
                '/\{' . preg_quote($clave, '/') . '(:(?:[^{}]|\{\d+(?:,\d+)?\})+)?\}/',
                (string) $valor,
                $url
            ) ?? $url;
        }

        return $url;
    }

    /**
     * @return array{0: string, 1: array<int, string>}
     */
    private function compilar(string $ruta): array
    {
        $parametros = [];
        // La restricción admite cuantificadores con llave literal ({26}, {6,8}…)
        // dentro de sí misma (p. ej. {ulid:[0-9A-Z]{26}}) — por eso no basta con
        // "todo lo que no sea llave" para capturarla.
        $patron = preg_replace_callback(
            '/\{([a-zA-Z_][a-zA-Z0-9_]*)(:((?:[^{}]|\{\d+(?:,\d+)?\})+))?\}/',
            function (array $coincidencia) use (&$parametros): string {
                $nombre = $coincidencia[1];
                $restriccion = $coincidencia[3] ?? '[^/]+';
                $parametros[] = $nombre;

                return "(?P<{$nombre}>{$restriccion})";
            },
            $ruta
        );

        return ['#^' . $patron . '$#', $parametros];
    }
}
