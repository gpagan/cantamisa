<?php

declare(strict_types=1);

namespace CantaMisa\Http\Controllers\Web\Admin;

use CantaMisa\Core\Request;
use CantaMisa\Core\Response;
use CantaMisa\Core\Validator;
use CantaMisa\Core\View;
use CantaMisa\Services\CategoriaBlogAdminService;
use CantaMisa\Services\PerfilService;

final class CategoriaBlogController
{
    private const REGLAS = [
        'nombre' => 'required|string|max:100',
    ];

    public function __construct(
        private readonly View $view,
        private readonly CategoriaBlogAdminService $categorias,
        private readonly PerfilService $perfil,
    ) {
    }

    public function index(Request $request): Response
    {
        $busqueda = $request->input('q');
        $busqueda = is_string($busqueda) && trim($busqueda) !== '' ? trim($busqueda) : null;

        return Response::html($this->view->render('pages/admin/categorias-blog/index', [
            'usuario' => $this->perfil->actual(),
            'categorias' => $this->categorias->listarTodasConConteo($busqueda),
            'busqueda' => $busqueda,
            'totalGeneral' => $this->categorias->contarTodas(),
            'resumen' => $this->categorias->resumenUso(),
        ], 'layouts/admin'));
    }

    public function crear(Request $request): Response
    {
        return Response::html($this->view->render('pages/admin/categorias-blog/formulario', [
            'usuario' => $this->perfil->actual(),
            'categoria' => null,
        ], 'layouts/admin'));
    }

    public function guardar(Request $request): Response
    {
        $datos = Validator::validar($request->todos(), self::REGLAS);
        $this->categorias->crear($datos);

        return Response::redireccion(route('admin.categoriasBlog.index'));
    }

    public function editar(Request $request, int $id): Response
    {
        return Response::html($this->view->render('pages/admin/categorias-blog/formulario', [
            'usuario' => $this->perfil->actual(),
            'categoria' => $this->categorias->obtener($id),
        ], 'layouts/admin'));
    }

    public function actualizar(Request $request, int $id): Response
    {
        $datos = Validator::validar($request->todos(), [...self::REGLAS, 'orden' => 'required|string']);
        $this->categorias->actualizar($id, $datos);

        return Response::redireccion(route('admin.categoriasBlog.index'));
    }

    public function eliminar(Request $request, int $id): Response
    {
        $this->categorias->eliminar($id);

        return Response::redireccion(route('admin.categoriasBlog.index'));
    }
}
