<?php

declare(strict_types=1);

namespace CantaMisa\Http\Controllers\Web\Admin;

use CantaMisa\Core\Request;
use CantaMisa\Core\Response;
use CantaMisa\Core\Session;
use CantaMisa\Core\Validator;
use CantaMisa\Core\View;
use CantaMisa\Repositories\CategoriaBlogRepository;
use CantaMisa\Services\ArticuloAdminService;
use CantaMisa\Services\PerfilService;

final class ArticuloController
{
    private const REGLAS = [
        'titulo' => 'required|string|max:200',
        'categoria_id' => 'required|string',
        'resumen' => 'string|max:300',
        'contenido' => 'string',
        'estado' => 'required|in:borrador,publicado',
    ];

    public function __construct(
        private readonly View $view,
        private readonly ArticuloAdminService $articulos,
        private readonly CategoriaBlogRepository $categorias,
        private readonly PerfilService $perfil,
    ) {
    }

    public function index(Request $request): Response
    {
        $busqueda = $this->texto($request->input('q'));
        $estado = $this->texto($request->input('estado'));

        return Response::html($this->view->render('pages/admin/articulos/index', [
            'usuario' => $this->perfil->actual(),
            'articulos' => $this->articulos->listarTodos($busqueda, $estado),
            'busqueda' => $busqueda,
            'estado' => $estado,
            'estados' => ArticuloAdminService::ESTADOS,
            'totalGeneral' => $this->articulos->contarTodos(),
            'totalPorEstado' => $this->totalesPorEstado(),
        ], 'layouts/admin'));
    }

    public function crear(Request $request): Response
    {
        return Response::html($this->view->render('pages/admin/articulos/formulario', [
            'usuario' => $this->perfil->actual(),
            'articulo' => null,
            'estados' => ArticuloAdminService::ESTADOS,
            'categorias' => $this->categorias->listarTodas(),
        ], 'layouts/admin'));
    }

    public function guardar(Request $request): Response
    {
        $datos = Validator::validar($request->todos(), self::REGLAS);
        $this->articulos->crear($datos, $this->perfil->actual()->id, $request->archivo('portada'));

        Session::flash('exito', 'Artículo creado.');

        return Response::redireccion(route('admin.articulos.index'));
    }

    public function editar(Request $request, int $id): Response
    {
        return Response::html($this->view->render('pages/admin/articulos/formulario', [
            'usuario' => $this->perfil->actual(),
            'articulo' => $this->articulos->obtener($id),
            'estados' => ArticuloAdminService::ESTADOS,
            'categorias' => $this->categorias->listarTodas(),
        ], 'layouts/admin'));
    }

    public function actualizar(Request $request, int $id): Response
    {
        $datos = Validator::validar($request->todos(), self::REGLAS);
        $this->articulos->actualizar($id, $datos, $request->archivo('portada'), $this->perfil->actual()->id);

        Session::flash('exito', 'Cambios guardados.');

        return Response::redireccion(route('admin.articulos.editar', ['id' => $id]));
    }

    public function eliminar(Request $request, int $id): Response
    {
        $this->articulos->eliminar($id);

        Session::flash('exito', 'Artículo eliminado.');

        return Response::redireccion(route('admin.articulos.index'));
    }

    /**
     * Recuento por estado para las cifras de la cabecera del listado.
     *
     * @return array<string, int>
     */
    private function totalesPorEstado(): array
    {
        $totales = [];

        foreach (ArticuloAdminService::ESTADOS as $estado) {
            $totales[$estado] = $this->articulos->contarTodos($estado);
        }

        return $totales;
    }

    private function texto(mixed $valor): ?string
    {
        return is_string($valor) && trim($valor) !== '' ? trim($valor) : null;
    }
}
