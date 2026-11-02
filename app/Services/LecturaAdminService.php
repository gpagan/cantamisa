<?php

declare(strict_types=1);

namespace CantaMisa\Services;

use CantaMisa\Core\Exceptions\NoEncontradoException;
use CantaMisa\Core\Exceptions\ValidacionException;
use CantaMisa\Repositories\LecturaReferenciaRepository;

final class LecturaAdminService
{
    public function __construct(private readonly LecturaReferenciaRepository $lecturas)
    {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarTodos(?string $busqueda = null): array
    {
        return $this->lecturas->listarTodos($busqueda);
    }

    public function contarTodos(): int
    {
        return $this->lecturas->contarTodos();
    }

    /**
     * @return array<string, mixed>
     */
    public function obtener(int $id): array
    {
        $fila = $this->lecturas->buscarPorId($id);

        if ($fila === null) {
            throw new NoEncontradoException("La lectura #{$id} no existe.");
        }

        return $fila;
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function crear(array $datos): int
    {
        $this->validarUnicidad((string) $datos['fecha'], (string) $datos['tipo']);
        $ahora = date('Y-m-d H:i:s');

        return $this->lecturas->crear([
            'fecha' => $datos['fecha'],
            'tipo' => $datos['tipo'],
            'cita' => $datos['cita'],
            'resumen' => $this->valorONull($datos['resumen'] ?? null),
            'texto' => $this->valorONull($datos['texto'] ?? null),
            'url_fuente' => $this->valorONull($datos['url_fuente'] ?? null),
            'tags' => null,
            'pais_id' => null,
            'created_at' => $ahora,
            'updated_at' => $ahora,
        ]);
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function actualizar(int $id, array $datos): void
    {
        $this->obtener($id);
        $this->validarUnicidad((string) $datos['fecha'], (string) $datos['tipo'], $id);

        $this->lecturas->actualizar($id, [
            'fecha' => $datos['fecha'],
            'tipo' => $datos['tipo'],
            'cita' => $datos['cita'],
            'resumen' => $this->valorONull($datos['resumen'] ?? null),
            'texto' => $this->valorONull($datos['texto'] ?? null),
            'url_fuente' => $this->valorONull($datos['url_fuente'] ?? null),
        ]);
    }

    public function eliminar(int $id): void
    {
        $this->obtener($id);
        $this->lecturas->eliminar($id);
    }

    private function validarUnicidad(string $fecha, string $tipo, ?int $exceptoId = null): void
    {
        if ($this->lecturas->existeParaFechaYTipo($fecha, $tipo, $exceptoId)) {
            throw new ValidacionException([
                'tipo' => ['Ya existe una lectura de este tipo para esa fecha.'],
            ]);
        }
    }

    private function valorONull(mixed $valor): ?string
    {
        return $valor !== null && $valor !== '' ? (string) $valor : null;
    }
}
