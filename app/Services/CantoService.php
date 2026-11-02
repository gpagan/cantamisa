<?php

declare(strict_types=1);

namespace CantaMisa\Services;

use CantaMisa\Core\Exceptions\NoEncontradoException;
use CantaMisa\Models\Canto;
use CantaMisa\Models\CantoVersion;
use CantaMisa\Repositories\CantoRepository;
use CantaMisa\Repositories\CantoVersionRepository;
use CantaMisa\Support\ChordProSimple;

final class CantoService
{
    public function __construct(
        private readonly CantoRepository $cantos,
        private readonly CantoVersionRepository $versiones,
    ) {
    }

    /**
     * @return array<int, Canto>
     */
    public function listarPublicados(): array
    {
        return $this->cantos->listarPublicados();
    }

    /**
     * Para la tarjeta "Cantos recientes" del landing.
     *
     * @return array<int, array{titulo: string, slug: string, autor: string, autorFoto: ?string, tono: string, momento: string, totalMeGusta: int, versiones: array{oficial: bool, arreglo: bool}}>
     */
    public function recientesParaLanding(int $limite = 8): array
    {
        return $this->cantos->listarRecientesParaLanding($limite);
    }

    /**
     * Catálogo público de /cantos, ya filtrado por texto y/o momento
     * litúrgico cuando llegan esos parámetros.
     *
     * @return array<int, array<string, mixed>>
     */
    public function catalogo(?string $busqueda = null, ?string $momento = null): array
    {
        return $this->cantos->listarCatalogo($busqueda, $momento);
    }

    /**
     * Momentos litúrgicos que tienen cantos publicados, para las píldoras de
     * filtro del catálogo.
     *
     * @return array<int, array{nombre: string, slug: string, total: int}>
     */
    public function momentosConCantos(): array
    {
        return $this->cantos->momentosConCantos();
    }

    /**
     * @return array{canto: Canto, version: ?CantoVersion, versionCover: ?CantoVersion, medios: array<int, array<string, mixed>>, mediosCover: array<int, array<string, mixed>>, autorPrincipal: ?\CantaMisa\Models\Autor, totalCantosAutor: int, acordes: array<string, int|null>, acordesCover: array<string, int|null>}
     */
    public function obtenerPorSlug(string $slug): array
    {
        $canto = $this->cantos->buscarPorSlug($slug);

        if ($canto === null || $canto->estado !== 'publicado') {
            throw new NoEncontradoException("El canto «{$slug}» no existe.");
        }

        $autorPrincipal = $canto->creditos[0] ?? null;
        $version = $this->cantos->versionPrincipal($canto->id);

        // La versión cover es opcional: la mayoría de los cantos no la
        // tienen todavía — solo se ofrece ver/tocar cuando sí existe.
        $filaCover = $this->versiones->coverDe($canto->id, $version?->id);
        $versionCover = $filaCover !== null ? CantoVersion::desdeFila($filaCover) : null;

        return [
            'canto' => $canto,
            'version' => $version,
            'versionCover' => $versionCover,
            'medios' => $this->cantos->mediosDe($canto->id, $version?->id),
            'mediosCover' => $versionCover !== null ? $this->cantos->mediosDe($canto->id, $versionCover->id) : [],
            'autorPrincipal' => $autorPrincipal,
            'totalCantosAutor' => $autorPrincipal !== null ? $this->cantos->contarPublicadosDeAutor($autorPrincipal->id) : 0,
            'acordes' => $this->acordesVisibles($canto->id, $version),
            'acordesCover' => $versionCover !== null ? $this->acordesVisibles($canto->id, $versionCover) : [],
        ];
    }

    /**
     * Devuelve el total ya incrementado, para mostrarlo sin recargar la
     * página con otra consulta.
     */
    public function darMeGusta(string $slug): int
    {
        $canto = $this->cantos->buscarPorSlug($slug);

        if ($canto === null || $canto->estado !== 'publicado') {
            throw new NoEncontradoException("El canto «{$slug}» no existe.");
        }

        return $this->cantos->incrementarMeGusta($canto->id);
    }

    /**
     * Qué acordes muestran diagrama en el visor: lo que el administrador dejó
     * marcado en /admin/cantos. Si el canto aún no tiene nada marcado —cantos
     * importados, por ejemplo— se cae a detectarlos de los corchetes, que es
     * como venían funcionando hasta ahora.
     *
     * @return array<string, int|null> nombre en la letra => id del catálogo
     */
    private function acordesVisibles(int $cantoId, ?CantoVersion $version): array
    {
        $seleccionados = [];

        foreach ($this->cantos->acordesDe($cantoId) as $acorde) {
            $seleccionados[(string) $acorde['nombre']] = $acorde['acorde_id'] !== null ? (int) $acorde['acorde_id'] : null;
        }

        if ($seleccionados !== [] || $version === null) {
            return $seleccionados;
        }

        $visibles = [];

        foreach (ChordProSimple::acordesUnicos($version->contenidoChordpro) as $nombre) {
            $visibles[$nombre] = null;
        }

        return $visibles;
    }
}
