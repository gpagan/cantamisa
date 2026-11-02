<?php

declare(strict_types=1);

namespace CantaMisa\Http\Controllers\Web\Admin;

use CantaMisa\Core\Request;
use CantaMisa\Core\Response;
use CantaMisa\Core\Session;
use CantaMisa\Core\Validator;
use CantaMisa\Core\View;
use CantaMisa\Repositories\TiempoLiturgicoRepository;
use CantaMisa\Services\ConfiguracionInicioService;
use CantaMisa\Services\PerfilService;

final class InicioController
{
    public function __construct(
        private readonly View $view,
        private readonly ConfiguracionInicioService $configuracion,
        private readonly TiempoLiturgicoRepository $tiempos,
        private readonly PerfilService $perfil,
    ) {
    }

    public function mostrar(Request $request): Response
    {
        return Response::html($this->view->render('pages/admin/inicio', [
            'usuario' => $this->perfil->actual(),
            'configuracion' => $this->configuracion->obtener(),
            'tiempos' => $this->tiempos->listarTodos(),
        ], 'layouts/admin'));
    }

    public function actualizar(Request $request): Response
    {
        $datos = Validator::validar($request->todos(), [
            'tiempo_id' => 'string',
            'semana' => 'string|max:100',
        ]);

        $tiempoId = isset($datos['tiempo_id']) && $datos['tiempo_id'] !== '' ? (int) $datos['tiempo_id'] : null;
        $this->configuracion->actualizar($tiempoId, (string) ($datos['semana'] ?? ''));

        Session::flash('exito', 'Portada del inicio actualizada.');

        return Response::redireccion(route('admin.inicio.mostrar'));
    }
}
