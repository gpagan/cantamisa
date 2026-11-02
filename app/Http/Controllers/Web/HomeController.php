<?php

declare(strict_types=1);

namespace CantaMisa\Http\Controllers\Web;

use CantaMisa\Core\Request;
use CantaMisa\Core\Response;
use CantaMisa\Core\View;
use CantaMisa\Services\ArticuloService;
use CantaMisa\Services\AutorService;
use CantaMisa\Services\CantoService;
use CantaMisa\Services\ConfiguracionInicioService;
use CantaMisa\Services\DocumentoService;
use CantaMisa\Services\EstadisticasService;
use CantaMisa\Services\ListaService;
use CantaMisa\Services\LiturgiaService;

final class HomeController
{
    public function __construct(
        private readonly View $view,
        private readonly EstadisticasService $estadisticas,
        private readonly AutorService $autores,
        private readonly LiturgiaService $liturgia,
        private readonly CantoService $cantos,
        private readonly ListaService $listas,
        private readonly ConfiguracionInicioService $configuracionInicio,
        private readonly ArticuloService $articulos,
        private readonly DocumentoService $documentos,
    ) {
    }

    public function index(Request $request): Response
    {
        $hoy = hoyLocal();
        $fechaDomingo = $this->proximoDomingo($hoy);

        $datos = $this->datosDeMuestra();
        $datos['tiempoActual'] = $this->configuracionInicio->paraLanding();
        $datos['cantosRecientes'] = $this->cantos->recientesParaLanding();
        $datos['entradasBlog'] = $this->entradasBlogParaLanding();
        $datos['documentosIglesia'] = $this->documentosParaLanding();
        $datos['musicos'] = $this->estadisticas->resumenMusicos();
        $datos['autoresDestacados'] = $this->autores->destacados();
        $datos['lecturasHoy'] = [
            'fecha' => $hoy,
            'lecturas' => $this->liturgia->lecturasDelDia($hoy),
        ];
        $datos['domingoQueViene']['fecha'] = $fechaDomingo;
        $datos['domingoQueViene']['lecturas'] = $this->liturgia->lecturasDelDia($fechaDomingo);
        $datos['domingoQueViene']['misaSugerida'] = $this->misaSugeridaParaLanding();

        return Response::html($this->view->render('pages/home', $datos));
    }

    /**
     * La misa que el admin armó en /admin/listas (la próxima programada, o la
     * última si ninguna está por venir). Null cuando todavía no se ha
     * creado ninguna — el landing cae entonces en el estado vacío.
     *
     * @return array{ulid: string, titulo: string, cantos: array<int, array{momento: ?string, titulo: string, autor: ?string}>}|null
     */
    private function misaSugeridaParaLanding(): ?array
    {
        $datos = $this->listas->proximaSugerida();

        if ($datos === null) {
            return null;
        }

        return [
            'ulid' => $datos['lista']['ulid'],
            'titulo' => $datos['lista']['titulo'],
            'cantos' => array_map(
                static fn (array $item): array => [
                    'momento' => $item['momento'],
                    'titulo' => $item['titulo'],
                    'autor' => $item['autor'],
                ],
                $datos['items']
            ),
        ];
    }

    /**
     * Las últimas entradas publicadas en /admin/articulos, para "Del blog".
     *
     * @return array<int, array{titulo: string, categoria: string, fecha: string, slug: string, portada: ?string}>
     */
    private function entradasBlogParaLanding(): array
    {
        return array_map(
            static fn (array $articulo): array => [
                'titulo' => $articulo['titulo'],
                'categoria' => $articulo['categoria'],
                'fecha' => fechaEnEspanol(substr((string) $articulo['publicado_at'], 0, 10), false),
                'slug' => $articulo['slug'],
                'portada' => $articulo['portada'],
            ],
            $this->articulos->listarPublicados(4)
        );
    }

    /**
     * Los últimos documentos cargados en /admin/documentos, para la sección
     * "Documentos de la Iglesia" del inicio.
     *
     * @return array<int, array{titulo: string, fecha: string, resumen: ?string, archivo: string}>
     */
    private function documentosParaLanding(): array
    {
        return array_map(
            static fn (array $documento): array => [
                'titulo' => $documento['titulo'],
                'fecha' => fechaEnEspanol(substr((string) $documento['created_at'], 0, 10), false),
                'resumen' => $documento['descripcion'],
                'archivo' => $documento['archivo'],
            ],
            $this->documentos->listarRecientes(3)
        );
    }

    /**
     * La fecha (Y-m-d) del domingo de "hoy" — si hoy mismo es domingo, es hoy.
     */
    private function proximoDomingo(string $hoy): string
    {
        $fecha = new \DateTimeImmutable($hoy);
        $diasHastaDomingo = (7 - (int) $fecha->format('N')) % 7;

        return $fecha->modify("+{$diasHastaDomingo} days")->format('Y-m-d');
    }

    /**
     * Datos de muestra en memoria — nada de esto se guarda en la base de datos.
     * Sirven solo para revisar el diseño y el comportamiento del landing page
     * antes de conectarlo al calendario litúrgico y al catálogo reales.
     *
     * @return array<string, mixed>
     */
    private function datosDeMuestra(): array
    {
        return [
            'domingoQueViene' => [
                'celebracion' => 'Domingo del Tiempo Ordinario',
                'fecha' => '',
                'ciclo' => 'Ciclo C',
                'color' => 'verde',
                'lecturas' => [],
            ],
            'listasDestacadas' => [
                ['titulo' => 'Misa dominical — Tiempo Ordinario', 'autor' => 'Ministerio Voces del Alba', 'totalCantos' => 9],
                ['titulo' => 'Hora Santa de los jueves', 'autor' => 'Parroquia San José, Tegucigalpa', 'totalCantos' => 6],
                ['titulo' => 'Bodas — repertorio clásico', 'autor' => 'Coro Nueva Alianza', 'totalCantos' => 12],
            ],
            'cursos' => [
                ['titulo' => 'Guitarra litúrgica para principiantes', 'nivel' => 'Nivel inicial', 'duracion' => '6 clases'],
                ['titulo' => 'Dirección de coro parroquial', 'nivel' => 'Nivel intermedio', 'duracion' => '8 clases'],
                ['titulo' => 'El Salmo responsorial: técnica y sentido', 'nivel' => 'Nivel inicial', 'duracion' => '4 clases'],
            ],
        ];
    }
}
