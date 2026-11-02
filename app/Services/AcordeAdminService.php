<?php

declare(strict_types=1);

namespace CantaMisa\Services;

use CantaMisa\Core\Exceptions\NoEncontradoException;
use CantaMisa\Core\Exceptions\ValidacionException;
use CantaMisa\Repositories\AcordeRepository;
use CantaMisa\Support\Ulid;

final class AcordeAdminService
{
    /** @var array<int, string> orden de cuerdas: 6ª (Mi grave) a 1ª (Mi agudo) */
    private const CAMPOS_CUERDAS = ['cuerda_6', 'cuerda_5', 'cuerda_4', 'cuerda_3', 'cuerda_2', 'cuerda_1'];

    public function __construct(private readonly AcordeRepository $acordes)
    {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarTodos(?string $busqueda = null): array
    {
        return $this->acordes->listarTodos($busqueda);
    }

    public function contarTodos(): int
    {
        return $this->acordes->contarTodos();
    }

    /**
     * @return array<string, mixed>
     */
    public function obtener(int $id): array
    {
        $fila = $this->acordes->buscarPorId($id);

        if ($fila === null) {
            throw new NoEncontradoException("El acorde #{$id} no existe.");
        }

        $fila['frets'] = json_decode((string) $fila['frets'], true) ?? [];

        return $fila;
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function crear(array $datos): int
    {
        $nombre = trim((string) $datos['nombre_canonico']);

        if ($this->acordes->existeNombre($nombre)) {
            throw new ValidacionException(['nombre_canonico' => ['Ya existe un acorde con ese nombre.']]);
        }

        $ahora = date('Y-m-d H:i:s');

        return $this->acordes->crear([
            'ulid' => Ulid::generar(),
            'nombre_canonico' => $nombre,
            'calidad' => $datos['calidad'],
            'notas' => $datos['notas'],
            'formula' => $datos['formula'],
            'teoria_musical' => $this->valorONull($datos['teoria_musical'] ?? null),
            'frets' => json_encode($this->extraerTrastes($datos)),
            'traste_base' => max(1, (int) ($datos['traste_base'] ?? 1)),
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
        $nombre = trim((string) $datos['nombre_canonico']);

        if ($nombre !== $existente['nombre_canonico'] && $this->acordes->existeNombre($nombre, $id)) {
            throw new ValidacionException(['nombre_canonico' => ['Ya existe un acorde con ese nombre.']]);
        }

        $this->acordes->actualizar($id, [
            'nombre_canonico' => $nombre,
            'calidad' => $datos['calidad'],
            'notas' => $datos['notas'],
            'formula' => $datos['formula'],
            'teoria_musical' => $this->valorONull($datos['teoria_musical'] ?? null),
            'frets' => json_encode($this->extraerTrastes($datos)),
            'traste_base' => max(1, (int) ($datos['traste_base'] ?? 1)),
        ]);
    }

    public function eliminar(int $id): void
    {
        $this->obtener($id);
        $this->acordes->eliminar($id);
    }

    /**
     * @param array<string, mixed> $datos
     * @return array<int, int|null>
     */
    private function extraerTrastes(array $datos): array
    {
        return array_map(
            static function (string $campo) use ($datos): ?int {
                $valor = trim((string) ($datos[$campo] ?? ''));

                return $valor === '' ? null : max(0, (int) $valor);
            },
            self::CAMPOS_CUERDAS
        );
    }

    private function valorONull(mixed $valor): ?string
    {
        return $valor !== null && $valor !== '' ? (string) $valor : null;
    }
}
