<?php

declare(strict_types=1);

namespace CantaMisa\Http\Controllers\Web;

use CantaMisa\Core\Request;
use CantaMisa\Core\Response;
use CantaMisa\Core\View;
use CantaMisa\Services\ArticuloService;

final class ArticuloController
{
    public function __construct(
        private readonly View $view,
        private readonly ArticuloService $articulos,
    ) {
    }

    public function index(Request $request): Response
    {
        // Las píldoras de categoría llegan como ?categoria=… (slug); se filtra
        // en la consulta para que el resultado sea enlazable y compartible.
        $categoria = trim((string) $request->input('categoria', ''));

        return Response::html($this->view->render('pages/blog/index', [
            'articulos' => $this->articulos->catalogo($categoria !== '' ? $categoria : null),
            'categorias' => $this->articulos->categoriasConArticulos(),
            'categoriaActiva' => $categoria,
        ]));
    }

    public function show(Request $request, string $slug): Response
    {
        return Response::html($this->view->render('pages/blog/show', [
            'articulo' => $this->articulos->obtenerPorSlug($slug),
        ]));
    }
}
