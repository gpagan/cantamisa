<?php

declare(strict_types=1);

namespace CantaMisa\Services;

use CantaMisa\Core\Exceptions\NoEncontradoException;
use CantaMisa\Core\Exceptions\ValidacionException;
use CantaMisa\Repositories\DocumentoRepository;
use CantaMisa\Support\SubidaArchivo;
use CantaMisa\Support\Ulid;

final class DocumentoAdminService
{
    public function __construct(
        private readonly DocumentoRepository $documentos,
        private readonly SubidaArchivo $subidaArchivo,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarTodos(?string $busqueda = null): array
    {
        return $this->documentos->listarTodosAdmin($busqueda);
    }

    public function contarTodos(): int
    {
        return $this->documentos->contarTodos();
    }

    /**
     * @return array{totalDocumentos: int, tipos: int, pesoTotal: int}
     */
    public function resumen(): array
    {
        return $this->documentos->resumen();
    }

    /**
     * @return array<string, mixed>
     */
    public function obtener(int $id): array
    {
        $documento = $this->documentos->buscarPorId($id);

        if ($documento === null) {
            throw new NoEncontradoException("El documento #{$id} no existe.");
        }

        return $documento;
    }

    /**
     * @param array<string, mixed> $datos
     * @param array<string, mixed>|null $archivoSubido una entrada de $_FILES
     */
    public function crear(array $datos, int $creadoPor, ?array $archivoSubido): int
    {
        if ($archivoSubido === null || ($archivoSubido['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            throw new ValidacionException(['archivo' => ['Elegí un archivo.']]);
        }

        $ahora = date('Y-m-d H:i:s');

        return $this->documentos->crear([
            'ulid' => Ulid::generar(),
            'titulo' => $datos['titulo'],
            'descripcion' => $this->valorONull($datos['descripcion'] ?? null),
            'archivo' => $this->subidaArchivo->guardarDocumento($archivoSubido, 'documentos', $creadoPor),
            'creado_por' => $creadoPor,
            'created_at' => $ahora,
            'updated_at' => $ahora,
        ]);
    }

    /**
     * @param array<string, mixed> $datos
     * @param array<string, mixed>|null $archivoSubido una entrada de $_FILES; null o vacío conserva el archivo actual
     */
    public function actualizar(int $id, array $datos, ?array $archivoSubido, int $usuarioId): void
    {
        $existente = $this->obtener($id);

        $cambios = [
            'titulo' => $datos['titulo'],
            'descripcion' => $this->valorONull($datos['descripcion'] ?? null),
        ];

        $hayArchivoNuevo = $archivoSubido !== null && ($archivoSubido['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

        if ($hayArchivoNuevo) {
            $cambios['archivo'] = $this->subidaArchivo->guardarDocumento($archivoSubido, 'documentos', $usuarioId);
        }

        $this->documentos->actualizar($id, $cambios);

        // El nuevo archivo ya quedó guardado y asignado — ahora sí se puede
        // borrar el anterior sin arriesgarse a perder ambos si algo falla.
        if ($hayArchivoNuevo) {
            $this->subidaArchivo->eliminar((string) $existente['archivo']);
        }
    }

    public function eliminar(int $id): void
    {
        $documento = $this->obtener($id);
        $this->documentos->eliminar($id);
        $this->subidaArchivo->eliminar((string) $documento['archivo']);
    }

    private function valorONull(mixed $valor): ?string
    {
        return $valor !== null && $valor !== '' ? (string) $valor : null;
    }
}
