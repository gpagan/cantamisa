<?php

declare(strict_types=1);

namespace CantaMisa\Http\Controllers\Web\Admin;

use CantaMisa\Core\Request;
use CantaMisa\Core\Response;
use CantaMisa\Core\Validator;
use CantaMisa\Core\View;
use CantaMisa\Repositories\PaisRepository;
use CantaMisa\Services\PerfilService;

final class PerfilController
{
    public function __construct(
        private readonly View $view,
        private readonly PerfilService $perfil,
        private readonly PaisRepository $paises,
    ) {
    }

    public function mostrar(Request $request): Response
    {
        return Response::html($this->view->render('pages/admin/perfil', [
            'usuario' => $this->perfil->actual(),
            'paises' => $this->paises->listarTodos(),
            'avatares' => $this->perfil->avataresDisponibles(),
            'guardado' => $request->input('guardado') === '1',
            'claveActualizada' => $request->input('clave') === '1',
        ], 'layouts/admin'));
    }

    public function actualizar(Request $request): Response
    {
        $datos = Validator::validar($request->todos(), [
            'nombre' => 'required|string|max:100',
            'apellido' => 'string|max:100',
            'pais_id' => 'string',
            'parroquia' => 'string|max:150',
        ]);

        $this->perfil->actualizar($datos);

        return Response::redireccion(route('admin.perfil.mostrar') . '?guardado=1');
    }

    public function actualizarAvatar(Request $request): Response
    {
        $datos = Validator::validar($request->todos(), ['avatar' => 'required|string']);
        $this->perfil->actualizarAvatar((string) $datos['avatar']);

        return Response::redireccion(route('admin.perfil.mostrar') . '?guardado=1');
    }

    public function cambiarClave(Request $request): Response
    {
        $datos = Validator::validar($request->todos(), [
            'clave_actual' => 'required|string',
            'clave_nueva' => 'required|string|min:10',
        ]);

        $this->perfil->cambiarClave((string) $datos['clave_actual'], (string) $datos['clave_nueva']);

        return Response::redireccion(route('admin.perfil.mostrar') . '?clave=1');
    }
}
