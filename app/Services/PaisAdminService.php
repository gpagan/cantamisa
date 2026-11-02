<?php

declare(strict_types=1);

namespace CantaMisa\Services;

use CantaMisa\Core\Exceptions\NoEncontradoException;
use CantaMisa\Core\Exceptions\ValidacionException;
use CantaMisa\Repositories\PaisRepository;
use CantaMisa\Support\Slug;
use CantaMisa\Support\SubidaArchivo;
use CantaMisa\Support\Ulid;

final class PaisAdminService
{
    private const CATEGORIA_BANDERA = 'banderas';

    public function __construct(
        private readonly PaisRepository $paises,
        private readonly SubidaArchivo $archivos,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listar(?string $busqueda = null, ?string $continente = null): array
    {
        return $this->paises->listarParaAdmin($busqueda, $continente);
    }

    public function contarTodos(): int
    {
        return $this->paises->contarTodos();
    }

    /**
     * @return array<string, int>
     */
    public function contarPorContinente(): array
    {
        return $this->paises->contarPorContinente();
    }

    /**
     * @return array{totalPaises: int, activos: int, continentes: int}
     */
    public function resumen(): array
    {
        return $this->paises->resumen();
    }

    /**
     * @return array<string, mixed>
     */
    public function obtener(int $id): array
    {
        $fila = $this->paises->buscarPorId($id);

        if ($fila === null) {
            throw new NoEncontradoException("El país #{$id} no existe.");
        }

        return $fila;
    }

    /**
     * @param array<string, mixed> $datos
     * @param array<string, mixed>|null $archivoSubido entrada de $_FILES['bandera']
     */
    public function crear(array $datos, ?array $archivoSubido, int $usuarioId): int
    {
        $codigo = $this->normalizarIso2((string) $datos['codigo_iso2']);

        if ($this->paises->existeIso2($codigo)) {
            throw new ValidacionException(['codigo_iso2' => ["Ya existe un país con el código «{$codigo}»."]]);
        }

        $continente = $this->normalizarContinente($datos['continente'] ?? null);
        $ahora = date('Y-m-d H:i:s');

        return $this->paises->crear([
            'ulid' => Ulid::generar(),
            'nombre' => (string) $datos['nombre'],
            'nombre_en' => $this->valorONull($datos['nombre_en'] ?? null),
            'codigo_iso2' => $codigo,
            'codigo_iso3' => $this->normalizarIso3($datos['codigo_iso3'] ?? null),
            'slug' => $this->generarSlugUnico((string) $datos['nombre']),
            'continente' => $continente,
            'bandera' => $this->guardarBandera($archivoSubido, $usuarioId),
            'es_activo' => $this->booleano($datos),
            'orden' => $this->paises->siguienteOrden($continente),
            'created_at' => $ahora,
            'updated_at' => $ahora,
        ]);
    }

    /**
     * @param array<string, mixed> $datos
     * @param array<string, mixed>|null $archivoSubido
     */
    public function actualizar(int $id, array $datos, ?array $archivoSubido, int $usuarioId): void
    {
        $existente = $this->obtener($id);
        $codigo = $this->normalizarIso2((string) $datos['codigo_iso2']);

        if ($this->paises->existeIso2($codigo, $id)) {
            throw new ValidacionException(['codigo_iso2' => ["Ya existe otro país con el código «{$codigo}»."]]);
        }

        $slug = $existente['slug'];
        if ($datos['nombre'] !== $existente['nombre']) {
            $slug = $this->generarSlugUnico((string) $datos['nombre'], $id);
        }

        $payload = [
            'nombre' => (string) $datos['nombre'],
            'nombre_en' => $this->valorONull($datos['nombre_en'] ?? null),
            'codigo_iso2' => $codigo,
            'codigo_iso3' => $this->normalizarIso3($datos['codigo_iso3'] ?? null),
            'slug' => $slug,
            'continente' => $this->normalizarContinente($datos['continente'] ?? null),
            'es_activo' => $this->booleano($datos),
        ];

        if (isset($datos['orden']) && $datos['orden'] !== '') {
            $payload['orden'] = (int) $datos['orden'];
        }

        $banderaAnterior = $existente['bandera'] !== null ? (string) $existente['bandera'] : null;

        if ($this->haySubida($archivoSubido)) {
            $payload['bandera'] = $this->guardarBandera($archivoSubido, $usuarioId);

            if ($banderaAnterior !== null) {
                $this->archivos->eliminar($banderaAnterior);
            }
        } elseif ($this->quitarBandera($datos)) {
            $payload['bandera'] = null;

            if ($banderaAnterior !== null) {
                $this->archivos->eliminar($banderaAnterior);
            }
        }

        $this->paises->actualizar($id, $payload);
    }

    public function eliminar(int $id): void
    {
        $pais = $this->obtener($id);
        $totalUsuarios = $this->paises->contarUsuariosQueLoUsan($id);

        if ($totalUsuarios > 0) {
            $plural = $totalUsuarios === 1 ? 'usuario tiene' : 'usuarios tienen';

            throw new ValidacionException([
                'pais' => ["No se puede eliminar: {$totalUsuarios} {$plural} este país como su país de registro. "
                    . 'Desactívalo (Activo = No) o cambia el país de esos usuarios primero.'],
            ]);
        }

        if ($pais['bandera'] !== null) {
            $this->archivos->eliminar((string) $pais['bandera']);
        }

        $this->paises->eliminar($id);
    }

    /**
     * @param array<string, mixed>|null $archivoSubido
     */
    private function haySubida(?array $archivoSubido): bool
    {
        return $archivoSubido !== null
            && isset($archivoSubido['error'])
            && $archivoSubido['error'] === UPLOAD_ERR_OK
            && (int) ($archivoSubido['size'] ?? 0) > 0;
    }

    /**
     * @param array<string, mixed>|null $archivoSubido
     */
    private function guardarBandera(?array $archivoSubido, int $usuarioId): ?string
    {
        if (!$this->haySubida($archivoSubido)) {
            return null;
        }

        /** @var array<string, mixed> $archivoSubido */
        return $this->archivos->guardarImagen($archivoSubido, self::CATEGORIA_BANDERA, $usuarioId);
    }

    /**
     * @param array<string, mixed> $datos
     */
    private function quitarBandera(array $datos): bool
    {
        return isset($datos['quitar_bandera']) && $datos['quitar_bandera'] !== '';
    }

    private function normalizarIso2(string $codigo): string
    {
        return strtoupper(trim($codigo));
    }

    private function normalizarIso3(mixed $codigo): ?string
    {
        $valor = $this->valorONull($codigo);

        return $valor === null ? null : strtoupper($valor);
    }

    private function normalizarContinente(mixed $continente): ?string
    {
        $valor = $this->valorONull($continente);

        if ($valor === null) {
            return null;
        }

        $valor = strtolower(trim($valor));

        if (!in_array($valor, PaisRepository::CONTINENTES, true)) {
            throw new ValidacionException([
                'continente' => ['Continente no válido. Usa uno de: ' . implode(', ', PaisRepository::CONTINENTES) . '.'],
            ]);
        }

        return $valor;
    }

    /**
     * @param array<string, mixed> $datos
     */
    private function booleano(array $datos): int
    {
        return isset($datos['es_activo']) && $datos['es_activo'] !== '' ? 1 : 0;
    }

    private function generarSlugUnico(string $nombre, ?int $exceptoId = null): string
    {
        $base = Slug::generar($nombre);
        $slug = $base;
        $sufijo = 2;

        while ($this->paises->existeSlug($slug, $exceptoId)) {
            $slug = $base . '-' . $sufijo;
            $sufijo++;
        }

        return $slug;
    }

    private function valorONull(mixed $valor): ?string
    {
        return $valor !== null && trim((string) $valor) !== '' ? trim((string) $valor) : null;
    }
}
