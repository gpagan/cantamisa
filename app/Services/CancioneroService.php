<?php

declare(strict_types=1);

namespace CantaMisa\Services;

use CantaMisa\Core\Exceptions\NoEncontradoException;
use CantaMisa\Core\Exceptions\ValidacionException;
use CantaMisa\Repositories\CantoRepository;
use CantaMisa\Repositories\ListaRepository;
use CantaMisa\Support\Ulid;

/**
 * "Cancionero": la versión para cualquier usuario de lo que /admin/listas
 * es para el admin — mismo par de tablas (listas/lista_items), mismo visor
 * público y PDF (ListaController, pages/listas/show.php, pdf/lista.php),
 * pero con `tipo = 'personal'` y acotado al dueño (CLAUDE.md §6.5: "Lista"
 * unifica cantorales y misas sugeridas).
 */
final class CancioneroService
{
    public function __construct(
        private readonly ListaRepository $listas,
        private readonly CantoRepository $cantos,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarDe(int $usuarioId): array
    {
        return $this->listas->listarPersonalesDe($usuarioId);
    }

    /**
     * @return array{lista: array<string, mixed>, cantoIdsSeleccionados: array<int, int>}
     */
    public function obtener(int $id, int $usuarioId): array
    {
        $lista = $this->listas->buscarPersonalPorId($id, $usuarioId);

        if ($lista === null) {
            throw new NoEncontradoException("El cancionero #{$id} no existe.");
        }

        return ['lista' => $lista, 'cantoIdsSeleccionados' => $this->listas->cantoIdsDe($id)];
    }

    /**
     * Cantos publicados para el buscador del formulario. A diferencia de
     * ListaAdminService::cantosDisponibles(), sin el aviso de "ya se cantó
     * en otra misa" — eso es para que el admin no repita sin querer un
     * canto en la misa oficial; en un cancionero personal no aplica.
     *
     * @return array<int, array{id: int, titulo: string, slug: string, autor: ?string, momento: ?string, tono: ?string, contenidoChordpro: ?string}>
     */
    public function cantosDisponibles(): array
    {
        return array_map(
            function (\CantaMisa\Models\Canto $canto): array {
                $version = $this->cantos->versionPrincipal($canto->id);

                return [
                    'id' => $canto->id,
                    'titulo' => $canto->titulo,
                    'slug' => $canto->slug,
                    'autor' => $canto->creditos[0]->nombre ?? null,
                    'momento' => $canto->momentos[0] ?? null,
                    'tono' => $version?->tono,
                    'contenidoChordpro' => $version?->contenidoChordpro,
                ];
            },
            $this->cantos->listarPublicados()
        );
    }

    /**
     * @param array<string, mixed> $datos
     * @param array<int, string> $cantoIds
     */
    public function crear(array $datos, array $cantoIds, int $usuarioId): int
    {
        $fecha = $this->validarFecha($datos['fecha_celebracion']);
        $cantoIds = $this->validarCantos($cantoIds);

        $ahora = date('Y-m-d H:i:s');
        $id = $this->listas->crear([
            'ulid' => Ulid::generar(),
            'titulo' => $datos['titulo'],
            'descripcion' => $this->valorONull($datos['descripcion'] ?? null),
            'tipo' => 'personal',
            'fecha_celebracion' => $fecha,
            'creado_por' => $usuarioId,
            'created_at' => $ahora,
            'updated_at' => $ahora,
        ]);

        $this->listas->reemplazarCantos($id, $cantoIds);

        return $id;
    }

    /**
     * @param array<string, mixed> $datos
     * @param array<int, string> $cantoIds
     */
    public function actualizar(int $id, array $datos, array $cantoIds, int $usuarioId): void
    {
        $this->obtener($id, $usuarioId);
        $fecha = $this->validarFecha($datos['fecha_celebracion']);
        $cantoIds = $this->validarCantos($cantoIds);

        $this->listas->actualizar($id, [
            'titulo' => $datos['titulo'],
            'descripcion' => $this->valorONull($datos['descripcion'] ?? null),
            'fecha_celebracion' => $fecha,
        ]);

        $this->listas->reemplazarCantos($id, $cantoIds);
    }

    public function eliminar(int $id, int $usuarioId): void
    {
        $this->obtener($id, $usuarioId);
        $this->listas->eliminar($id);
    }

    private function validarFecha(mixed $valor): string
    {
        $fecha = is_string($valor) ? \DateTimeImmutable::createFromFormat('Y-m-d', $valor) : false;

        if ($fecha === false) {
            throw new ValidacionException(['fecha_celebracion' => ['Debe ser una fecha válida.']]);
        }

        return $fecha->format('Y-m-d');
    }

    /**
     * @param array<int, string> $cantoIds
     * @return array<int, int>
     */
    private function validarCantos(array $cantoIds): array
    {
        $cantoIds = array_values(array_unique(array_map('intval', $cantoIds)));

        if ($cantoIds === []) {
            throw new ValidacionException(['cantos' => ['Elegí al menos un canto para el cancionero.']]);
        }

        return $cantoIds;
    }

    private function valorONull(mixed $valor): ?string
    {
        return $valor !== null && trim((string) $valor) !== '' ? trim((string) $valor) : null;
    }
}
