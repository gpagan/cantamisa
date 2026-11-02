<?php

declare(strict_types=1);

namespace CantaMisa\Http\Controllers\Web\Admin;

use CantaMisa\Core\Request;
use CantaMisa\Core\Response;
use CantaMisa\Core\Session;
use CantaMisa\Core\Validator;
use CantaMisa\Core\View;
use CantaMisa\Repositories\PaisRepository;
use CantaMisa\Services\AutorAdminService;
use CantaMisa\Services\PerfilService;

final class AutorController
{
    private const REGLAS = [
        'nombre' => 'required|string|max:150',
        'bio' => 'string',
        'pais_id' => 'string',
        'sitio_web' => 'string|max:255',
        'youtube' => 'string|max:255',
        'spotify' => 'string|max:255',
        'instagram' => 'string|max:255',
        'tiktok' => 'string|max:255',
        'es_publico' => 'string',
    ];

    public function __construct(
        private readonly View $view,
        private readonly AutorAdminService $autores,
        private readonly PaisRepository $paises,
        private readonly PerfilService $perfil,
    ) {
    }

    public function index(Request $request): Response
    {
        $busqueda = $request->input('q');
        $busqueda = is_string($busqueda) && trim($busqueda) !== '' ? trim($busqueda) : null;

        return Response::html($this->view->render('pages/admin/autores/index', [
            'usuario' => $this->perfil->actual(),
            'autores' => $this->autores->listarTodos($busqueda),
            'busqueda' => $busqueda,
            'totalGeneral' => $this->autores->contarTodos(),
        ], 'layouts/admin'));
    }

    public function crear(Request $request): Response
    {
        return Response::html($this->view->render('pages/admin/autores/formulario', [
            'usuario' => $this->perfil->actual(),
            'autor' => null,
            'paises' => $this->paises->listarTodos(),
        ], 'layouts/admin'));
    }

    public function guardar(Request $request): Response
    {
        $datos = Validator::validar($request->todos(), self::REGLAS);
        $usuarioId = Session::get('usuario_id');

        $this->autores->crear($datos, $request->archivo('foto'), $usuarioId !== null ? (int) $usuarioId : null);

        return Response::redireccion(route('admin.autores.index'));
    }

    public function editar(Request $request, int $id): Response
    {
        return Response::html($this->view->render('pages/admin/autores/formulario', [
            'usuario' => $this->perfil->actual(),
            'autor' => $this->autores->obtener($id),
            'paises' => $this->paises->listarTodos(),
        ], 'layouts/admin'));
    }

    public function actualizar(Request $request, int $id): Response
    {
        $datos = Validator::validar($request->todos(), self::REGLAS);
        $usuarioId = Session::get('usuario_id');

        $this->autores->actualizar($id, $datos, $request->archivo('foto'), $usuarioId !== null ? (int) $usuarioId : null);

        return Response::redireccion(route('admin.autores.index'));
    }

    public function eliminar(Request $request, int $id): Response
    {
        $this->autores->eliminar($id);

        return Response::redireccion(route('admin.autores.index'));
    }
}
