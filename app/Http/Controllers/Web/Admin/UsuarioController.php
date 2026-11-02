<?php

declare(strict_types=1);

namespace CantaMisa\Http\Controllers\Web\Admin;

use CantaMisa\Core\Request;
use CantaMisa\Core\Response;
use CantaMisa\Core\Session;
use CantaMisa\Core\Validator;
use CantaMisa\Core\View;
use CantaMisa\Repositories\PaisRepository;
use CantaMisa\Services\PerfilService;
use CantaMisa\Services\UsuarioAdminService;

final class UsuarioController
{
    private const REGLAS = [
        'nombre' => 'required|string|max:100',
        'apellido' => 'string|max:100',
        'email' => 'required|email|max:180',
        'parroquia' => 'string|max:150',
        'pais_id' => 'string',
        'rol' => 'required|string',
        'plan' => 'required|string',
        'clave_nueva' => 'string|min:10',
    ];

    public function __construct(
        private readonly View $view,
        private readonly UsuarioAdminService $usuarios,
        private readonly PerfilService $perfil,
        private readonly PaisRepository $paises,
    ) {
    }

    public function index(Request $request): Response
    {
        $busqueda = $this->texto($request->input('q'));
        $rol = $this->texto($request->input('rol'));

        return Response::html($this->view->render('pages/admin/usuarios/index', [
            'usuario' => $this->perfil->actual(),
            'usuarios' => $this->usuarios->listarTodos($busqueda, $rol),
            'busqueda' => $busqueda,
            'rol' => $rol,
            'roles' => array_keys(config('roles', [])),
            'totalGeneral' => $this->usuarios->contarTodos(),
        ], 'layouts/admin'));
    }

    public function editar(Request $request, int $id): Response
    {
        return Response::html($this->view->render('pages/admin/usuarios/formulario', [
            'usuario' => $this->perfil->actual(),
            'usuarioEditado' => $this->usuarios->obtener($id),
            'roles' => array_keys(config('roles', [])),
            'paises' => $this->paises->listarTodos(),
            'avatares' => $this->usuarios->avataresDisponibles(),
        ], 'layouts/admin'));
    }

    public function actualizar(Request $request, int $id): Response
    {
        $datos = Validator::validar($request->todos(), self::REGLAS);
        $this->usuarios->actualizar($id, $datos);

        Session::flash('exito', 'Cambios guardados.');

        return Response::redireccion(route('admin.usuarios.editar', ['id' => $id]));
    }

    public function actualizarAvatar(Request $request, int $id): Response
    {
        $datos = Validator::validar($request->todos(), ['avatar' => 'required|string']);
        $this->usuarios->actualizarAvatar($id, (string) $datos['avatar']);

        Session::flash('exito', 'Cambios guardados.');

        return Response::redireccion(route('admin.usuarios.editar', ['id' => $id]));
    }

    public function eliminar(Request $request, int $id): Response
    {
        $this->usuarios->eliminar($id, $this->perfil->actual()->id);

        Session::flash('exito', 'Usuario eliminado.');

        return Response::redireccion(route('admin.usuarios.index'));
    }

    private function texto(mixed $valor): ?string
    {
        return is_string($valor) && trim($valor) !== '' ? trim($valor) : null;
    }
}
