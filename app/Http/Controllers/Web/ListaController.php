<?php

declare(strict_types=1);

namespace CantaMisa\Http\Controllers\Web;

use CantaMisa\Core\Request;
use CantaMisa\Core\Response;
use CantaMisa\Core\View;
use CantaMisa\Services\ConfiguracionInicioService;
use CantaMisa\Services\ListaService;
use CantaMisa\Support\ChordProSimple;
use CantaMisa\Support\PdfGenerador;
use CantaMisa\Support\QrGenerador;

final class ListaController
{
    public function __construct(
        private readonly View $view,
        private readonly ListaService $listas,
        private readonly PdfGenerador $pdf,
        private readonly QrGenerador $qr,
        private readonly ConfiguracionInicioService $configuracionInicio,
    ) {
    }

    public function show(Request $request, string $ulid): Response
    {
        $datos = $this->listas->obtenerPorUlid($ulid);
        $urlMisa = rtrim(config('app.url'), '/') . route('listas.show', ['ulid' => $ulid]);

        return Response::html($this->view->render('pages/listas/show', [
            'lista' => $datos['lista'],
            'items' => $this->itemsConLetra($datos['items']),
            'lecturas' => $datos['lecturas'],
            'urlMisa' => $urlMisa,
            'qrMisa' => $this->qr->dataUri($urlMisa, 160),
        ]));
    }

    public function pdf(Request $request, string $ulid): Response
    {
        $datos = $this->listas->obtenerPorUlid($ulid);
        $urlMisa = rtrim(config('app.url'), '/') . route('listas.show', ['ulid' => $ulid]);

        $html = $this->view->render('pdf/lista', [
            'lista' => $datos['lista'],
            'items' => $this->itemsConColumnasPdf($datos['items']),
            'lecturas' => $datos['lecturas'],
            'tiempoActual' => $this->configuracionInicio->paraLanding(),
            'urlMisa' => $urlMisa,
            'qrMisa' => $this->qr->dataUri($urlMisa),
            // Mismo recorte liviano que usa pdf/canto.php — ver el comentario
            // de CantoController::pdf() sobre por qué no el logo original.
            'rutaLogo' => dirname(__DIR__, 4) . '/public/assets/img/brand/logo-cantamisa-pdf.png',
        ], '');

        return new Response($this->pdf->generar($html), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $datos['lista']['ulid'] . '.pdf"',
        ]);
    }

    /**
     * @param array<int, array<string, mixed>> $items
     * @return array<int, array<string, mixed>>
     */
    private function itemsConLetra(array $items): array
    {
        return array_map(
            static function (array $item): array {
                $item['letraHtml'] = $item['contenido_chordpro'] !== null
                    ? ChordProSimple::aHtml($item['contenido_chordpro'])
                    : null;

                return $item;
            },
            $items
        );
    }

    /**
     * Solo para el PDF: el mismo criterio de "una hoja por canto" que ya usa
     * pdf/canto.php (ver el comentario grande al inicio de esa plantilla) —
     * normal a una columna si cabe así; si no, letra más chica sin partir;
     * recién si ni así cabe, dos columnas con esa letra chica, la izquierda
     * llena del todo y el resto a la derecha (no partido a la mitad sin
     * mirar cuánto sobra). Mismos tamaños, mismas fórmulas, mismo colchón:
     * el "ajuste" tiene que verse y comportarse igual en los dos PDF.
     *
     * @param array<int, array<string, mixed>> $items
     * @return array<int, array<string, mixed>>
     */
    private function itemsConColumnasPdf(array $items): array
    {
        return array_map(
            static function (array $item): array {
                $letraHtml = $item['contenido_chordpro'] !== null
                    ? ChordProSimple::aHtml($item['contenido_chordpro'])
                    : null;

                $item['letraHtml'] = $letraHtml;
                $item['modoLetra'] = 'normal';
                $item['columnaIzquierda'] = null;
                $item['columnaDerecha'] = null;

                if ($letraHtml === null) {
                    return $item;
                }

                // ponytail: mismas alturas estimadas a ojo que pdf/canto.php
                // (ver su comentario) adaptadas al encabezado más simple de
                // cada canto DENTRO de la lista (badge de momento + h2 más
                // chico + una sola línea de autor, sin la tabla de créditos
                // con fotos) — si ese encabezado cambia, hay que ajustar
                // estos números a mano, igual que allá.
                $altoDisponiblePx = 1056 - 135 - 55;
                $altoMomentoPx = $item['momento'] !== null ? 26 : 0;
                $altoAutorPx = $item['autor'] !== null ? 23 : 0;
                $altoTonoPx = $item['tono'] !== null ? 34 : 0;
                $margenDeSobraPx = 170;
                $altoParaLetraPx = max(100, $altoDisponiblePx - 24 - $altoMomentoPx - $altoAutorPx - $altoTonoPx - $margenDeSobraPx);

                $capacidadNormal = (int) floor($altoParaLetraPx / (13 * 1.6));
                $capacidadColumna = (int) floor($altoParaLetraPx / (10.5 * 1.45));

                $lineasLetra = explode("\n", $letraHtml);
                $totalLineas = count($lineasLetra);

                $item['modoLetra'] = match (true) {
                    $totalLineas <= $capacidadNormal => 'normal',
                    $totalLineas <= $capacidadColumna => 'chica',
                    default => 'dos-columnas',
                };

                if ($item['modoLetra'] === 'dos-columnas') {
                    $item['columnaIzquierda'] = implode("\n", array_slice($lineasLetra, 0, $capacidadColumna));
                    $item['columnaDerecha'] = implode("\n", array_slice($lineasLetra, $capacidadColumna));
                }

                return $item;
            },
            $items
        );
    }
}
