<?php

declare(strict_types=1);

namespace CantaMisa\Services;

use CantaMisa\Core\Exceptions\NoEncontradoException;
use CantaMisa\Core\Exceptions\ValidacionException;
use CantaMisa\Repositories\ParroquiaRepository;
use CantaMisa\Support\SubidaArchivo;
use CantaMisa\Support\Slug;
use CantaMisa\Support\Ulid;

final class ParroquiaAdminService
{
    public const ESTADOS = ['borrador', 'publicado'];

    /**
     * Palabras reservadas por otras rutas raíz (§ el slug de una parroquia
     * vive en "/", no en "/parroquias/", así que no puede chocar con ellas).
     * No se puede derivar esto de Router::existeRuta() porque, una vez
     * registrada la ruta de respaldo "/{slug}" de las parroquias, esa misma
     * ruta haría que CUALQUIER slug "exista" — el catch-all se traga la
     * pregunta.
     */
    private const SLUGS_RESERVADOS = [
        'admin', 'cantos', 'autores', 'blog', 'documentos', 'liturgia', 'listas', 'media',
        'perfil', 'registro', 'login', 'logout', 'parroquias', 'donar', 'api',
    ];

    public function __construct(
        private readonly ParroquiaRepository $parroquias,
        private readonly SubidaArchivo $subidaArchivo,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarTodos(?string $busqueda = null, ?string $estado = null): array
    {
        return $this->parroquias->listarTodosAdmin($busqueda, $estado);
    }

    public function contarTodos(): int
    {
        return $this->parroquias->contarTodos();
    }

    /**
     * @return array{totalParroquias: int, publicadas: int, borradores: int}
     */
    public function resumen(): array
    {
        return $this->parroquias->resumen();
    }

    /**
     * @return array<string, mixed>
     */
    public function obtener(int $id): array
    {
        $parroquia = $this->parroquias->buscarPorId($id);

        if ($parroquia === null) {
            throw new NoEncontradoException("La parroquia #{$id} no existe.");
        }

        return $parroquia;
    }

    /**
     * @param array<string, mixed> $datos
     * @param array<string, mixed>|null $archivoPortada una entrada de $_FILES
     */
    public function crear(array $datos, int $creadoPor, ?array $archivoPortada = null): int
    {
        $ahora = date('Y-m-d H:i:s');
        $estado = $this->estadoValido($datos['estado'] ?? 'borrador');

        return $this->parroquias->crear([
            'ulid' => Ulid::generar(),
            'nombre' => $datos['nombre'],
            'slug' => $this->generarSlugUnico((string) $datos['nombre']),
            'diocesis' => $this->valorONull($datos['diocesis'] ?? null),
            'pais_id' => isset($datos['pais_id']) && $datos['pais_id'] !== '' ? (int) $datos['pais_id'] : null,
            'direccion' => $this->valorONull($datos['direccion'] ?? null),
            'telefono' => $this->valorONull($datos['telefono'] ?? null),
            'email' => $this->valorONull($datos['email'] ?? null),
            'sitio_web' => $this->valorONull($datos['sitio_web'] ?? null),
            'portada' => $this->procesarPortada($archivoPortada, $creadoPor),
            'descripcion' => $this->valorONull($datos['descripcion'] ?? null),
            'sacramentos' => $this->valorONull($datos['sacramentos'] ?? null),
            'actividades' => $this->valorONull($datos['actividades'] ?? null),
            'estado' => $estado,
            'creado_por' => $creadoPor,
            'created_at' => $ahora,
            'updated_at' => $ahora,
        ]);
    }

    /**
     * @param array<string, mixed> $datos
     * @param array<string, mixed>|null $archivoPortada
     */
    public function actualizar(int $id, array $datos, ?array $archivoPortada, ?int $usuarioId): void
    {
        $existente = $this->obtener($id);
        $estado = $this->estadoValido($datos['estado'] ?? 'borrador');

        $slug = $existente['slug'];
        if ($datos['nombre'] !== $existente['nombre']) {
            $slug = $this->generarSlugUnico((string) $datos['nombre'], $id);
        }

        $cambios = [
            'nombre' => $datos['nombre'],
            'slug' => $slug,
            'diocesis' => $this->valorONull($datos['diocesis'] ?? null),
            'pais_id' => isset($datos['pais_id']) && $datos['pais_id'] !== '' ? (int) $datos['pais_id'] : null,
            'direccion' => $this->valorONull($datos['direccion'] ?? null),
            'telefono' => $this->valorONull($datos['telefono'] ?? null),
            'email' => $this->valorONull($datos['email'] ?? null),
            'sitio_web' => $this->valorONull($datos['sitio_web'] ?? null),
            'descripcion' => $this->valorONull($datos['descripcion'] ?? null),
            'sacramentos' => $this->valorONull($datos['sacramentos'] ?? null),
            'actividades' => $this->valorONull($datos['actividades'] ?? null),
            'estado' => $estado,
        ];

        $portadaUlid = $this->procesarPortada($archivoPortada, $usuarioId);
        if ($portadaUlid !== null) {
            $cambios['portada'] = $portadaUlid;
        }

        $this->parroquias->actualizar($id, $cambios);

        if ($portadaUlid !== null && $existente['portada'] !== null) {
            $this->subidaArchivo->eliminar((string) $existente['portada']);
        }
    }

    public function eliminar(int $id): void
    {
        $this->obtener($id);
        $this->parroquias->eliminar($id);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarHorarios(int $parroquiaId): array
    {
        return $this->parroquias->listarHorarios($parroquiaId);
    }

    /**
     * @param array<string, mixed> $datos
     */
    public function agregarHorario(int $parroquiaId, array $datos): int
    {
        $this->obtener($parroquiaId);

        $dia = (int) ($datos['dia_semana'] ?? 0);
        if ($dia < 1 || $dia > 7) {
            throw new ValidacionException(['dia_semana' => ['Elegí un día válido.']]);
        }

        return $this->parroquias->crearHorario([
            'parroquia_id' => $parroquiaId,
            'dia_semana' => $dia,
            'hora' => $datos['hora'],
            'tipo' => $datos['tipo'],
            'notas' => $this->valorONull($datos['notas'] ?? null),
            'orden' => $dia * 100 + (int) str_replace(':', '', (string) $datos['hora']),
        ]);
    }

    public function eliminarHorario(int $parroquiaId, int $horarioId): void
    {
        if ($this->parroquias->buscarHorario($horarioId, $parroquiaId) === null) {
            throw new NoEncontradoException("El horario #{$horarioId} no existe.");
        }

        $this->parroquias->eliminarHorario($horarioId);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarImagenes(int $parroquiaId): array
    {
        return $this->parroquias->listarImagenes($parroquiaId);
    }

    /**
     * @param array<string, mixed> $archivoSubido una entrada de $_FILES
     */
    public function agregarImagen(int $parroquiaId, array $archivoSubido, ?int $usuarioId): int
    {
        $this->obtener($parroquiaId);

        return $this->parroquias->crearImagen([
            'parroquia_id' => $parroquiaId,
            'archivo' => $this->subidaArchivo->guardarImagen($archivoSubido, 'parroquias', $usuarioId),
            'orden' => count($this->parroquias->listarImagenes($parroquiaId)),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function eliminarImagen(int $parroquiaId, int $imagenId): void
    {
        $imagen = $this->parroquias->buscarImagen($imagenId, $parroquiaId);

        if ($imagen === null) {
            throw new NoEncontradoException("La imagen #{$imagenId} no existe.");
        }

        $this->parroquias->eliminarImagen($imagenId);
        $this->subidaArchivo->eliminar((string) $imagen['archivo']);
    }

    /**
     * @param array<string, mixed>|null $archivoPortada
     */
    private function procesarPortada(?array $archivoPortada, ?int $usuarioId): ?string
    {
        if ($archivoPortada === null || ($archivoPortada['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        return $this->subidaArchivo->guardarImagen($archivoPortada, 'parroquias', $usuarioId);
    }

    private function estadoValido(mixed $estado): string
    {
        $estado = (string) $estado;

        return in_array($estado, self::ESTADOS, true) ? $estado : 'borrador';
    }

    private function generarSlugUnico(string $nombre, ?int $exceptoId = null): string
    {
        $base = Slug::generar($nombre);
        $slug = $base;
        $sufijo = 2;

        while (in_array($slug, self::SLUGS_RESERVADOS, true) || $this->parroquias->existeSlug($slug, $exceptoId)) {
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
