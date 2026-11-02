<?php

declare(strict_types=1);

namespace CantaMisa\Http\Controllers\Web\Admin;

use CantaMisa\Core\Request;
use CantaMisa\Core\Response;
use CantaMisa\Core\Session;
use CantaMisa\Core\Validator;
use CantaMisa\Core\View;
use CantaMisa\Services\DocumentoAdminService;
use CantaMisa\Services\PerfilService;

final class DocumentoController
{
    private const REGLAS = [
        'titulo' => 'required|string|max:200',
        'descripcion' => 'string|max:500',
    ];

    public function __construct(
        private readonly View $view,
        private readonly DocumentoAdminService $documentos,
        private readonly PerfilService $perfil,
    ) {
    }

    public function index(Request $request): Response
    {
        $busqueda = $this->texto($request->input('q'));

        return Response::html($this->view->render('pages/admin/documentos/index', [
            'usuario' => $this->perfil->actual(),
            'documentos' => $this->documentos->listarTodos($busqueda),
            'busqueda' => $busqueda,
            'totalGeneral' => $this->documentos->contarTodos(),
            'resumen' => $this->documentos->resumen(),
        ], 'layouts/admin'));
    }

    public function crear(Request $request): Response
    {
        return Response::html($this->view->render('pages/admin/documentos/formulario', [
            'usuario' => $this->perfil->actual(),
            'documento' => null,
        ], 'layouts/admin'));
    }

    public function guardar(Request $request): Response
    {
        $datos = Validator::validar($request->todos(), self::REGLAS);
        $this->documentos->crear($datos, $this->perfil->actual()->id, $request->archivo('archivo'));

        Session::flash('exito', 'Documento cargado.');

        return Response::redireccion(route('admin.documentos.index'));
    }

    public function editar(Request $request, int $id): Response
    {
        return Response::html($this->view->render('pages/admin/documentos/formulario', [
            'usuario' => $this->perfil->actual(),
            'documento' => $this->documentos->obtener($id),
        ], 'layouts/admin'));
    }

    public function actualizar(Request $request, int $id): Response
    {
        $datos = Validator::validar($request->todos(), self::REGLAS);
        $this->documentos->actualizar($id, $datos, $request->archivo('archivo'), $this->perfil->actual()->id);

        Session::flash('exito', 'Cambios guardados.');

        return Response::redireccion(route('admin.documentos.editar', ['id' => $id]));
    }

    public function eliminar(Request $request, int $id): Response
    {
        $this->documentos->eliminar($id);

        Session::flash('exito', 'Documento eliminado.');

        return Response::redireccion(route('admin.documentos.index'));
    }

    private function texto(mixed $valor): ?string
    {
        return is_string($valor) && trim($valor) !== '' ? trim($valor) : null;
    }
}
