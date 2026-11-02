<?php
/**
 * @var \CantaMisa\Models\Canto $canto
 * @var ?\CantaMisa\Models\CantoVersion $version
 * @var ?string $letraHtml
 * @var array<string, ?string> $diagramas nombre del acorde => SVG del diagrama (o null si no hay digitación)
 * @var string $urlCanto
 * @var string $rutaLogo ruta absoluta en disco (Dompdf no carga imágenes remotas, §1.1 de CLAUDE.md)
 * @var string $qrCanto data URI del QR que apunta a $urlCanto
 * @var array<int, ?string> $fotosAutores índice en $canto->creditos => data URI (PNG, ya recortada a
 *      cuadrado) o null; sin entrada para un autor sin perfil público (p. ej. "Autor anónimo")
 * @var array<int, ?string> $banderasAutores índice en $canto->creditos => ruta absoluta en disco del SVG
 *      de la bandera, o null
 */

$etiquetasRol = [
    'letra' => 'Letra',
    'musica' => 'Música',
    'arreglo' => 'Arreglo',
    'traduccion' => 'Traducción',
    'adaptacion' => 'Adaptación',
];

// La hoja entera (letra + acordes) tiene que caber en la primera página. Sin
// un motor de paginado que mida el alto real del texto, se calcula a ojo
// cuántas líneas caben del título al margen inferior, en una columna y en
// dos, y se usa el modo más angosto que de verdad hace falta:
//  1. una columna a tamaño normal, si cabe así;
//  2. si no, una columna a tamaño más chico (a lo ancho completo, sin
//     partir nada) — cuando TODO cabe igual con esa letra más chica, para
//     no abrir dos columnas con la derecha vacía;
//  3. recién si ni así cabe, dos columnas con esa misma letra chica: la
//     izquierda se llena del todo y lo que sobra pasa a la derecha, no una
//     letra partida a la mitad sin mirar cuánto espacio sobra (que es lo
//     que dejaba las dos columnas a medio llenar con media página en blanco
//     debajo).
// La letra chica hace falta para dos columnas porque a tamaño normal una
// línea larga ("Hoy venimos a escuchar, a cantar y a perdonar") no entra en
// la mitad del ancho de la página y se parte en dos renglones, descuadrando
// la cuenta de líneas por columna — y de paso sirve para el paso 2.
// ponytail: alturas estimadas a partir del CSS de abajo (con margen de
// sobra para no desbordar), no una medida real del render — si cambia el
// tamaño de letra, el espaciado o cuánto ocupan los créditos, hay que
// ajustar estos números a mano. Y si ni siquiera dos columnas alcanzan (una
// canción larguísima), el sobrante desborda a una página 3 en vez de
// encogerse más.
$altoDisponiblePx = 1056 - 135 - 55; // carta (792pt a 96dpi) menos el margen del @page
$altoCreditosPx = $canto->creditos !== [] ? count($canto->creditos) * 40 + 14 : 0;
$altoTonoPx = $version?->tono !== null ? 34 : 0;
$margenDeSobraPx = 170; // colchón por lo que esta estimación no puede ver (métrica real de la fuente, redondeos)
$altoParaLetraPx = max(100, $altoDisponiblePx - 40 - $altoCreditosPx - $altoTonoPx - $margenDeSobraPx);

$capacidadNormal = (int) floor($altoParaLetraPx / (13 * 1.6));
$capacidadColumna = (int) floor($altoParaLetraPx / (10.5 * 1.45));

$lineasLetra = $letraHtml !== null ? explode("\n", $letraHtml) : [];
$totalLineas = count($lineasLetra);

$modoLetra = match (true) {
    $totalLineas <= $capacidadNormal => 'normal',
    $totalLineas <= $capacidadColumna => 'chica',
    default => 'dos-columnas',
};

if ($modoLetra === 'dos-columnas') {
    $columnaIzquierda = implode("\n", array_slice($lineasLetra, 0, $capacidadColumna));
    $columnaDerecha = implode("\n", array_slice($lineasLetra, $capacidadColumna));
}
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 135px 50px 55px 50px; }
    body { font-family: "DejaVu Sans", sans-serif; color: #22272B; font-size: 12px; }

    .encabezado { position: fixed; top: -115px; left: 0; right: 0; height: 94px; padding-bottom: 8px; border-bottom: 1px solid #E5E7EB; }
    .encabezado .logo { float: left; height: 70px; width: 70px; }
    .encabezado .marca { margin-left: 80px; margin-right: 92px; padding-top: 30px; }
    .encabezado .marca span { font-size: 11px; color: #9A640C; font-style: italic; }
    .encabezado .qr-caja { float: right; width: 84px; text-align: center; }
    .encabezado .qr-caja img { width: 76px; height: 76px; }
    .encabezado .qr-caja span { display: block; margin-top: 1px; font-size: 7px; line-height: 1.1; color: #6B7280; }

    .pie { position: fixed; bottom: -38px; left: 0; right: 0; height: 24px; padding-top: 6px; border-top: 1px solid #E5E7EB; font-size: 9px; color: #6B7280; text-align: center; }

    h1 { font-size: 20px; color: #0A5078; margin: 0 0 4px; }
    .creditos { font-size: 11px; color: #6B7280; margin: 0 0 14px; }
    .tono { display: inline-block; margin-bottom: 14px; padding: 3px 10px; border: 1px solid #D9921A; color: #9A640C; border-radius: 10px; font-size: 11px; }

    .letra { white-space: pre-wrap; font-family: "DejaVu Sans Mono", monospace; font-size: 13px; line-height: 1.6; }
    .letra.chica, table.dos-columnas .letra { font-size: 10.5px; line-height: 1.45; }
    .acorde { color: #9A640C; font-weight: bold; }

    table.dos-columnas { width: 100%; border-collapse: collapse; }
    table.dos-columnas td { vertical-align: top; width: 50%; }
    table.dos-columnas td.columna-izquierda { border-right: 1px solid #D9921A; padding-right: 12px; }
    table.dos-columnas td.columna-derecha { padding-left: 12px; }

    .pagina-acordes { page-break-before: always; }
    .pagina-acordes h2 { font-size: 15px; color: #0A5078; margin: 0 0 14px; }
    .diagramas { width: 100%; }
    .diagramas td { width: 20%; text-align: center; padding: 8px 4px; vertical-align: top; }
    .diagrama-caja { display: inline-block; width: 90px; height: 100px; color: #22272B; }
    .diagrama-nombre { display: block; margin-top: 2px; font-family: "DejaVu Sans Mono", monospace; font-weight: bold; color: #9A640C; font-size: 12px; }
    .diagrama-sin-digitacion { display: inline-block; width: 90px; height: 100px; line-height: 100px; color: #9CA3AF; }

    table.autores-pdf { margin-bottom: 14px; border-collapse: collapse; }
    table.autores-pdf td { vertical-align: middle; padding-bottom: 6px; }
    table.autores-pdf .autor-foto-celda { width: 46px; }
    table.autores-pdf .autor-foto { width: 36px; height: 36px; border: 1px solid #E5E7EB; border-radius: 50%; }
    table.autores-pdf .autor-nombre { font-size: 11px; font-weight: bold; color: #22272B; }
    table.autores-pdf .autor-rol { font-size: 9px; color: #9A640C; }
    table.autores-pdf .autor-pais { display: block; margin-top: 1px; font-size: 9.5px; color: #6B7280; }
    table.autores-pdf .autor-bandera { width: 14px; height: 9px; vertical-align: middle; margin-right: 4px; }
</style>
</head>
<body>
    <div class="encabezado">
        <img class="logo" src="<?= e($rutaLogo) ?>" alt="CantaMisa">
        <div class="qr-caja">
            <img src="<?= e($qrCanto) ?>" alt="Código QR al canto">
            <span>Escanéalo y ve el canto</span>
        </div>
        <div class="marca">
            <span>Que cada acorde sea oración.</span>
        </div>
    </div>
    <div class="pie">
        CantaMisa.com — <?= e($urlCanto) ?>
    </div>

    <h1><?= e($canto->titulo) ?></h1>

    <?php if ($canto->creditos !== []): ?>
        <table class="autores-pdf" cellspacing="0" cellpadding="0">
            <?php foreach ($canto->creditos as $indice => $autor): ?>
                <tr>
                    <?php if (($fotosAutores[$indice] ?? null) !== null): ?>
                        <td class="autor-foto-celda"><img class="autor-foto" src="<?= e($fotosAutores[$indice]) ?>" alt="<?= e($autor->nombre) ?>"></td>
                    <?php endif; ?>
                    <td>
                        <span class="autor-nombre"><?= e($autor->nombre) ?></span>
                        <?php if ($autor->rol !== null): ?>
                            <span class="autor-rol">· <?= e($etiquetasRol[$autor->rol] ?? ucfirst($autor->rol)) ?></span>
                        <?php endif; ?>
                        <?php if ($autor->esPublico && $autor->paisNombre !== null): ?>
                            <span class="autor-pais">
                                <?php if (($banderasAutores[$indice] ?? null) !== null): ?>
                                    <img class="autor-bandera" src="<?= e($banderasAutores[$indice]) ?>" alt="Bandera de <?= e($autor->paisNombre) ?>">
                                <?php endif; ?>
                                <?= e($autor->paisNombre) ?>
                            </span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>

    <?php if ($version?->tono !== null): ?>
        <span class="tono">Tono <?= e($version->tono) ?></span>
    <?php endif; ?>

    <?php if ($letraHtml === null): ?>
        <p>Este canto todavía no tiene una versión publicada.</p>
    <?php elseif ($modoLetra === 'dos-columnas'): ?>
        <table class="dos-columnas" cellspacing="0" cellpadding="0">
            <tr>
                <td class="columna-izquierda"><div class="letra"><?= $columnaIzquierda ?></div></td>
                <td class="columna-derecha"><div class="letra"><?= $columnaDerecha ?></div></td>
            </tr>
        </table>
    <?php elseif ($modoLetra === 'chica'): ?>
        <div class="letra chica"><?= $letraHtml ?></div>
    <?php else: ?>
        <div class="letra"><?= $letraHtml ?></div>
    <?php endif; ?>

    <?php if ($diagramas !== []): ?>
        <?php $porFila = 5; ?>
        <div class="pagina-acordes">
            <h2>Acordes de «<?= e($canto->titulo) ?>»</h2>
            <table class="diagramas" cellspacing="0" cellpadding="0">
                <?php foreach (array_chunk(array_keys($diagramas), $porFila) as $fila): ?>
                    <tr>
                        <?php foreach ($fila as $nombreAcorde): ?>
                            <td>
                                <?php if ($diagramas[$nombreAcorde] !== null): ?>
                                    <?php
                                    // Dompdf no pinta un <svg> puesto directamente en el HTML —
                                    // solo sabe dibujar SVG cuando llega como el recurso de una
                                    // <img>, así que aquí se envuelve en un data URI en vez de
                                    // imprimirlo tal cual (que es lo que sí funciona en el visor,
                                    // un navegador real).
                                    $dataUriAcorde = 'data:image/svg+xml;base64,' . base64_encode($diagramas[$nombreAcorde]);
                                    ?>
                                    <img class="diagrama-caja" src="<?= e($dataUriAcorde) ?>" width="90" height="100" alt="Diagrama del acorde <?= e($nombreAcorde) ?>">
                                <?php else: ?>
                                    <span class="diagrama-sin-digitacion">—</span>
                                <?php endif; ?>
                                <span class="diagrama-nombre"><?= e($nombreAcorde) ?></span>
                            </td>
                        <?php endforeach; ?>
                        <?php for ($i = count($fila); $i < $porFila; $i++): ?>
                            <td></td>
                        <?php endfor; ?>
                    </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</body>
</html>
