<?php

declare(strict_types=1);

namespace CantaMisa\Http\Controllers\Web\Admin;

use CantaMisa\Core\Request;
use CantaMisa\Core\Response;
use CantaMisa\Core\Session;
use CantaMisa\Core\View;
use CantaMisa\Services\AvatarAdminService;
use CantaMisa\Services\PerfilService;

final class AvatarController
{
    public function __construct(
        private readonly View $view,
        private readonly AvatarAdminService $avatares,
        private readonly PerfilService $perfil,
    ) {
    }

    public function index(Request $request): Response
    {
        return Response::html($this->view->render('pages/admin/avatares/index', [
            'usuario' => $this->perfil->actual(),
            'avatares' => $this->avatares->listarTodos(),
        ], 'layouts/admin'));
    }

    public function guardar(Request $request): Response
    {
        $this->avatares->crear((array) $request->archivo('archivo'), $this->perfil->actual()->id);

        Session::flash('exito', 'Avatar cargado.');

        return Response::redireccion(route('admin.avatares.index'));
    }

    public function eliminar(Request $request, int $id): Response
    {
        $this->avatares->eliminar($id);

        Session::flash('exito', 'Avatar eliminado.');

        return Response::redireccion(route('admin.avatares.index'));
    }
}
