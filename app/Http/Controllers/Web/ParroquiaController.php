<?php

declare(strict_types=1);

namespace CantaMisa\Http\Controllers\Web;

use CantaMisa\Core\Request;
use CantaMisa\Core\Response;
use CantaMisa\Core\View;
use CantaMisa\Services\ParroquiaService;

final class ParroquiaController
{
    public function __construct(
        private readonly View $view,
        private readonly ParroquiaService $parroquias,
    ) {
    }

    public function index(Request $request): Response
    {
        return Response::html($this->view->render('pages/parroquias/index', [
            'parroquias' => $this->parroquias->listarPublicadas(),
        ]));
    }

    public function show(Request $request, string $slug): Response
    {
        return Response::html($this->view->render('pages/parroquias/show', $this->parroquias->obtenerPorSlug($slug)));
    }
}
