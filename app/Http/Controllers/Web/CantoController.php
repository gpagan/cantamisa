<?php

declare(strict_types=1);

namespace CantaMisa\Http\Controllers\Web;

use CantaMisa\Core\Request;
use CantaMisa\Core\Response;
use CantaMisa\Core\View;
use CantaMisa\Repositories\AcordeRepository;
use CantaMisa\Repositories\ArchivoRepository;
use CantaMisa\Services\CantoService;
use CantaMisa\Support\ChordProSimple;
use CantaMisa\Support\DiagramaAcorde;
use CantaMisa\Support\PdfGenerador;
use CantaMisa\Support\QrGenerador;

final class CantoController
{
    /** @var array<string, ?string> ulid => data URI, para no reprocesar la misma foto si un autor tiene varios créditos (letra y música, p. ej.) */
    private array $cacheFotosAutores = [];

    public function __construct(
        private readonly View $view,
        private readonly CantoService $cantos,
        private readonly DiagramaAcorde $diagramaAcorde,
        private readonly PdfGenerador $pdf,
        private readonly QrGenerador $qr,
        private readonly ArchivoRepository $archivos,
        private readonly AcordeRepository $acordes,
    ) {
    }

    public function index(Request $request): Response
    {
        // El buscador del header y del hero llegan aquí como ?q=… y los
        // enlaces por momento como ?momento=…; se filtran en la consulta, no
        // en el navegador, para que el resultado sea enlazable y compartible.
        $busqueda = trim((string) $request->input('q', ''));
        $momento = trim((string) $request->input('momento', ''));

        return Response::html($this->view->render('pages/cantos/index', [
            'cantos' => $this->cantos->catalogo(
                $busqueda !== '' ? $busqueda : null,
                $momento !== '' ? $momento : null,
            ),
            'momentos' => $this->cantos->momentosConCantos(),
            'busqueda' => $busqueda,
            'momentoActivo' => $momento,
        ]));
    }

    public function show(Request $request, string $slug): Response
    {
        $datos = $this->cantos->obtenerPorSlug($slug);
        $version = $datos['version'];
        $versionCover = $datos['versionCover'];

        $letraHtml = $version !== null ? ChordProSimple::aHtml($version->contenidoChordpro) : null;
        $letraHtmlCover = $versionCover !== null ? ChordProSimple::aHtml($versionCover->contenidoChordpro) : null;
        $diagramas = $this->diagramasDe($datos['acordes']);
        $diagramasCover = $this->diagramasDe($datos['acordesCover']);

        $medios = ['youtube' => null, 'spotify' => null, 'partitura_pdf' => null];
        foreach ($datos['medios'] as $medio) {
            $medios[$medio['tipo']] = $medio;
        }

        $mediosCover = ['youtube' => null, 'spotify' => null, 'partitura_pdf' => null];
        foreach ($datos['mediosCover'] as $medio) {
            $mediosCover[$medio['tipo']] = $medio;
        }

        return Response::html($this->view->render('pages/cantos/show', [
            'canto' => $datos['canto'],
            'version' => $version,
            'versionCover' => $versionCover,
            'letraHtml' => $letraHtml,
            'letraHtmlCover' => $letraHtmlCover,
            'diagramas' => $diagramas,
            'diagramasCover' => $diagramasCover,
            // El modal de cada acorde (ver modal-acorde-canto.js) quiere la
            // misma ficha completa que /admin/acordes: calidad, notas,
            // fórmula, teoría y digitación por cuerda — no solo el SVG. El
            // catálogo cubre ambas versiones porque el modal es uno solo,
            // compartido entre las dos pestañas.
            'catalogoAcordes' => $this->catalogoAcordesDe($datos['acordes'] + $datos['acordesCover']),
            'medios' => $medios,
            'mediosCover' => $mediosCover,
            'autorPrincipal' => $datos['autorPrincipal'],
            'totalCantosAutor' => $datos['totalCantosAutor'],
        ]));
    }

    public function pdf(Request $request, string $slug): Response
    {
        $datos = $this->cantos->obtenerPorSlug($slug);
        $version = $datos['version'];
        $letraHtml = $version !== null ? ChordProSimple::aHtml($version->contenidoChordpro) : null;
        $urlCanto = rtrim(config('app.url'), '/') . route('cantos.show', ['slug' => $slug]);

        // Una foto y una bandera por crédito (letra, música, arreglo…), no
        // solo del autor principal: un canto puede tener varios autores y
        // cada uno con su propia foto merece salir. Igual que en el visor
        // (show.php), nada de foto/país para uno sin perfil público (p. ej.
        // "Autor anónimo").
        $fotosAutores = [];
        $banderasAutores = [];

        foreach ($datos['canto']->creditos as $indice => $autor) {
            if ($autor->esPublico) {
                $fotosAutores[$indice] = $this->dataUriFotoAutor($autor->foto);
                $banderasAutores[$indice] = $this->rutaBanderaPais($autor->paisIso2);
            }
        }

        $html = $this->view->render('pdf/canto', [
            'canto' => $datos['canto'],
            'version' => $version,
            'letraHtml' => $letraHtml,
            // Color fijo, no "currentColor": el PDF no tiene hoja de estilos
            // de la que heredarlo (ver el comentario en DiagramaAcorde::svg).
            'diagramas' => $this->diagramasDe($datos['acordes'], '#22272B'),
            'urlCanto' => $urlCanto,
            // El original (1254×1254) pesa demasiado para repetirlo en cada
            // página del PDF; esta copia ya viene reescalada con buena
            // calidad a un tamaño que se ve nítido impreso (§ "nueva
            // dependencia": ninguna, es un archivo generado una sola vez).
            'rutaLogo' => dirname(__DIR__, 4) . '/public/assets/img/brand/logo-cantamisa-pdf.png',
            'qrCanto' => $this->qr->dataUri($urlCanto),
            'fotosAutores' => $fotosAutores,
            'banderasAutores' => $banderasAutores,
        ], '');

        return new Response($this->pdf->generar($html), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $slug . '.pdf"',
        ]);
    }

    public function meGusta(Request $request, string $slug): Response
    {
        $this->cantos->darMeGusta($slug);

        // Redirección, no JSON: el botón es un <form> normal — funciona sin
        // JavaScript, y la página recarga con el contador ya actualizado.
        return Response::redireccion(route('cantos.show', ['slug' => $slug]) . '#acciones-canto');
    }

    /**
     * Los diagramas se piden con el acorde del catálogo al que apunta cada
     * nombre de la letra; si no hay ninguno asignado, se busca por el nombre
     * tal cual, como se hacía antes de la selección de acordes. Lo usan tanto
     * el visor como el PDF.
     *
     * @param array<string, int|null> $acordes nombre en la letra => id del catálogo
     * @return array<string, ?string> nombre en la letra => SVG del diagrama
     */
    private function diagramasDe(array $acordes, string $color = 'currentColor'): array
    {
        $diagramas = [];

        foreach ($acordes as $nombreAcorde => $acordeId) {
            $diagramas[$nombreAcorde] = $acordeId !== null
                ? $this->diagramaAcorde->svgPorId($acordeId, $nombreAcorde, $color)
                : $this->diagramaAcorde->svg((string) $nombreAcorde, $color);
        }

        return $diagramas;
    }

    /**
     * Misma resolución que diagramasDe() (por id si el administrador lo dejó
     * marcado, si no por nombre tal cual), pero trae la fila completa del
     * catálogo en vez del SVG — lo que pide el modal del visor: calidad,
     * notas, fórmula, teoría musical y los trastes para la digitación por
     * cuerda.
     *
     * @param array<string, int|null> $acordes nombre en la letra => id del catálogo
     * @return array<string, ?array<string, mixed>> nombre en la letra => fila de `acordes`, o null si no hay match
     */
    private function catalogoAcordesDe(array $acordes): array
    {
        $catalogo = [];

        foreach ($acordes as $nombreAcorde => $acordeId) {
            $catalogo[$nombreAcorde] = $acordeId !== null
                ? $this->acordes->buscarPorId($acordeId)
                : $this->acordes->buscarPorNombre((string) $nombreAcorde);
        }

        return $catalogo;
    }

    /**
     * La foto del autor, recortada a cuadrado y reducida a miniatura, como
     * data URI. Dos razones para no pasar la ruta del archivo tal cual: no
     * carga `/media/{ulid}` por HTTP (§1.1 de CLAUDE.md, `isRemoteEnabled` en
     * false) y, sobre todo, la original (una subida de hasta 800px de ancho,
     * §ANCHO_MAXIMO de SubidaArchivo) pesaría muchísimo más que mostrada a
     * 42px — mismo problema que el logo, resuelto aquí al vuelo porque la
     * foto cambia por autor y no se puede pregenerar una sola vez.
     */
    private function dataUriFotoAutor(?string $ulid): ?string
    {
        if ($ulid === null) {
            return null;
        }

        if (array_key_exists($ulid, $this->cacheFotosAutores)) {
            return $this->cacheFotosAutores[$ulid];
        }

        $archivo = $this->archivos->buscarPorUlid($ulid);

        if ($archivo === null) {
            return $this->cacheFotosAutores[$ulid] = null;
        }

        $ruta = dirname(__DIR__, 4) . '/storage/uploads/' . $archivo['ruta'];

        if (!is_file($ruta)) {
            return $this->cacheFotosAutores[$ulid] = null;
        }

        $original = match ($archivo['mime']) {
            'image/jpeg' => @imagecreatefromjpeg($ruta),
            'image/png' => @imagecreatefrompng($ruta),
            'image/webp' => @imagecreatefromwebp($ruta),
            default => false,
        };

        if ($original === false) {
            return $this->cacheFotosAutores[$ulid] = null;
        }

        $lado = min(imagesx($original), imagesy($original));
        $recorteX = (int) ((imagesx($original) - $lado) / 2);
        $recorteY = (int) ((imagesy($original) - $lado) / 2);

        $tamano = 120; // ~3x de los 42px a los que se muestra en el PDF
        $miniatura = imagecreatetruecolor($tamano, $tamano);
        imagecopyresampled($miniatura, $original, 0, 0, $recorteX, $recorteY, $tamano, $tamano, $lado, $lado);
        imagedestroy($original);

        ob_start();
        imagepng($miniatura, null, 6);
        $bytes = (string) ob_get_clean();
        imagedestroy($miniatura);

        return $this->cacheFotosAutores[$ulid] = 'data:image/png;base64,' . base64_encode($bytes);
    }

    /**
     * Mismo criterio que url_bandera_pais() pero a ruta de archivo: las
     * banderas de los países sin una subida propia viven como SVG estático en
     * public/assets/img/banderas/{iso2}.svg.
     */
    private function rutaBanderaPais(?string $iso2): ?string
    {
        $codigo = strtolower(trim((string) $iso2));

        if (preg_match('/^[a-z]{2}$/', $codigo) !== 1) {
            return null;
        }

        $ruta = dirname(__DIR__, 4) . '/public/assets/img/banderas/' . $codigo . '.svg';

        return is_file($ruta) ? $ruta : null;
    }
}
