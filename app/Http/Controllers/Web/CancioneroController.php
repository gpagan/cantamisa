<?php

declare(strict_types=1);

namespace CantaMisa\Http\Controllers\Web;

use CantaMisa\Core\Request;
use CantaMisa\Core\Response;
use CantaMisa\Core\Session;
use CantaMisa\Core\Validator;
use CantaMisa\Core\View;
use CantaMisa\Services\CancioneroService;
use CantaMisa\Services\PerfilService;
use CantaMisa\Support\ChordProSimple;

final class CancioneroController
{
    private const REGLAS = [
        'titulo' => 'required|string|max:200',
        'descripcion' => 'string|max:2000',
        'fecha_celebracion' => 'required|string',
    ];

    public function __construct(
        private readonly View $view,
        private readonly CancioneroService $cancioneros,
        private readonly PerfilService $perfil,
    ) {
    }

    public function index(Request $request): Response
    {
        return Response::html($this->view->render('pages/cancioneros/index', [
            'cancioneros' => $this->cancioneros->listarDe($this->perfil->actual()->id),
        ]));
    }

    public function crear(Request $request): Response
    {
        return Response::html($this->view->render('pages/cancioneros/formulario', [
            'cancionero' => null,
            'cantoIdsSeleccionados' => [],
            'cantosDisponibles' => $this->cantosParaVista(),
        ]));
    }

    public function guardar(Request $request): Response
    {
        $datos = Validator::validar($request->todos(), self::REGLAS);
        $this->cancioneros->crear($datos, $this->cantosDe($request), $this->perfil->actual()->id);

        Session::flash('exito', 'Cancionero creado.');

        return Response::redireccion(route('cancioneros.index'));
    }

    public function editar(Request $request, int $id): Response
    {
        $datos = $this->cancioneros->obtener($id, $this->perfil->actual()->id);

        return Response::html($this->view->render('pages/cancioneros/formulario', [
            'cancionero' => $datos['lista'],
            'cantoIdsSeleccionados' => $datos['cantoIdsSeleccionados'],
            'cantosDisponibles' => $this->cantosParaVista(),
        ]));
    }

    public function actualizar(Request $request, int $id): Response
    {
        $datos = Validator::validar($request->todos(), self::REGLAS);
        $this->cancioneros->actualizar($id, $datos, $this->cantosDe($request), $this->perfil->actual()->id);

        Session::flash('exito', 'Cambios guardados.');

        return Response::redireccion(route('cancioneros.editar', ['id' => $id]));
    }

    public function eliminar(Request $request, int $id): Response
    {
        $this->cancioneros->eliminar($id, $this->perfil->actual()->id);

        Session::flash('exito', 'Cancionero eliminado.');

        return Response::redireccion(route('cancioneros.index'));
    }

    /**
     * @return array<int, string>
     */
    private function cantosDe(Request $request): array
    {
        $cantos = $request->input('cantos', []);

        return is_array($cantos) ? $cantos : [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function cantosParaVista(): array
    {
        return array_map(
            static function (array $canto): array {
                $contenido = $canto['contenidoChordpro'];
                $canto['letraHtml'] = $contenido !== null ? ChordProSimple::aHtml($contenido) : null;
                $canto['letraPlana'] = $contenido !== null ? ChordProSimple::letraSinAcordes($contenido) : '';
                unset($canto['contenidoChordpro']);

                return $canto;
            },
            $this->cancioneros->cantosDisponibles()
        );
    }
}
