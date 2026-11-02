<?php

declare(strict_types=1);

namespace CantaMisa\Http\Controllers\Web;

use CantaMisa\Core\Request;
use CantaMisa\Core\Response;
use CantaMisa\Core\Validator;
use CantaMisa\Core\View;
use CantaMisa\Repositories\PaisRepository;
use CantaMisa\Services\CancioneroService;
use CantaMisa\Services\PerfilService;

final class PerfilController
{
    public function __construct(
        private readonly View $view,
        private readonly PerfilService $perfil,
        private readonly PaisRepository $paises,
        private readonly CancioneroService $cancioneros,
    ) {
    }

    public function mostrar(Request $request): Response
    {
        $usuario = $this->perfil->actual();

        return Response::html($this->view->render('pages/perfil/mostrar', [
            'usuario' => $usuario,
            'paises' => $this->paises->listarTodos(),
            'avatares' => $this->perfil->avataresDisponibles(),
            'totalCancioneros' => count($this->cancioneros->listarDe($usuario->id)),
            'guardado' => $request->input('guardado') === '1',
        ]));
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

        return Response::redireccion(route('perfil.mostrar') . '?guardado=1');
    }

    public function actualizarAvatar(Request $request): Response
    {
        $datos = Validator::validar($request->todos(), ['avatar' => 'required|string']);
        $this->perfil->actualizarAvatar((string) $datos['avatar']);

        return Response::redireccion(route('perfil.mostrar') . '?guardado=1');
    }
}
