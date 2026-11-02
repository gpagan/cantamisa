<?php

declare(strict_types=1);

namespace CantaMisa\Services;

use CantaMisa\Core\Exceptions\NoEncontradoException;
use CantaMisa\Repositories\AutorRepository;
use CantaMisa\Support\SubidaArchivo;
use CantaMisa\Support\Slug;
use CantaMisa\Support\Ulid;

final class AutorAdminService
{
    private const CLAVES_ENLACES = ['youtube', 'spotify', 'instagram', 'tiktok'];

    public function __construct(
        private readonly AutorRepository $autores,
        private readonly SubidaArchivo $subidaArchivo,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarTodos(?string $busqueda = null): array
    {
        return $this->autores->listarTodosAdmin($busqueda);
    }

    public function contarTodos(): int
    {
        return $this->autores->contarTodosAdmin();
    }

    /**
     * @return array<string, mixed>
     */
    public function obtener(int $id): array
    {
        $fila = $this->autores->buscarFilaPorId($id);

        if ($fila === null) {
            throw new NoEncontradoException("El autor #{$id} no existe.");
        }

        $fila['enlaces'] = json_decode((string) ($fila['enlaces'] ?? '{}'), true) ?: [];

        return $fila;
    }

    /**
     * @param array<string, mixed> $datos
     * @param array<string, mixed>|null $archivoFoto una entrada de $_FILES
     */
    public function crear(array $datos, ?array $archivoFoto, ?int $usuarioId): int
    {
        $slug = $this->generarSlugUnico((string) $datos['nombre']);
        $fotoUlid = $this->procesarFoto($archivoFoto, $usuarioId);
        $ahora = date('Y-m-d H:i:s');

        return $this->autores->crear([
            'ulid' => Ulid::generar(),
            'nombre' => $datos['nombre'],
            'slug' => $slug,
            'bio' => $this->valorONull($datos['bio'] ?? null),
            'foto' => $fotoUlid,
            'pais_id' => $this->paisId($datos),
            'sitio_web' => $this->valorONull($datos['sitio_web'] ?? null),
            'enlaces' => json_encode($this->construirEnlaces($datos), JSON_UNESCAPED_SLASHES),
            'es_verificado' => 0,
            'es_publico' => isset($datos['es_publico']) && $datos['es_publico'] !== '' ? 1 : 0,
            'created_at' => $ahora,
            'updated_at' => $ahora,
        ]);
    }

    /**
     * @param array<string, mixed> $datos
     * @param array<string, mixed>|null $archivoFoto
     */
    public function actualizar(int $id, array $datos, ?array $archivoFoto, ?int $usuarioId): void
    {
        $existente = $this->obtener($id);

        $slug = $existente['slug'];
        if ($datos['nombre'] !== $existente['nombre']) {
            $slug = $this->generarSlugUnico((string) $datos['nombre'], $id);
        }

        $cambios = [
            'nombre' => $datos['nombre'],
            'slug' => $slug,
            'bio' => $this->valorONull($datos['bio'] ?? null),
            'pais_id' => $this->paisId($datos),
            'sitio_web' => $this->valorONull($datos['sitio_web'] ?? null),
            'enlaces' => json_encode($this->construirEnlaces($datos), JSON_UNESCAPED_SLASHES),
            'es_publico' => isset($datos['es_publico']) && $datos['es_publico'] !== '' ? 1 : 0,
        ];

        $fotoUlid = $this->procesarFoto($archivoFoto, $usuarioId);
        if ($fotoUlid !== null) {
            $cambios['foto'] = $fotoUlid;
        }

        $this->autores->actualizar($id, $cambios);

        // La nueva foto ya quedó guardada y asignada — ahora sí se puede
        // borrar la anterior sin arriesgarse a perder ambas si algo falla.
        if ($fotoUlid !== null && $existente['foto'] !== null) {
            $this->subidaArchivo->eliminar((string) $existente['foto']);
        }
    }

    public function eliminar(int $id): void
    {
        $this->autores->eliminar($id);
    }

    /**
     * @param array<string, mixed>|null $archivoFoto
     */
    private function procesarFoto(?array $archivoFoto, ?int $usuarioId): ?string
    {
        if ($archivoFoto === null || ($archivoFoto['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        return $this->subidaArchivo->guardarImagen($archivoFoto, 'autores', $usuarioId);
    }

    private function generarSlugUnico(string $nombre, ?int $exceptoId = null): string
    {
        $base = Slug::generar($nombre);
        $slug = $base;
        $sufijo = 2;

        while ($this->autores->existeSlug($slug, $exceptoId)) {
            $slug = $base . '-' . $sufijo;
            $sufijo++;
        }

        return $slug;
    }

    /**
     * @param array<string, mixed> $datos
     * @return array<string, string>
     */
    private function construirEnlaces(array $datos): array
    {
        $enlaces = [];

        foreach (self::CLAVES_ENLACES as $clave) {
            if (!empty($datos[$clave])) {
                $enlaces[$clave] = (string) $datos[$clave];
            }
        }

        return $enlaces;
    }

    /**
     * @param array<string, mixed> $datos
     */
    private function paisId(array $datos): ?int
    {
        return isset($datos['pais_id']) && $datos['pais_id'] !== '' ? (int) $datos['pais_id'] : null;
    }

    private function valorONull(mixed $valor): ?string
    {
        return $valor !== null && $valor !== '' ? (string) $valor : null;
    }
}
