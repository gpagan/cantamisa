<?php

declare(strict_types=1);

namespace CantaMisa\Http\Controllers\Web\Admin;

use CantaMisa\Core\Request;
use CantaMisa\Core\Response;
use CantaMisa\Core\Validator;
use CantaMisa\Core\View;
use CantaMisa\Services\AcordeAdminService;
use CantaMisa\Services\PerfilService;
use CantaMisa\Support\DiagramaAcorde;

final class AcordeController
{
    private const REGLAS = [
        'nombre_canonico' => 'required|string|max:10',
        'calidad' => 'required|string|max:50',
        'notas' => 'required|string|max:150',
        'formula' => 'required|string|max:50',
        'teoria_musical' => 'string',
        'traste_base' => 'required|string',
        'cuerda_6' => 'string|max:3',
        'cuerda_5' => 'string|max:3',
        'cuerda_4' => 'string|max:3',
        'cuerda_3' => 'string|max:3',
        'cuerda_2' => 'string|max:3',
        'cuerda_1' => 'string|max:3',
    ];

    public function __construct(
        private readonly View $view,
        private readonly AcordeAdminService $acordes,
        private readonly PerfilService $perfil,
    ) {
    }

    public function index(Request $request): Response
    {
        $busqueda = $request->input('q');
        $busqueda = is_string($busqueda) && trim($busqueda) !== '' ? trim($busqueda) : null;

        $acordes = $this->acordes->listarTodos($busqueda);

        $diagramas = [];
        foreach ($acordes as $acorde) {
            $trastes = json_decode((string) $acorde['frets'], true) ?? [];
            $diagramas[$acorde['id']] = DiagramaAcorde::dibujar($acorde['nombre_canonico'], $trastes, (int) $acorde['traste_base']);
        }

        return Response::html($this->view->render('pages/admin/acordes/index', [
            'usuario' => $this->perfil->actual(),
            'acordes' => $acordes,
            'diagramas' => $diagramas,
            'busqueda' => $busqueda,
            'totalGeneral' => $this->acordes->contarTodos(),
        ], 'layouts/admin'));
    }

    public function crear(Request $request): Response
    {
        return Response::html($this->view->render('pages/admin/acordes/formulario', [
            'usuario' => $this->perfil->actual(),
            'acorde' => null,
            'diagrama' => null,
        ], 'layouts/admin'));
    }

    public function guardar(Request $request): Response
    {
        $datos = Validator::validar($request->todos(), self::REGLAS);
        $this->acordes->crear($datos);

        return Response::redireccion(route('admin.acordes.index'));
    }

    public function editar(Request $request, int $id): Response
    {
        $acorde = $this->acordes->obtener($id);

        return Response::html($this->view->render('pages/admin/acordes/formulario', [
            'usuario' => $this->perfil->actual(),
            'acorde' => $acorde,
            'diagrama' => DiagramaAcorde::dibujar($acorde['nombre_canonico'], $acorde['frets'], (int) $acorde['traste_base']),
        ], 'layouts/admin'));
    }

    public function actualizar(Request $request, int $id): Response
    {
        $datos = Validator::validar($request->todos(), self::REGLAS);
        $this->acordes->actualizar($id, $datos);

        return Response::redireccion(route('admin.acordes.index'));
    }

    public function eliminar(Request $request, int $id): Response
    {
        $this->acordes->eliminar($id);

        return Response::redireccion(route('admin.acordes.index'));
    }
}
