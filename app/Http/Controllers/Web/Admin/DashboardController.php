<?php

declare(strict_types=1);

namespace CantaMisa\Http\Controllers\Web\Admin;

use CantaMisa\Core\Request;
use CantaMisa\Core\Response;
use CantaMisa\Core\View;
use CantaMisa\Services\EstadisticasService;
use CantaMisa\Services\PerfilService;

final class DashboardController
{
    public function __construct(
        private readonly View $view,
        private readonly PerfilService $perfil,
        private readonly EstadisticasService $estadisticas,
    ) {
    }

    public function index(Request $request): Response
    {
        return Response::html($this->view->render('pages/admin/dashboard', [
            'usuario' => $this->perfil->actual(),
            'musicos' => $this->estadisticas->resumenMusicos(),
        ], 'layouts/admin'));
    }
}
