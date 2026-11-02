<?php
/**
 * @var array{id: int, ulid: string, titulo: string, descripcion: ?string, tipo: string, fecha_celebracion: string} $lista
 * @var array<int, array{titulo: string, autor: ?string, momento: ?string, tono: ?string, letraHtml: ?string, modoLetra: string, columnaIzquierda: ?string, columnaDerecha: ?string}> $items
 * @var array<int, array{tipo: string, cita: string}> $lecturas
 * @var array{nombre: string, semana: string, color: string} $tiempoActual
 * @var string $urlMisa
 * @var string $qrMisa data URI del QR que apunta a $urlMisa
 * @var string $rutaLogo ruta absoluta en disco (Dompdf no carga imágenes remotas, §1.1 de CLAUDE.md)
 */
// Un cancionero personal no tiene "tiempo litúrgico actual" propio (eso es
// un único valor global que configura el admin para el inicio del sitio,
// §ConfiguracionInicioService) ni lecturas atadas a su fecha con sentido
// de misa — esa portada es solo para las misas sugeridas del admin.
$esMisaSugerida = $lista['tipo'] === 'sugerida';

// Mismos hex que --color-lit-* en resources/css/app.css — el PDF no tiene
// la hoja de estilos del sitio, así que se repiten literales acá.
$coloresLiturgicos = [
    'morado' => '#5B2A86', 'blanco' => '#F5F1E6', 'verde' => '#2F7D32',
    'rojo' => '#B3261E', 'rosa' => '#D77FA1',
];
$colorTiempoHex = $coloresLiturgicos[$tiempoActual['color']] ?? '#6B7280';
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

    h1 { font-size: 22px; color: #0A5078; margin: 0 0 4px; }
    h2 { font-size: 16px; color: #0A5078; margin: 0 0 4px; }
    .fecha-misa { font-size: 13px; color: #6B7280; margin: 0 0 4px; text-transform: capitalize; }
    .descripcion-cancionero { font-size: 12px; color: #22272B; margin: 0 0 14px; }

    .tiempo-badge { display: inline-block; margin-bottom: 18px; padding: 3px 10px 3px 6px; background: #FDF7EA; color: #9A640C; border-radius: 10px; font-size: 10px; font-weight: bold; text-transform: uppercase; }
    .circulo-tiempo { display: inline-block; width: 9px; height: 9px; margin-right: 5px; border-radius: 50%; vertical-align: middle; }

    .lecturas { margin: 0 0 22px; padding: 0; list-style: none; }
    .lecturas li { display: inline-block; margin: 0 14px 6px 0; font-size: 11px; }
    .lecturas .tipo-lectura { color: #9A640C; font-weight: bold; text-transform: uppercase; font-size: 9px; }
    .lecturas .cita-lectura { color: #22272B; }

    h3.titulo-seccion { font-size: 13px; color: #0A5078; margin: 0 0 8px; text-transform: uppercase; letter-spacing: 0.04em; }

    .indice { margin: 0 0 24px; padding: 0; list-style: none; }
    .indice li { padding: 6px 0; border-bottom: 1px solid #E5E7EB; font-size: 12px; }
    .indice .momento { display: inline-block; width: 90px; color: #9A640C; font-weight: bold; font-size: 10px; text-transform: uppercase; }
    .indice .autor-indice { color: #6B7280; }

    /* Cada canto empieza hoja nueva — el modo de letra (normal/chica/dos
       columnas) lo decide ListaController::itemsConColumnasPdf() con el
       mismo criterio que pdf/canto.php (ver el comentario grande de esa
       plantilla): por eso las mismas clases y los mismos tamaños acá. */
    .canto { page-break-before: always; }
    .momento-badge { display: inline-block; margin-bottom: 6px; padding: 2px 9px; background: #EEF5FA; color: #0A5078; border-radius: 10px; font-size: 10px; font-weight: bold; text-transform: uppercase; }
    .autor-canto { font-size: 11px; color: #6B7280; margin: 0 0 10px; }
    .tono { display: inline-block; margin-bottom: 14px; padding: 3px 10px; border: 1px solid #D9921A; color: #9A640C; border-radius: 10px; font-size: 11px; }

    .letra { white-space: pre-wrap; font-family: "DejaVu Sans Mono", monospace; font-size: 13px; line-height: 1.6; }
    .letra.chica, table.dos-columnas .letra { font-size: 10.5px; line-height: 1.45; }
    .acorde { color: #9A640C; font-weight: bold; }
    .sin-letra { font-style: italic; color: #9CA3AF; }

    table.dos-columnas { width: 100%; border-collapse: collapse; }
    table.dos-columnas td { vertical-align: top; width: 50%; }
    table.dos-columnas td.columna-izquierda { border-right: 1px solid #D9921A; padding-right: 12px; }
    table.dos-columnas td.columna-derecha { padding-left: 12px; }
</style>
</head>
<body>
    <div class="encabezado">
        <img class="logo" src="<?= e($rutaLogo) ?>" alt="CantaMisa">
        <div class="qr-caja">
            <img src="<?= e($qrMisa) ?>" alt="Código QR a la misa">
            <span>Escanéalo y ve la misa</span>
        </div>
        <div class="marca">
            <span>Que cada acorde sea oración.</span>
        </div>
    </div>
    <div class="pie">
        CantaMisa.com — <?= e($urlMisa) ?>
    </div>

    <h1><?= e($lista['titulo']) ?></h1>
    <p class="fecha-misa"><?= e(fechaEnEspanol($lista['fecha_celebracion'])) ?></p>
    <?php if (($lista['descripcion'] ?? null) !== null): ?>
        <p class="descripcion-cancionero"><?= e($lista['descripcion']) ?></p>
    <?php endif; ?>

    <?php if ($esMisaSugerida): ?>
        <span class="tiempo-badge">
            <span class="circulo-tiempo" style="background: <?= e($colorTiempoHex) ?>;"></span>
            <?= e($tiempoActual['nombre']) ?><?= $tiempoActual['semana'] !== '' ? ' · ' . e($tiempoActual['semana']) : '' ?>
        </span>

        <?php if ($lecturas !== []): ?>
            <h3 class="titulo-seccion">Lecturas del día</h3>
            <ul class="lecturas">
                <?php foreach ($lecturas as $lectura): ?>
                    <li>
                        <span class="tipo-lectura"><?= e(etiquetaTipoLectura($lectura['tipo'])) ?>:</span>
                        <span class="cita-lectura"><?= e($lectura['cita']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($items === []): ?>
        <p>Esta misa todavía no tiene cantos publicados.</p>
    <?php else: ?>
        <h3 class="titulo-seccion">Cantos</h3>
        <ul class="indice">
            <?php foreach ($items as $item): ?>
                <li>
                    <span class="momento"><?= e($item['momento'] ?? '—') ?></span>
                    <?= e($item['titulo']) ?>
                    <?php if ($item['autor'] !== null): ?>
                        <span class="autor-indice">— <?= e($item['autor']) ?></span>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>

        <?php foreach ($items as $item): ?>
            <div class="canto">
                <?php if ($item['momento'] !== null): ?>
                    <span class="momento-badge"><?= e($item['momento']) ?></span>
                <?php endif; ?>
                <h2><?= e($item['titulo']) ?></h2>
                <?php if ($item['autor'] !== null): ?>
                    <p class="autor-canto"><?= e($item['autor']) ?></p>
                <?php endif; ?>
                <?php if ($item['tono'] !== null): ?>
                    <span class="tono">Tono <?= e($item['tono']) ?></span>
                <?php endif; ?>

                <?php if ($item['letraHtml'] === null): ?>
                    <p class="sin-letra">Este canto todavía no tiene una versión publicada.</p>
                <?php elseif ($item['modoLetra'] === 'dos-columnas'): ?>
                    <table class="dos-columnas" cellspacing="0" cellpadding="0">
                        <tr>
                            <td class="columna-izquierda"><div class="letra"><?= $item['columnaIzquierda'] ?></div></td>
                            <td class="columna-derecha"><div class="letra"><?= $item['columnaDerecha'] ?></div></td>
                        </tr>
                    </table>
                <?php elseif ($item['modoLetra'] === 'chica'): ?>
                    <div class="letra chica"><?= $item['letraHtml'] ?></div>
                <?php else: ?>
                    <div class="letra"><?= $item['letraHtml'] ?></div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
