<?php

declare(strict_types=1);

namespace CantaMisa\Http\Controllers\Web;

use CantaMisa\Core\Request;
use CantaMisa\Core\Response;
use CantaMisa\Core\View;
use CantaMisa\Services\DocumentoService;

final class DocumentoController
{
    public function __construct(
        private readonly View $view,
        private readonly DocumentoService $documentos,
    ) {
    }

    public function index(Request $request): Response
    {
        return Response::html($this->view->render('pages/documentos/index', [
            'documentos' => $this->documentos->listarRecientes(200),
        ]));
    }
}
