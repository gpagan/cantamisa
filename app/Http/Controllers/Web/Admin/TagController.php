<?php

declare(strict_types=1);

namespace CantaMisa\Http\Controllers\Web\Admin;

use CantaMisa\Core\Request;
use CantaMisa\Core\Response;
use CantaMisa\Core\Validator;
use CantaMisa\Core\View;
use CantaMisa\Services\PerfilService;
use CantaMisa\Services\TagAdminService;

final class TagController
{
    private const REGLAS = [
        'nombre' => 'required|string|max:60',
    ];

    public function __construct(
        private readonly View $view,
        private readonly TagAdminService $tags,
        private readonly PerfilService $perfil,
    ) {
    }

    public function index(Request $request): Response
    {
        $busqueda = $request->input('q');
        $busqueda = is_string($busqueda) && trim($busqueda) !== '' ? trim($busqueda) : null;

        return Response::html($this->view->render('pages/admin/tags/index', [
            'usuario' => $this->perfil->actual(),
            'tags' => $this->tags->listarTodos($busqueda),
            'busqueda' => $busqueda,
            'totalGeneral' => $this->tags->contarTodos(),
        ], 'layouts/admin'));
    }

    public function crear(Request $request): Response
    {
        return Response::html($this->view->render('pages/admin/tags/formulario', [
            'usuario' => $this->perfil->actual(),
            'tag' => null,
        ], 'layouts/admin'));
    }

    public function guardar(Request $request): Response
    {
        $datos = Validator::validar($request->todos(), self::REGLAS);
        $this->tags->crear($datos, $this->perfil->actual()->id);

        return Response::redireccion(route('admin.tags.index'));
    }

    public function editar(Request $request, int $id): Response
    {
        return Response::html($this->view->render('pages/admin/tags/formulario', [
            'usuario' => $this->perfil->actual(),
            'tag' => $this->tags->obtener($id),
        ], 'layouts/admin'));
    }

    public function actualizar(Request $request, int $id): Response
    {
        $datos = Validator::validar($request->todos(), self::REGLAS);
        $this->tags->actualizar($id, $datos);

        return Response::redireccion(route('admin.tags.index'));
    }

    public function eliminar(Request $request, int $id): Response
    {
        $this->tags->eliminar($id);

        return Response::redireccion(route('admin.tags.index'));
    }
}
