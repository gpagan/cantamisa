<?php

declare(strict_types=1);

namespace CantaMisa\Http\Controllers\Web\Admin;

use CantaMisa\Core\Request;
use CantaMisa\Core\Response;
use CantaMisa\Core\Validator;
use CantaMisa\Core\View;
use CantaMisa\Services\MomentoLiturgicoAdminService;
use CantaMisa\Services\PerfilService;

final class MomentoController
{
    private const REGLAS = [
        'nombre' => 'required|string|max:100',
        'descripcion_guia' => 'string',
        'es_ordinario' => 'string',
    ];

    public function __construct(
        private readonly View $view,
        private readonly MomentoLiturgicoAdminService $momentos,
        private readonly PerfilService $perfil,
    ) {
    }

    public function index(Request $request): Response
    {
        $busqueda = $request->input('q');
        $busqueda = is_string($busqueda) && trim($busqueda) !== '' ? trim($busqueda) : null;

        return Response::html($this->view->render('pages/admin/momentos/index', [
            'usuario' => $this->perfil->actual(),
            'momentos' => $this->momentos->listarTodos($busqueda),
            'busqueda' => $busqueda,
            'totalGeneral' => $this->momentos->contarTodos(),
        ], 'layouts/admin'));
    }

    public function crear(Request $request): Response
    {
        return Response::html($this->view->render('pages/admin/momentos/formulario', [
            'usuario' => $this->perfil->actual(),
            'momento' => null,
        ], 'layouts/admin'));
    }

    public function guardar(Request $request): Response
    {
        $datos = Validator::validar($request->todos(), self::REGLAS);
        $this->momentos->crear($datos);

        return Response::redireccion(route('admin.momentos.index'));
    }

    public function editar(Request $request, int $id): Response
    {
        return Response::html($this->view->render('pages/admin/momentos/formulario', [
            'usuario' => $this->perfil->actual(),
            'momento' => $this->momentos->obtener($id),
        ], 'layouts/admin'));
    }

    public function actualizar(Request $request, int $id): Response
    {
        $datos = Validator::validar($request->todos(), [...self::REGLAS, 'orden' => 'required|string']);
        $this->momentos->actualizar($id, $datos);

        return Response::redireccion(route('admin.momentos.index'));
    }

    public function eliminar(Request $request, int $id): Response
    {
        $this->momentos->eliminar($id);

        return Response::redireccion(route('admin.momentos.index'));
    }
}
