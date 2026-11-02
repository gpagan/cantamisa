<?php

declare(strict_types=1);

namespace CantaMisa\Http\Controllers\Web\Admin;

use CantaMisa\Core\Request;
use CantaMisa\Core\Response;
use CantaMisa\Core\Validator;
use CantaMisa\Core\View;
use CantaMisa\Services\LecturaAdminService;
use CantaMisa\Services\PerfilService;

final class LecturaController
{
    private const REGLAS = [
        'fecha' => 'required|string',
        'tipo' => 'required|in:primera,salmo,segunda,aclamacion,evangelio',
        'cita' => 'required|string|max:255',
        'resumen' => 'string|max:255',
        'texto' => 'string',
        'url_fuente' => 'string|max:255',
    ];

    public function __construct(
        private readonly View $view,
        private readonly LecturaAdminService $lecturas,
        private readonly PerfilService $perfil,
    ) {
    }

    public function index(Request $request): Response
    {
        $busqueda = $request->input('q');
        $busqueda = is_string($busqueda) && trim($busqueda) !== '' ? trim($busqueda) : null;

        return Response::html($this->view->render('pages/admin/lecturas/index', [
            'usuario' => $this->perfil->actual(),
            'lecturas' => $this->lecturas->listarTodos($busqueda),
            'busqueda' => $busqueda,
            'totalGeneral' => $this->lecturas->contarTodos(),
        ], 'layouts/admin'));
    }

    public function crear(Request $request): Response
    {
        return Response::html($this->view->render('pages/admin/lecturas/formulario', [
            'usuario' => $this->perfil->actual(),
            'lectura' => null,
        ], 'layouts/admin'));
    }

    public function guardar(Request $request): Response
    {
        $datos = Validator::validar($request->todos(), self::REGLAS);
        $this->lecturas->crear($datos);

        return Response::redireccion(route('admin.lecturas.index'));
    }

    public function editar(Request $request, int $id): Response
    {
        return Response::html($this->view->render('pages/admin/lecturas/formulario', [
            'usuario' => $this->perfil->actual(),
            'lectura' => $this->lecturas->obtener($id),
        ], 'layouts/admin'));
    }

    public function actualizar(Request $request, int $id): Response
    {
        $datos = Validator::validar($request->todos(), self::REGLAS);
        $this->lecturas->actualizar($id, $datos);

        return Response::redireccion(route('admin.lecturas.index'));
    }

    public function eliminar(Request $request, int $id): Response
    {
        $this->lecturas->eliminar($id);

        return Response::redireccion(route('admin.lecturas.index'));
    }
}
