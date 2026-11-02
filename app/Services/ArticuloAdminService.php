<?php

declare(strict_types=1);

namespace CantaMisa\Services;

use CantaMisa\Core\Exceptions\NoEncontradoException;
use CantaMisa\Core\Exceptions\ValidacionException;
use CantaMisa\Repositories\ArticuloRepository;
use CantaMisa\Repositories\CategoriaBlogRepository;
use CantaMisa\Support\Slug;
use CantaMisa\Support\SubidaArchivo;
use CantaMisa\Support\Ulid;

final class ArticuloAdminService
{
    public const ESTADOS = ['borrador', 'publicado'];

    public function __construct(
        private readonly ArticuloRepository $articulos,
        private readonly CategoriaBlogRepository $categorias,
        private readonly SubidaArchivo $subidaArchivo,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarTodos(?string $busqueda = null, ?string $estado = null): array
    {
        return $this->articulos->listarTodosAdmin($busqueda, $estado);
    }

    public function contarTodos(?string $estado = null): int
    {
        return $this->articulos->contarTodos($estado);
    }

    /**
     * @return array<string, mixed>
     */
    public function obtener(int $id): array
    {
        $articulo = $this->articulos->buscarPorId($id);

        if ($articulo === null) {
            throw new NoEncontradoException("El artículo #{$id} no existe.");
        }

        return $articulo;
    }

    /**
     * @param array<string, mixed> $datos
     * @param array<string, mixed>|null $archivoPortada una entrada de $_FILES
     */
    public function crear(array $datos, int $creadoPor, ?array $archivoPortada = null): int
    {
        $ahora = date('Y-m-d H:i:s');
        $estado = $this->estadoValido($datos['estado'] ?? 'borrador');

        return $this->articulos->crear([
            'ulid' => Ulid::generar(),
            'titulo' => $datos['titulo'],
            'slug' => $this->generarSlugUnico((string) $datos['titulo']),
            'categoria_id' => $this->categoriaIdValida($datos['categoria_id'] ?? null),
            'resumen' => $this->valorONull($datos['resumen'] ?? null),
            'portada' => $this->procesarPortada($archivoPortada, $creadoPor),
            'contenido' => $this->valorONull($datos['contenido'] ?? null),
            'estado' => $estado,
            'publicado_at' => $estado === 'publicado' ? $ahora : null,
            'creado_por' => $creadoPor,
            'created_at' => $ahora,
            'updated_at' => $ahora,
        ]);
    }

    /**
     * @param array<string, mixed> $datos
     * @param array<string, mixed>|null $archivoPortada
     */
    public function actualizar(int $id, array $datos, ?array $archivoPortada = null, ?int $usuarioId = null): void
    {
        $existente = $this->obtener($id);
        $estado = $this->estadoValido($datos['estado'] ?? 'borrador');

        $slug = $existente['slug'];
        if ($datos['titulo'] !== $existente['titulo']) {
            $slug = $this->generarSlugUnico((string) $datos['titulo'], $id);
        }

        $cambios = [
            'titulo' => $datos['titulo'],
            'slug' => $slug,
            'categoria_id' => $this->categoriaIdValida($datos['categoria_id'] ?? null),
            'resumen' => $this->valorONull($datos['resumen'] ?? null),
            'contenido' => $this->valorONull($datos['contenido'] ?? null),
            'estado' => $estado,
            // Solo se marca la primera vez que pasa a publicado — si ya
            // tenía fecha y se edita sin cambiar de estado, no se la pisa.
            'publicado_at' => $estado === 'publicado' ? ($existente['publicado_at'] ?? date('Y-m-d H:i:s')) : null,
        ];

        $portadaUlid = $this->procesarPortada($archivoPortada, $usuarioId);
        if ($portadaUlid !== null) {
            $cambios['portada'] = $portadaUlid;
        }

        $this->articulos->actualizar($id, $cambios);

        // La nueva portada ya quedó guardada y asignada — ahora sí se puede
        // borrar la anterior sin arriesgarse a perder ambas si algo falla.
        if ($portadaUlid !== null && $existente['portada'] !== null) {
            $this->subidaArchivo->eliminar((string) $existente['portada']);
        }
    }

    public function eliminar(int $id): void
    {
        $this->obtener($id);
        $this->articulos->eliminar($id);
    }

    /**
     * @param array<string, mixed>|null $archivoPortada
     */
    private function procesarPortada(?array $archivoPortada, ?int $usuarioId): ?string
    {
        if ($archivoPortada === null || ($archivoPortada['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        return $this->subidaArchivo->guardarImagen($archivoPortada, 'articulos', $usuarioId);
    }

    private function categoriaIdValida(mixed $categoriaId): int
    {
        $id = (int) $categoriaId;

        if ($id <= 0 || $this->categorias->buscarPorId($id) === null) {
            throw new ValidacionException(['categoria_id' => ['Elegí una categoría válida.']]);
        }

        return $id;
    }

    private function estadoValido(mixed $estado): string
    {
        $estado = (string) $estado;

        return in_array($estado, self::ESTADOS, true) ? $estado : 'borrador';
    }

    private function generarSlugUnico(string $titulo, ?int $exceptoId = null): string
    {
        $base = Slug::generar($titulo);
        $slug = $base;
        $sufijo = 2;

        while ($this->articulos->existeSlug($slug, $exceptoId)) {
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
