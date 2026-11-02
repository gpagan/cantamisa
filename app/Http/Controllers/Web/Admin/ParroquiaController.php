<?php

declare(strict_types=1);

namespace CantaMisa\Http\Controllers\Web\Admin;

use CantaMisa\Core\Request;
use CantaMisa\Core\Response;
use CantaMisa\Core\Session;
use CantaMisa\Core\Validator;
use CantaMisa\Core\View;
use CantaMisa\Repositories\PaisRepository;
use CantaMisa\Services\ParroquiaAdminService;
use CantaMisa\Services\PerfilService;

final class ParroquiaController
{
    private const REGLAS = [
        'nombre' => 'required|string|max:150',
        'diocesis' => 'string|max:150',
        'pais_id' => 'string',
        'direccion' => 'string|max:255',
        'telefono' => 'string|max:50',
        'email' => 'string|max:180',
        'sitio_web' => 'string|max:255',
        'descripcion' => 'string',
        'sacramentos' => 'string',
        'actividades' => 'string',
        'estado' => 'required|in:borrador,publicado',
    ];

    private const REGLAS_HORARIO = [
        'dia_semana' => 'required|string',
        'hora' => 'required|string',
        'tipo' => 'required|string|max:100',
        'notas' => 'string|max:255',
    ];

    public function __construct(
        private readonly View $view,
        private readonly ParroquiaAdminService $parroquias,
        private readonly PaisRepository $paises,
        private readonly PerfilService $perfil,
    ) {
    }

    public function index(Request $request): Response
    {
        $busqueda = $this->texto($request->input('q'));
        $estado = $this->texto($request->input('estado'));

        if ($estado !== null && !in_array($estado, ParroquiaAdminService::ESTADOS, true)) {
            $estado = null;
        }

        return Response::html($this->view->render('pages/admin/parroquias/index', [
            'usuario' => $this->perfil->actual(),
            'parroquias' => $this->parroquias->listarTodos($busqueda, $estado),
            'busqueda' => $busqueda,
            'estado' => $estado,
            'totalGeneral' => $this->parroquias->contarTodos(),
            'resumen' => $this->parroquias->resumen(),
        ], 'layouts/admin'));
    }

    public function crear(Request $request): Response
    {
        return Response::html($this->view->render('pages/admin/parroquias/formulario', [
            'usuario' => $this->perfil->actual(),
            'parroquia' => null,
            'horarios' => [],
            'imagenes' => [],
            'paises' => $this->paises->listarTodos(),
            'estados' => ParroquiaAdminService::ESTADOS,
        ], 'layouts/admin'));
    }

    public function guardar(Request $request): Response
    {
        $datos = Validator::validar($request->todos(), self::REGLAS);
        $id = $this->parroquias->crear($datos, $this->perfil->actual()->id, $request->archivo('portada'));

        Session::flash('exito', 'Parroquia creada.');

        return Response::redireccion(route('admin.parroquias.editar', ['id' => $id]));
    }

    public function editar(Request $request, int $id): Response
    {
        return Response::html($this->view->render('pages/admin/parroquias/formulario', [
            'usuario' => $this->perfil->actual(),
            'parroquia' => $this->parroquias->obtener($id),
            'horarios' => $this->parroquias->listarHorarios($id),
            'imagenes' => $this->parroquias->listarImagenes($id),
            'paises' => $this->paises->listarTodos(),
            'estados' => ParroquiaAdminService::ESTADOS,
        ], 'layouts/admin'));
    }

    public function actualizar(Request $request, int $id): Response
    {
        $datos = Validator::validar($request->todos(), self::REGLAS);
        $this->parroquias->actualizar($id, $datos, $request->archivo('portada'), $this->perfil->actual()->id);

        Session::flash('exito', 'Cambios guardados.');

        return Response::redireccion(route('admin.parroquias.editar', ['id' => $id]));
    }

    public function eliminar(Request $request, int $id): Response
    {
        $this->parroquias->eliminar($id);

        Session::flash('exito', 'Parroquia eliminada.');

        return Response::redireccion(route('admin.parroquias.index'));
    }

    public function guardarHorario(Request $request, int $id): Response
    {
        $datos = Validator::validar($request->todos(), self::REGLAS_HORARIO);
        $this->parroquias->agregarHorario($id, $datos);

        Session::flash('exito', 'Horario agregado.');

        return Response::redireccion(route('admin.parroquias.editar', ['id' => $id]));
    }

    public function eliminarHorario(Request $request, int $id, int $horarioId): Response
    {
        $this->parroquias->eliminarHorario($id, $horarioId);

        Session::flash('exito', 'Horario eliminado.');

        return Response::redireccion(route('admin.parroquias.editar', ['id' => $id]));
    }

    public function guardarImagen(Request $request, int $id): Response
    {
        $this->parroquias->agregarImagen($id, (array) $request->archivo('imagen'), $this->perfil->actual()->id);

        Session::flash('exito', 'Imagen agregada.');

        return Response::redireccion(route('admin.parroquias.editar', ['id' => $id]));
    }

    public function eliminarImagen(Request $request, int $id, int $imagenId): Response
    {
        $this->parroquias->eliminarImagen($id, $imagenId);

        Session::flash('exito', 'Imagen eliminada.');

        return Response::redireccion(route('admin.parroquias.editar', ['id' => $id]));
    }

    private function texto(mixed $valor): ?string
    {
        return is_string($valor) && trim($valor) !== '' ? trim($valor) : null;
    }
}
