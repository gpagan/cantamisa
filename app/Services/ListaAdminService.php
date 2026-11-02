<?php

declare(strict_types=1);

namespace CantaMisa\Services;

use CantaMisa\Core\Exceptions\NoEncontradoException;
use CantaMisa\Core\Exceptions\ValidacionException;
use CantaMisa\Repositories\CantoRepository;
use CantaMisa\Repositories\ListaRepository;
use CantaMisa\Support\Ulid;

final class ListaAdminService
{
    public function __construct(
        private readonly ListaRepository $listas,
        private readonly CantoRepository $cantos,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarTodas(): array
    {
        return $this->listas->listarTodasAdmin();
    }

    /**
     * @return array{lista: array<string, mixed>, cantoIdsSeleccionados: array<int, int>}
     */
    public function obtener(int $id): array
    {
        $lista = $this->listas->buscarPorId($id);

        if ($lista === null) {
            throw new NoEncontradoException("La misa #{$id} no existe.");
        }

        return ['lista' => $lista, 'cantoIdsSeleccionados' => $this->listas->cantoIdsDe($id)];
    }

    /**
     * Cantos publicados para el buscador del formulario: título, autor y
     * slug ya resueltos por CantoRepository, el contenido de su versión
     * principal (para la vista previa y para poder buscar por letra), y si
     * ese canto ya se usó en otra misa pasada (y cuál), para no repetirlo
     * sin querer. `$exceptoListaId` es la misa que se está editando — no
     * cuenta como "uso anterior" de sí misma.
     *
     * @return array<int, array{id: int, titulo: string, slug: string, autor: ?string, momento: ?string, tono: ?string, contenidoChordpro: ?string, usadoAntes: ?array{titulo: string, fecha: string}}>
     */
    public function cantosDisponibles(int $exceptoListaId = 0): array
    {
        $usos = $this->listas->usosPasadosPorCanto(hoyLocal(), $exceptoListaId);

        // Un canto por fila: la cantidad de cantos publicados hoy es chica
        // (decenas, no miles), así que una consulta extra por canto para su
        // letra no pesa. ponytail: si el catálogo crece mucho, esto conviene
        // resolverlo en una sola consulta con JOIN, como ya hace
        // ListaRepository::itemsDe() para los cantos ya elegidos.
        return array_map(
            function (\CantaMisa\Models\Canto $canto) use ($usos): array {
                $version = $this->cantos->versionPrincipal($canto->id);

                return [
                    'id' => $canto->id,
                    'titulo' => $canto->titulo,
                    'slug' => $canto->slug,
                    'autor' => $canto->creditos[0]->nombre ?? null,
                    'momento' => $canto->momentos[0] ?? null,
                    'tono' => $version?->tono,
                    'contenidoChordpro' => $version?->contenidoChordpro,
                    'usadoAntes' => $usos[$canto->id] ?? null,
                ];
            },
            $this->cantos->listarPublicados()
        );
    }

    /**
     * @param array<string, mixed> $datos
     * @param array<int, string> $cantoIds
     */
    public function crear(array $datos, array $cantoIds, int $creadoPor): int
    {
        $fechaCelebracion = $this->validarFecha($datos['fecha_celebracion']);
        $cantoIds = $this->validarCantos($cantoIds);

        $ahora = date('Y-m-d H:i:s');
        $id = $this->listas->crear([
            'ulid' => Ulid::generar(),
            'titulo' => $datos['titulo'],
            'fecha_celebracion' => $fechaCelebracion,
            'creado_por' => $creadoPor,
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
    public function actualizar(int $id, array $datos, array $cantoIds): void
    {
        $this->obtener($id);
        $fechaCelebracion = $this->validarFecha($datos['fecha_celebracion']);
        $cantoIds = $this->validarCantos($cantoIds);

        $this->listas->actualizar($id, [
            'titulo' => $datos['titulo'],
            'fecha_celebracion' => $fechaCelebracion,
        ]);

        $this->listas->reemplazarCantos($id, $cantoIds);
    }

    public function eliminar(int $id): void
    {
        $this->obtener($id);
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
            throw new ValidacionException(['cantos' => ['Elige al menos un canto para la misa.']]);
        }

        return $cantoIds;
    }
}
