<?php

declare(strict_types=1);

namespace CantaMisa\Services;

use CantaMisa\Core\Exceptions\NoEncontradoException;
use CantaMisa\Core\Exceptions\ValidacionException;
use CantaMisa\Repositories\MomentoLiturgicoRepository;
use CantaMisa\Support\Slug;

final class MomentoLiturgicoAdminService
{
    public function __construct(private readonly MomentoLiturgicoRepository $momentos)
    {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarTodos(?string $busqueda = null): array
    {
        return $this->momentos->listarTodos($busqueda);
    }

    public function contarTodos(): int
    {
        return $this->momentos->contarTodos();
    }

    /**
     * @return array<string, mixed>
     */
    public function obtener(int $id): array
    {
        $fila = $this->momentos->buscarPorId($id);

        if ($fila === null) {
            throw new NoEncontradoException("El momento litúrgico #{$id} no existe.");
        }

        return $fila;
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function crear(array $datos): int
    {
        $ahora = date('Y-m-d H:i:s');

        return $this->momentos->crear([
            'nombre' => $datos['nombre'],
            'slug' => $this->generarSlugUnico((string) $datos['nombre']),
            'orden' => $this->momentos->siguienteOrden(),
            'descripcion_guia' => $this->valorONull($datos['descripcion_guia'] ?? null),
            'es_ordinario' => isset($datos['es_ordinario']) && $datos['es_ordinario'] !== '' ? 1 : 0,
            'created_at' => $ahora,
            'updated_at' => $ahora,
        ]);
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function actualizar(int $id, array $datos): void
    {
        $existente = $this->obtener($id);

        $slug = $existente['slug'];
        if ($datos['nombre'] !== $existente['nombre']) {
            $slug = $this->generarSlugUnico((string) $datos['nombre'], $id);
        }

        $this->momentos->actualizar($id, [
            'nombre' => $datos['nombre'],
            'slug' => $slug,
            'orden' => (int) $datos['orden'],
            'descripcion_guia' => $this->valorONull($datos['descripcion_guia'] ?? null),
            'es_ordinario' => isset($datos['es_ordinario']) && $datos['es_ordinario'] !== '' ? 1 : 0,
        ]);
    }

    public function eliminar(int $id): void
    {
        $this->obtener($id);
        $totalEnUso = $this->momentos->contarCantosQueLoUsan($id);

        if ($totalEnUso > 0) {
            $plural = $totalEnUso === 1 ? 'canto usa' : 'cantos usan';

            throw new ValidacionException([
                'momento' => ["No se puede eliminar: {$totalEnUso} {$plural} este momento litúrgico. Quítaselo primero a esos cantos."],
            ]);
        }

        $this->momentos->eliminar($id);
    }

    private function generarSlugUnico(string $nombre, ?int $exceptoId = null): string
    {
        $base = Slug::generar($nombre);
        $slug = $base;
        $sufijo = 2;

        while ($this->momentos->existeSlug($slug, $exceptoId)) {
            $slug = $base . '-' . $sufijo;
            $sufijo++;
        }

        return $slug;
    }

    private function valorONull(mixed $valor): ?string
    {
        return $valor !== null && $valor !== '' ? (string) $valor : null;
    }
}
