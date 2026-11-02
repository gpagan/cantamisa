<?php

declare(strict_types=1);

namespace CantaMisa\Http\Controllers\Web\Admin;

use CantaMisa\Core\Exceptions\NoEncontradoException;
use CantaMisa\Core\Request;
use CantaMisa\Core\Response;
use CantaMisa\Core\Validator;
use CantaMisa\Core\View;
use CantaMisa\Services\ListaAdminService;
use CantaMisa\Services\LiturgiaService;
use CantaMisa\Services\PerfilService;
use CantaMisa\Support\ChordProSimple;
use CantaMisa\Support\SanitizadorHtml;

final class ListaController
{
    private const REGLAS = [
        'titulo' => 'required|string|max:200',
        'fecha_celebracion' => 'required|string',
    ];

    public function __construct(
        private readonly View $view,
        private readonly ListaAdminService $listas,
        private readonly PerfilService $perfil,
        private readonly LiturgiaService $liturgia,
    ) {
    }

    public function index(Request $request): Response
    {
        return Response::html($this->view->render('pages/admin/listas/index', [
            'usuario' => $this->perfil->actual(),
            'listas' => $this->listas->listarTodas(),
        ], 'layouts/admin'));
    }

    public function crear(Request $request): Response
    {
        return Response::html($this->view->render('pages/admin/listas/formulario', [
            'usuario' => $this->perfil->actual(),
            'lista' => null,
            'cantoIdsSeleccionados' => [],
            'cantosDisponibles' => $this->cantosParaVista(),
        ], 'layouts/admin'));
    }

    public function guardar(Request $request): Response
    {
        $datos = Validator::validar($request->todos(), self::REGLAS);
        $this->listas->crear($datos, $this->cantosDe($request), $this->perfil->actual()->id);

        return Response::redireccion(route('admin.listas.index'));
    }

    public function editar(Request $request, int $id): Response
    {
        $datos = $this->listas->obtener($id);

        return Response::html($this->view->render('pages/admin/listas/formulario', [
            'usuario' => $this->perfil->actual(),
            'lista' => $datos['lista'],
            'cantoIdsSeleccionados' => $datos['cantoIdsSeleccionados'],
            'cantosDisponibles' => $this->cantosParaVista($id),
        ], 'layouts/admin'));
    }

    public function actualizar(Request $request, int $id): Response
    {
        $datos = Validator::validar($request->todos(), self::REGLAS);
        $this->listas->actualizar($id, $datos, $this->cantosDe($request));

        return Response::redireccion(route('admin.listas.index'));
    }

    public function eliminar(Request $request, int $id): Response
    {
        $this->listas->eliminar($id);

        return Response::redireccion(route('admin.listas.index'));
    }

    /**
     * Para el buscador de fecha del formulario: lo mismo que ya muestra
     * /liturgia/{fecha}, pero en JSON y con el texto de cada lectura ya
     * saneado — así el fetch() del navegador no tiene que confiar en nada
     * que no esté pasado por SanitizadorHtml primero.
     */
    public function lecturas(Request $request, string $fecha): Response
    {
        $momento = \DateTimeImmutable::createFromFormat('Y-m-d', $fecha);

        if ($momento === false || $momento->format('Y-m-d') !== $fecha) {
            throw new NoEncontradoException("La fecha «{$fecha}» no es válida.");
        }

        $lecturas = array_map(
            static function (array $lectura): array {
                $lectura['texto'] = $lectura['texto'] !== null && trim($lectura['texto']) !== ''
                    ? SanitizadorHtml::limpiar($lectura['texto'])
                    : null;

                return $lectura;
            },
            $this->liturgia->lecturasDelDia($fecha)
        );

        return Response::json(['lecturas' => $lecturas]);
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
     * cantosDisponibles() trae el ChordPro crudo (dato, no presentación);
     * aquí se convierte a HTML para la vista previa y a texto plano sin
     * acordes para que el buscador también encuentre por letra — igual que
     * CantoController hace con el visor público.
     *
     * @return array<int, array<string, mixed>>
     */
    private function cantosParaVista(int $exceptoListaId = 0): array
    {
        return array_map(
            static function (array $canto): array {
                $contenido = $canto['contenidoChordpro'];
                $canto['letraHtml'] = $contenido !== null ? ChordProSimple::aHtml($contenido) : null;
                $canto['letraPlana'] = $contenido !== null ? ChordProSimple::letraSinAcordes($contenido) : '';
                unset($canto['contenidoChordpro']);

                return $canto;
            },
            $this->listas->cantosDisponibles($exceptoListaId)
        );
    }
}
