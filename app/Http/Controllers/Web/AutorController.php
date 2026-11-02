<?php

declare(strict_types=1);

namespace CantaMisa\Http\Controllers\Web;

use CantaMisa\Core\Request;
use CantaMisa\Core\Response;
use CantaMisa\Core\View;
use CantaMisa\Services\AutorService;

final class AutorController
{
    public function __construct(
        private readonly View $view,
        private readonly AutorService $autores,
    ) {
    }

    public function index(Request $request): Response
    {
        $pagina = max(1, (int) $request->input('pagina', 1));
        $porPagina = 24;
        $busqueda = $request->input('q');

        $datos = $this->autores->listarPublicos($pagina, $porPagina, $busqueda);

        return Response::html($this->view->render('pages/autores/index', $datos));
    }

    public function show(Request $request, string $slug): Response
    {
        $datos = $this->autores->obtenerPorSlug($slug);

        return Response::html($this->view->render('pages/autores/show', $datos));
    }
}
