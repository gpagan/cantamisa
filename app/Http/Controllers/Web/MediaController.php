<?php

declare(strict_types=1);

namespace CantaMisa\Http\Controllers\Web;

use CantaMisa\Core\Exceptions\NoEncontradoException;
use CantaMisa\Core\Request;
use CantaMisa\Core\Response;
use CantaMisa\Repositories\ArchivoRepository;

final class MediaController
{
    public function __construct(
        private readonly ArchivoRepository $archivos,
        private readonly string $directorioStorage,
    ) {
    }

    public function mostrar(Request $request, string $ulid): Response
    {
        $archivo = $this->archivos->buscarPorUlid($ulid);

        if ($archivo === null) {
            throw new NoEncontradoException("El archivo «{$ulid}» no existe.");
        }

        $rutaAbsoluta = $this->directorioStorage . '/' . $archivo['ruta'];

        if (!is_file($rutaAbsoluta)) {
            throw new NoEncontradoException("El archivo «{$ulid}» no existe en disco.");
        }

        $extension = pathinfo($rutaAbsoluta, PATHINFO_EXTENSION);

        return new Response((string) file_get_contents($rutaAbsoluta), 200, [
            'Content-Type' => (string) $archivo['mime'],
            'Content-Disposition' => 'inline; filename="' . $ulid . ($extension !== '' ? '.' . $extension : '') . '"',
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
