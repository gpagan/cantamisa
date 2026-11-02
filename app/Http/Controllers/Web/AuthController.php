<?php

declare(strict_types=1);

namespace CantaMisa\Http\Controllers\Web;

use CantaMisa\Core\Request;
use CantaMisa\Core\Response;
use CantaMisa\Core\Validator;
use CantaMisa\Core\View;
use CantaMisa\Repositories\PaisRepository;
use CantaMisa\Services\AuthService;

final class AuthController
{
    public function __construct(
        private readonly View $view,
        private readonly AuthService $auth,
        private readonly PaisRepository $paises,
    ) {
    }

    public function mostrarRegistro(Request $request): Response
    {
        return Response::html($this->view->render('pages/auth/registro', [
            'paises' => $this->paises->listarTodos(),
        ]));
    }

    public function registrar(Request $request): Response
    {
        $datos = Validator::validar($request->todos(), [
            'nombre' => 'required|string|max:100',
            'apellido' => 'string|max:100',
            'email' => 'required|email|max:180',
            'password' => 'required|string|min:10',
            'pais_id' => 'string',
            'parroquia' => 'string|max:150',
        ]);

        $this->auth->registrar($datos);

        return Response::redireccion(route('cantos.index'));
    }

    public function mostrarLogin(Request $request): Response
    {
        return Response::html($this->view->render('pages/auth/login'));
    }

    public function iniciarSesion(Request $request): Response
    {
        $datos = Validator::validar($request->todos(), [
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $this->auth->autenticar($datos);

        return Response::redireccion(route('cantos.index'));
    }

    public function cerrarSesion(Request $request): Response
    {
        $this->auth->cerrarSesion();

        return Response::redireccion(route('home'));
    }
}
