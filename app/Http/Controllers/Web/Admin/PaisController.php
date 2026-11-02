<?php

declare(strict_types=1);

namespace CantaMisa\Http\Controllers\Web\Admin;

use CantaMisa\Core\Request;
use CantaMisa\Core\Response;
use CantaMisa\Core\Session;
use CantaMisa\Core\Validator;
use CantaMisa\Core\View;
use CantaMisa\Repositories\PaisRepository;
use CantaMisa\Services\PaisAdminService;
use CantaMisa\Services\PerfilService;

final class PaisController
{
    private const REGLAS = [
        'nombre' => 'required|string|max:100',
        'nombre_en' => 'string|max:100',
        'codigo_iso2' => 'required|string|min:2|max:2',
        'codigo_iso3' => 'string|min:3|max:3',
        'continente' => 'string',
        'es_activo' => 'string',
        'quitar_bandera' => 'string',
    ];

    public function __construct(
        private readonly View $view,
        private readonly PaisAdminService $paises,
        private readonly PerfilService $perfil,
    ) {
    }

    public function index(Request $request): Response
    {
        $busqueda = $this->textoOpcional($request->input('q'));
        $continente = $this->textoOpcional($request->input('continente'));

        if ($continente !== null
            && $continente !== PaisRepository::SIN_CONTINENTE
            && !in_array($continente, PaisRepository::CONTINENTES, true)
        ) {
            $continente = null;
        }

        return Response::html($this->view->render('pages/admin/paises/index', [
            'usuario' => $this->perfil->actual(),
            'paises' => $this->paises->listar($busqueda, $continente),
            'busqueda' => $busqueda,
            'continente' => $continente,
            'totalGeneral' => $this->paises->contarTodos(),
            'conteoPorContinente' => $this->paises->contarPorContinente(),
            'resumen' => $this->paises->resumen(),
        ], 'layouts/admin'));
    }

    public function crear(Request $request): Response
    {
        return Response::html($this->view->render('pages/admin/paises/formulario', [
            'usuario' => $this->perfil->actual(),
            'pais' => null,
        ], 'layouts/admin'));
    }

    public function guardar(Request $request): Response
    {
        $datos = Validator::validar($request->todos(), self::REGLAS);
        $this->paises->crear($datos, $request->archivo('bandera'), $this->usuarioId());

        return Response::redireccion(route('admin.paises.index'));
    }

    public function editar(Request $request, int $id): Response
    {
        return Response::html($this->view->render('pages/admin/paises/formulario', [
            'usuario' => $this->perfil->actual(),
            'pais' => $this->paises->obtener($id),
        ], 'layouts/admin'));
    }

    public function actualizar(Request $request, int $id): Response
    {
        $datos = Validator::validar($request->todos(), [...self::REGLAS, 'orden' => 'string|max:5']);
        $this->paises->actualizar($id, $datos, $request->archivo('bandera'), $this->usuarioId());

        return Response::redireccion(route('admin.paises.index'));
    }

    public function eliminar(Request $request, int $id): Response
    {
        $this->paises->eliminar($id);

        return Response::redireccion(route('admin.paises.index'));
    }

    private function usuarioId(): int
    {
        $usuarioId = Session::get('usuario_id');

        return $usuarioId === null ? 0 : (int) $usuarioId;
    }

    private function textoOpcional(mixed $valor): ?string
    {
        return is_string($valor) && trim($valor) !== '' ? trim($valor) : null;
    }
}
