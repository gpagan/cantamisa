<?php
/**
 * Formulario de alta y edición de cantos con el modelo "editor con ficha en
 * vivo": una sola hoja continua con pasos numerados a la izquierda, el panel
 * de vista previa (hero marino + letra, como la ficha pública) pegado a la
 * derecha y un muelle flotante abajo con el estado y las acciones, siempre al
 * alcance. Sin JavaScript la ficha muestra los valores guardados y el
 * formulario se guarda igual (mejora progresiva, §12.3).
 *
 * @var array<string, mixed> $canto  vacío cuando es "nuevo canto"
 * @var array<string, mixed>|null $version
 * @var array<string, mixed>|null $versionCover
 * @var array<string, mixed> $viejo  lo que se mandó y no pasó la validación
 * @var string $letra
 * @var string $letraCover
 * @var array<int, array{nombre: string, acordeId: int|null, diagrama: ?string}> $acordesFormulario
 * @var array<int, array{nombre: string, acordeId: int|null, diagrama: ?string}> $acordesFormularioCover
 * @var array<int, array{id: int, nombre: string, calidad: string}> $catalogoAcordes
 * @var array<int, array{autor_id: int, rol: string}> $creditosSeleccionados
 * @var array<int, int> $momentosSeleccionados
 * @var array<int, int> $tiemposSeleccionados
 * @var array<int, string> $tagsSeleccionados
 * @var array<int, string> $tagsDisponibles
 * @var array<int, array<string, mixed>> $autores
 * @var array<int, array<string, mixed>> $momentos
 * @var array<int, array<string, mixed>> $tiempos
 * @var array<int, string> $tonos
 * @var array<int, string> $roles
 * @var array<int, string> $estados
 */
use CantaMisa\Support\ChordProSimple;

$esEdicion = ($canto['id'] ?? null) !== null;

/**
 * Lo que se muestra en un campo: primero lo que el administrador acaba de
 * escribir (aunque no haya pasado la validación), después lo guardado y, si no
 * hay de ninguna de las dos, el valor por defecto. Se usa `array_key_exists` y
 * no `??` para que un campo que el administrador vació a propósito se quede
 * vacío en vez de resucitar el valor viejo.
 */
$valor = static function (string $campo, mixed $porDefecto = null) use ($canto, $viejo): mixed {
    if (array_key_exists($campo, $viejo)) {
        return $viejo[$campo];
    }

    return $canto[$campo] ?? $porDefecto;
};
$etiquetasEstado = [
    'borrador' => 'Borrador',
    'en_revision' => 'En revisión',
    'publicado' => 'Publicado',
    'archivado' => 'Archivado',
];
$coloresEstado = [
    'publicado' => 'bg-lit-verde/15 text-lit-verde dark:bg-lit-verde/20 dark:text-[#8FD08F]',
    'borrador' => 'bg-piedra-200 text-carbon/70 dark:bg-white/10 dark:text-marfil/70',
    'en_revision' => 'bg-oro-100 text-oro-700 dark:bg-oro-500/20 dark:text-oro-300',
    'archivado' => 'bg-lit-rojo/10 text-lit-rojo dark:bg-lit-rojo/20 dark:text-[#F09A94]',
];
// El hero de la ficha en vivo es siempre marino-900 (como la ficha pública),
// así que su distintivo de estado usa las variantes claras sobre oscuro —
// las mismas cadenas literales que intercambia ficha-en-vivo.js.
$coloresEstadoViva = [
    'borrador' => 'bg-white/10 text-marfil/70',
    'en_revision' => 'bg-oro-500/20 text-oro-300',
    'publicado' => 'bg-lit-verde/25 text-[#8FD08F]',
    'archivado' => 'bg-lit-rojo/25 text-[#F09A94]',
];
$etiquetasRol = [
    'letra' => 'Letra',
    'musica' => 'Música',
    'letra_musica' => 'Letra y Música',
    'arreglo' => 'Arreglo',
    'traduccion' => 'Traducción',
    'adaptacion' => 'Adaptación',
];
$clasesCampo = 'w-full rounded-lg border border-piedra-200 bg-white px-3.5 py-2.5 text-carbon focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil';
$clasesEtiqueta = 'mb-1 block text-sm font-semibold text-carbon dark:text-marfil';
$clasesAyuda = 'mt-1 text-xs text-piedra-500 dark:text-marfil/50';
// La letra es la protagonista (§4.1): campo alto, monoespaciado y con el
// mismo anillo de foco que el resto.
$clasesLetra = 'w-full rounded-xl border border-piedra-200 bg-white px-4 py-3.5 font-mono text-sm leading-relaxed text-carbon focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil';
$clasesHoja = 'overflow-hidden rounded-2xl border border-piedra-200 bg-white dark:border-white/10 dark:bg-white/[0.03]';
$clasesPaso = 'border-b border-piedra-200 px-5 py-6 last:border-b-0 dark:border-white/10 md:px-7';

// Estos campos viven en la versión y en los medios, no en la fila del canto,
// así que su valor guardado se lee de ahí y luego se le da prioridad a lo que
// el administrador acaba de escribir.
$tonoActual = (string) $valor('tono', $version['tono'] ?? '');
$youtubeActual = (string) $valor('youtube', $canto['medios']['youtube'] ?? '');
$spotifyActual = (string) $valor('spotify', $canto['medios']['spotify'] ?? '');
$formatoActual = (string) $valor('formato', 'auto');

// Lo mismo, para la versión cover — opcional, así que todo arranca vacío si
// el canto todavía no tiene una.
$tonoCoverActual = (string) $valor('cover_tono', $versionCover['tono'] ?? '');
$youtubeCoverActual = (string) $valor('cover_youtube', $canto['medios_cover']['youtube'] ?? '');
$spotifyCoverActual = (string) $valor('cover_spotify', $canto['medios_cover']['spotify'] ?? '');
$formatoCoverActual = (string) $valor('cover_formato', 'auto');
$partituraActual = $canto['medios']['partitura_pdf'] ?? null;

/* --------- valores iniciales de la ficha en viva (panel derecho) --------- */

$tituloActual = trim((string) $valor('titulo', ''));
$estadoActual = (string) $valor('estado', 'borrador');

$autoresPorId = [];
foreach ($autores as $autor) {
    $autoresPorId[(int) $autor['id']] = (string) $autor['nombre'];
}
$partesAutores = [];
foreach ($creditosSeleccionados as $credito) {
    $nombreAutor = $autoresPorId[(int) $credito['autor_id']] ?? null;

    if ($nombreAutor === null) {
        continue;
    }

    $rolEtiqueta = $etiquetasRol[$credito['rol']] ?? (string) $credito['rol'];
    $partesAutores[] = $nombreAutor . ' · ' . mb_strtolower($rolEtiqueta, 'UTF-8');
}
$autoresViva = $partesAutores !== [] ? implode(', ', $partesAutores) : 'Autor anónimo';

$momentosPorId = [];
foreach ($momentos as $momento) {
    $momentosPorId[(int) $momento['id']] = (string) $momento['nombre'];
}
$tiemposPorId = [];
foreach ($tiempos as $tiempo) {
    $tiemposPorId[(int) $tiempo['id']] = (string) $tiempo['nombre'];
}
$chipsMomentos = array_values(array_filter(array_map(
    static fn (int $id): ?string => $momentosPorId[$id] ?? null,
    $momentosSeleccionados
)));
$chipsTiempos = array_values(array_filter(array_map(
    static fn (int $id): ?string => $tiemposPorId[$id] ?? null,
    $tiemposSeleccionados
)));
$hayChips = $chipsMomentos !== [] || $chipsTiempos !== [] || $tagsSeleccionados !== [];

/**
 * Cabecera de paso: número dorado con la fuente de acordes (como un cifrado),
 * título Montserrat y ayuda. El distintivo opcional va a la derecha.
 */
$encabezadoPaso = static function (int $numero, string $titulo, string $ayuda, ?string $distintivo = null, string $clasesDistintivo = 'bg-piedra-100 text-carbon/60 dark:bg-white/5 dark:text-marfil/50'): void { ?>
    <div class="mb-5 flex items-start gap-3.5">
        <span aria-hidden="true" class="flex size-9 shrink-0 items-center justify-center rounded-full border-2 border-oro-500/50 font-acorde text-sm font-bold text-oro-700 dark:border-oro-300/40 dark:text-oro-300"><?= $numero ?></span>
        <div class="min-w-0 pt-0.5">
            <h2 class="font-display text-base font-bold text-marino-700 dark:text-marfil"><?= e($titulo) ?></h2>
            <p class="mt-0.5 text-sm text-carbon/70 dark:text-marfil/60"><?= e($ayuda) ?></p>
        </div>
        <?php if ($distintivo !== null): ?>
            <span class="ml-auto mt-0.5 shrink-0 rounded-full px-3 py-1 text-xs font-semibold <?= e($clasesDistintivo) ?>"><?= e($distintivo) ?></span>
        <?php endif; ?>
    </div>
<?php };

/**
 * Los campos de una versión (tono, formato, letra y enlaces) son idénticos en
 * la original y en la cover: se dibujan desde aquí para que el markup sea el
 * mismo salvo por los nombres de campo.
 *
 * @param array{nombreTono: string, idTono: string, tonoActual: string, nombreFormato: string, idFormato: string, formatoActual: string, nombreLetra: string, idLetra: string, letra: string, requiereLetra: bool, claveLetra: string, placeholderLetra: string, nombreYoutube: string, idYoutube: string, youtube: string, nombreSpotify: string, idSpotify: string, spotify: string} $v
 */
$camposVersion = static function (array $v) use ($clasesCampo, $clasesEtiqueta, $clasesAyuda, $clasesLetra, $tonos): void { ?>
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="<?= e($v['idTono']) ?>" class="<?= e($clasesEtiqueta) ?>">Tonalidad</label>
            <select id="<?= e($v['idTono']) ?>" name="<?= e($v['nombreTono']) ?>" class="<?= e($clasesCampo) ?>">
                <option value="">Sin definir</option>
                <?php foreach ($tonos as $tono): ?>
                    <option value="<?= e($tono) ?>" <?= $v['tonoActual'] === $tono ? 'selected' : '' ?>><?= e($tono) ?></option>
                <?php endforeach; ?>
                <?php if ($v['tonoActual'] !== '' && !in_array($v['tonoActual'], $tonos, true)): ?>
                    <?php /* Un canto importado puede venir en "Em" o "F#m7": se
                             ofrece su tonalidad para no perderla al guardar. */ ?>
                    <option value="<?= e($v['tonoActual']) ?>" selected><?= e($v['tonoActual']) ?></option>
                <?php endif; ?>
            </select>
        </div>
        <div>
            <label for="<?= e($v['idFormato']) ?>" class="<?= e($clasesEtiqueta) ?>">Cómo viene el texto que vas a pegar</label>
            <select id="<?= e($v['idFormato']) ?>" name="<?= e($v['nombreFormato']) ?>" class="<?= e($clasesCampo) ?>">
                <option value="auto" <?= $v['formatoActual'] === 'auto' ? 'selected' : '' ?>>Detectar automáticamente (recomendado)</option>
                <option value="chordpro" <?= $v['formatoActual'] === 'chordpro' ? 'selected' : '' ?>>Ya está en ChordPro con [corchetes]</option>
                <option value="encima" <?= $v['formatoActual'] === 'encima' ? 'selected' : '' ?>>Acordes encima de la letra</option>
            </select>
        </div>
    </div>

    <div class="mt-4">
        <div class="mb-1.5 flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
            <label for="<?= e($v['idLetra']) ?>" class="<?= e($clasesEtiqueta) ?> mb-0">Letra y acordes <span class="font-normal text-piedra-500 dark:text-marfil/50">(ChordPro)</span></label>
            <span class="hidden text-xs text-piedra-500 sm:inline dark:text-marfil/50">Cada acorde entre corchetes: <code class="font-mono">[G]Señor</code></span>
        </div>
        <textarea id="<?= e($v['idLetra']) ?>" name="<?= e($v['nombreLetra']) ?>" rows="16" spellcheck="false"
                  data-campo-letra="<?= e($v['claveLetra']) ?>" <?= $v['requiereLetra'] ? 'required' : '' ?>
                  placeholder="<?= e($v['placeholderLetra']) ?>"
                  class="<?= e($clasesLetra) ?>"><?= e($v['letra']) ?></textarea>
        <p class="<?= e($clasesAyuda) ?>">
            Con «acordes encima» el servidor convierte las columnas de acordes a corchetes al guardar.
        </p>
    </div>

    <div class="mt-4 grid gap-4 sm:grid-cols-2">
        <div>
            <label for="<?= e($v['idYoutube']) ?>" class="<?= e($clasesEtiqueta) ?>">YouTube</label>
            <div class="relative">
                <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2"><?= icon('youtube', 'size-4 text-youtube') ?></span>
                <input type="url" id="<?= e($v['idYoutube']) ?>" name="<?= e($v['nombreYoutube']) ?>" maxlength="255" value="<?= e($v['youtube']) ?>"
                       placeholder="youtube.com/watch?v=…"
                       class="<?= e($clasesCampo) ?> pl-10">
            </div>
        </div>
        <div>
            <label for="<?= e($v['idSpotify']) ?>" class="<?= e($clasesEtiqueta) ?>">Spotify</label>
            <div class="relative">
                <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2"><?= icon('spotify', 'size-4 text-spotify') ?></span>
                <input type="url" id="<?= e($v['idSpotify']) ?>" name="<?= e($v['nombreSpotify']) ?>" maxlength="255" value="<?= e($v['spotify']) ?>"
                       placeholder="open.spotify.com/track/…"
                       class="<?= e($clasesCampo) ?> pl-10">
            </div>
        </div>
    </div>
    <p class="<?= e($clasesAyuda) ?>">
        Opcional. Pega el enlace completo; el reproductor no se inserta hasta que el visitante toca «Reproducir».
    </p>
<?php };
?>

<!-- Cabecera de página -->
<div class="mx-auto max-w-6xl">
    <nav aria-label="Miga de pan" class="mb-4 flex flex-wrap items-center gap-1.5 text-xs text-piedra-500 dark:text-marfil/50">
        <a href="<?= e(route('admin.cantos.index')) ?>" class="font-semibold hover:text-marino-600 dark:hover:text-oro-300">Cantos</a>
        <?= icon('chevron-derecha', 'size-3 shrink-0 opacity-60') ?>
        <span class="font-semibold text-marino-600 dark:text-oro-300" aria-current="page"><?= $esEdicion ? 'Editar canto' : 'Nuevo canto' ?></span>
    </nav>

    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="font-display text-2xl font-bold text-marino-700 dark:text-marfil">
                    <?= $esEdicion ? 'Editar canto' : 'Nuevo canto' ?>
                </h1>
                <?php if ($esEdicion): ?>
                    <span class="rounded-full px-3 py-1 text-xs font-semibold <?= e($coloresEstado[$estadoActual] ?? $coloresEstado['borrador']) ?>">
                        <?= e($etiquetasEstado[$estadoActual] ?? $estadoActual) ?>
                    </span>
                <?php endif; ?>
            </div>
            <p class="mt-1.5 max-w-2xl text-sm text-carbon/70 dark:text-marfil/70">
                Recorre los pasos: la ficha de la derecha se va pintando como se verá el canto en el sitio.
            </p>
        </div>
        <?php if ($esEdicion && $canto['estado'] === 'publicado'): ?>
            <a href="<?= e(route('cantos.show', ['slug' => $canto['slug']])) ?>"
               class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-piedra-200 px-4 py-2 text-sm font-semibold text-marino-600 hover:bg-carbon/5 dark:border-white/15 dark:text-oro-300 dark:hover:bg-white/5">
                <?= icon('enlace', 'size-4') ?>
                Ver en el sitio
            </a>
        <?php endif; ?>
    </div>
</div>

<form action="<?= e($esEdicion ? route('admin.cantos.actualizar', ['id' => $canto['id']]) : route('admin.cantos.guardar')) ?>"
      method="post" enctype="multipart/form-data"
      class="mx-auto mt-8 max-w-6xl"
      data-modulo="canto-editor"
      data-catalogo-acordes="<?= e((string) json_encode($catalogoAcordes, JSON_UNESCAPED_UNICODE)) ?>">
    <?= csrf_field() ?>
    <?php if ($esEdicion): ?>
        <input type="hidden" name="_method" value="PUT">
    <?php endif; ?>

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_23rem]">
        <!-- Hoja de pasos -->
        <div class="min-w-0">
            <div class="<?= e($clasesHoja) ?>">

                <!-- Paso 1 — Identidad -->
                <fieldset class="<?= e($clasesPaso) ?>">
                    <legend class="sr-only">Identidad</legend>
                    <?php $encabezadoPaso(1, 'Identidad', 'El título tal como aparece en el catálogo y en el visor.'); ?>

                    <label for="titulo" class="<?= e($clasesEtiqueta) ?>">Título</label>
                    <input type="text" id="titulo" name="titulo" required maxlength="200" value="<?= e((string) $valor('titulo', '')) ?>"
                           placeholder="Ej: Pescador de hombres"
                           class="w-full rounded-xl border border-piedra-200 bg-white px-4 py-3 font-display text-lg font-bold text-marino-700 placeholder:font-sans placeholder:text-base placeholder:font-normal placeholder:text-piedra-400 focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil dark:placeholder:text-marfil/40">
                    <?php if ($esEdicion && !empty($canto['slug'])): ?>
                        <p class="<?= e($clasesAyuda) ?>">Dirección pública: <span class="font-mono">/cantos/<?= e((string) $canto['slug']) ?></span></p>
                    <?php endif; ?>
                </fieldset>

                <!-- Paso 2 — Autores -->
                <fieldset class="<?= e($clasesPaso) ?>">
                    <legend class="sr-only">Autores y coautores</legend>
                    <?php $encabezadoPaso(2, 'Autores y coautores', 'El primero es el autor principal. Si no se conoce, déjalo sin elegir: el canto queda a nombre de «Autor anónimo».'); ?>

                    <div data-creditos-lista class="space-y-3">
                        <?php foreach ($creditosSeleccionados as $indice => $credito): ?>
                            <div data-credito-fila class="flex flex-wrap items-end gap-3 rounded-xl border border-piedra-200 bg-piedra-50/60 p-3 dark:border-white/10 dark:bg-white/5">
                                <div class="min-w-48 flex-1">
                                    <label class="mb-1 block text-xs font-semibold text-piedra-500 dark:text-marfil/50" for="credito_<?= $indice ?>">
                                        Autor
                                    </label>
                                    <select id="credito_<?= $indice ?>" name="creditos[<?= $indice ?>][autor_id]" class="<?= e($clasesCampo) ?>">
                                        <option value="">— elige un autor —</option>
                                        <?php foreach ($autores as $autor): ?>
                                            <option value="<?= e((string) $autor['id']) ?>" <?= (int) $credito['autor_id'] === (int) $autor['id'] ? 'selected' : '' ?>>
                                                <?= e($autor['nombre']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="min-w-36">
                                    <label class="mb-1 block text-xs font-semibold text-piedra-500 dark:text-marfil/50" for="rol_<?= $indice ?>">Rol</label>
                                    <select id="rol_<?= $indice ?>" name="creditos[<?= $indice ?>][rol]" class="<?= e($clasesCampo) ?>">
                                        <?php foreach ($roles as $rol): ?>
                                            <option value="<?= e($rol) ?>" <?= $credito['rol'] === $rol ? 'selected' : '' ?>>
                                                <?= e($etiquetasRol[$rol] ?? $rol) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <button type="button" data-quitar-credito aria-label="Quitar este autor" title="Quitar"
                                        class="mb-0.5 flex size-10 shrink-0 items-center justify-center self-end rounded-full border border-piedra-200 bg-white text-carbon/60 transition-colors hover:border-lit-rojo/40 hover:text-lit-rojo dark:border-white/15 dark:bg-white/5 dark:text-marfil/60 dark:hover:text-[#F09A94]">
                                    <?= icon('x', 'size-4') ?>
                                </button>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <button type="button" data-anadir-credito
                            class="mt-4 inline-flex items-center gap-1.5 rounded-full border border-marino-600 px-4 py-2 text-sm font-semibold text-marino-600 transition-colors hover:bg-marino-50 dark:border-oro-300/40 dark:text-oro-300 dark:hover:bg-white/5">
                        <?= icon('perfil', 'size-4') ?>
                        Añadir coautor
                    </button>
                </fieldset>

                <!-- Paso 3 — Clasificación litúrgica -->
                <fieldset class="<?= e($clasesPaso) ?>">
                    <legend class="sr-only">Clasificación litúrgica</legend>
                    <?php $encabezadoPaso(3, 'Clasificación litúrgica', 'El momento es por dónde se encuentra el canto (entrada, comunión…); el tiempo, en qué parte del año se canta (Adviento, Cuaresma, Pascua…); y los tags, de qué trata.'); ?>

                    <div class="space-y-6">
                        <div data-selector-multiple>
                            <label for="momentos-select" class="mb-2 block text-xs font-semibold uppercase tracking-wide text-piedra-500 dark:text-marfil/50">Momento litúrgico</label>

                            <div data-selector-chips class="mb-2 flex flex-wrap gap-2"></div>

                            <div class="relative">
                                <?= icon('buscar', 'pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-piedra-400 dark:text-marfil/40') ?>
                                <input type="text" autocomplete="off" placeholder="Buscar momento litúrgico…"
                                       role="combobox" aria-expanded="false" aria-autocomplete="list"
                                       class="<?= e($clasesCampo) ?> pl-10" data-selector-entrada>
                                <ul role="listbox" hidden
                                    class="absolute z-20 mt-1 max-h-56 w-full overflow-auto rounded-lg border border-piedra-200 bg-white py-1 shadow-lg dark:border-white/15 dark:bg-marino-900"
                                    data-selector-sugerencias></ul>
                            </div>

                            <select id="momentos-select" name="momentos[]" multiple size="6" data-selector-original class="mt-2 w-full rounded-lg border border-piedra-200 bg-white p-2 text-sm text-carbon dark:border-white/15 dark:bg-white/5 dark:text-marfil">
                                <?php foreach ($momentos as $momento): ?>
                                    <option value="<?= e((string) $momento['id']) ?>" <?= in_array((int) $momento['id'], $momentosSeleccionados, true) ? 'selected' : '' ?>>
                                        <?= e($momento['nombre']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div data-selector-multiple>
                            <label for="tiempos-select" class="mb-2 block text-xs font-semibold uppercase tracking-wide text-piedra-500 dark:text-marfil/50">Tiempo litúrgico</label>

                            <div data-selector-chips class="mb-2 flex flex-wrap gap-2"></div>

                            <div class="relative">
                                <?= icon('calendario', 'pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-piedra-400 dark:text-marfil/40') ?>
                                <input type="text" autocomplete="off" placeholder="Buscar tiempo litúrgico…"
                                       role="combobox" aria-expanded="false" aria-autocomplete="list"
                                       class="<?= e($clasesCampo) ?> pl-10" data-selector-entrada>
                                <ul role="listbox" hidden
                                    class="absolute z-20 mt-1 max-h-56 w-full overflow-auto rounded-lg border border-piedra-200 bg-white py-1 shadow-lg dark:border-white/15 dark:bg-marino-900"
                                    data-selector-sugerencias></ul>
                            </div>

                            <select id="tiempos-select" name="tiempos[]" multiple size="6" data-selector-original class="mt-2 w-full rounded-lg border border-piedra-200 bg-white p-2 text-sm text-carbon dark:border-white/15 dark:bg-white/5 dark:text-marfil">
                                <?php foreach ($tiempos as $tiempo): ?>
                                    <option value="<?= e((string) $tiempo['id']) ?>" <?= in_array((int) $tiempo['id'], $tiemposSeleccionados, true) ? 'selected' : '' ?>>
                                        <?= e($tiempo['nombre']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div data-selector-multiple data-permite-nuevos>
                            <label for="tags-select" class="mb-2 block text-xs font-semibold uppercase tracking-wide text-piedra-500 dark:text-marfil/50">Tags</label>

                            <div data-selector-chips class="mb-2 flex flex-wrap gap-2"></div>

                            <div class="relative">
                                <?= icon('chispa', 'pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-piedra-400 dark:text-marfil/40') ?>
                                <input type="text" autocomplete="off" placeholder="Buscar o escribir un tag nuevo…"
                                       role="combobox" aria-expanded="false" aria-autocomplete="list"
                                       class="<?= e($clasesCampo) ?> pl-10" data-selector-entrada>
                                <ul role="listbox" hidden
                                    class="absolute z-20 mt-1 max-h-56 w-full overflow-auto rounded-lg border border-piedra-200 bg-white py-1 shadow-lg dark:border-white/15 dark:bg-marino-900"
                                    data-selector-sugerencias></ul>
                            </div>

                            <select id="tags-select" name="tags[]" multiple size="6" data-selector-original class="mt-2 w-full rounded-lg border border-piedra-200 bg-white p-2 text-sm text-carbon dark:border-white/15 dark:bg-white/5 dark:text-marfil">
                                <?php foreach ($tagsDisponibles as $tagDisponible): ?>
                                    <option value="<?= e($tagDisponible) ?>" <?= in_array($tagDisponible, $tagsSeleccionados, true) ? 'selected' : '' ?>>
                                        <?= e($tagDisponible) ?>
                                    </option>
                                <?php endforeach; ?>
                                <?php foreach ($tagsSeleccionados as $tagSeleccionado): ?>
                                    <?php if (!in_array($tagSeleccionado, $tagsDisponibles, true)): ?>
                                        <option value="<?= e($tagSeleccionado) ?>" selected><?= e($tagSeleccionado) ?></option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>

                            <p class="<?= e($clasesAyuda) ?>">
                                Elige de la lista o escribe uno nuevo y presiona Enter: de qué trata el canto (misericordia, envío, María…).
                            </p>
                        </div>
                    </div>
                </fieldset>

                <!-- Paso 4 — Versión original -->
                <fieldset class="<?= e($clasesPaso) ?>">
                    <legend class="sr-only">Versión original</legend>
                    <?php $encabezadoPaso(4, 'Versión original', 'La versión del autor: letra con acordes en ChordPro, tonalidad y enlaces para escucharla.', 'Principal', 'bg-marino-50 text-marino-600 dark:bg-white/10 dark:text-marfil/70'); ?>

                    <?php $camposVersion([
                        'nombreTono' => 'tono',
                        'idTono' => 'tono',
                        'tonoActual' => $tonoActual,
                        'nombreFormato' => 'formato',
                        'idFormato' => 'formato',
                        'formatoActual' => $formatoActual,
                        'nombreLetra' => 'letra',
                        'idLetra' => 'letra',
                        'letra' => $letra,
                        'requiereLetra' => true,
                        'claveLetra' => 'original',
                        'placeholderLetra' => "{title: Pescador de hombres}\n{key: D}\n[D]Tú has venido a la [Em]orilla…",
                        'nombreYoutube' => 'youtube',
                        'idYoutube' => 'youtube',
                        'youtube' => $youtubeActual,
                        'nombreSpotify' => 'spotify',
                        'idSpotify' => 'spotify',
                        'spotify' => $spotifyActual,
                    ]); ?>

                    <details class="group mt-4 rounded-xl border border-piedra-200 dark:border-white/10">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-2 px-4 py-3 text-sm font-semibold text-marino-700 hover:bg-carbon/5 dark:text-marfil dark:hover:bg-white/5 [&::-webkit-details-marker]:hidden">
                            <span class="flex items-center gap-2">
                                <?= icon('libro', 'size-4 text-oro-600 dark:text-oro-300') ?>
                                Guía rápida de ChordPro
                            </span>
                            <?= icon('chevron-abajo', 'size-4 shrink-0 text-piedra-500 transition-transform group-open:rotate-180 dark:text-marfil/50') ?>
                        </summary>
                        <div class="border-t border-piedra-200 px-4 py-4 dark:border-white/10">
                            <pre class="overflow-x-auto rounded-xl bg-piedra-50 p-3.5 font-mono text-xs leading-relaxed text-carbon dark:bg-white/5 dark:text-marfil">{title: Pescador de hombres}
{key: D}
{start_of_verse}
[D]Tú has venido a la [Em]orilla,
no has bus[A]cado ni a sabios ni a [D]ricos…
{end_of_verse}
{comment: Repetir estribillo al final}</pre>
                            <p class="mt-3 text-xs text-piedra-500 dark:text-marfil/50">
                                El acorde va entre corchetes, justo antes de la sílaba donde cae. También puedes pegar los
                                acordes encima de la letra: con «Detectar automáticamente» se convierten a ChordPro al guardar.
                            </p>
                        </div>
                    </details>
                </fieldset>

                <!-- Paso 5 — Versión cover -->
                <fieldset class="<?= e($clasesPaso) ?>">
                    <legend class="sr-only">Versión cover</legend>
                    <?php $encabezadoPaso(5, 'Versión cover', 'Para ofrecer, además, un cover con otros acordes o en otro tono. Déjala vacía si no aplica: si ya había una y la vacías, se quita.', 'Opcional'); ?>

                    <?php $camposVersion([
                        'nombreTono' => 'cover_tono',
                        'idTono' => 'cover_tono',
                        'tonoActual' => $tonoCoverActual,
                        'nombreFormato' => 'cover_formato',
                        'idFormato' => 'cover_formato',
                        'formatoActual' => $formatoCoverActual,
                        'nombreLetra' => 'cover_letra',
                        'idLetra' => 'cover_letra',
                        'letra' => $letraCover,
                        'requiereLetra' => false,
                        'claveLetra' => 'cover',
                        'placeholderLetra' => 'Déjalo vacío si este canto no tiene una versión cover.',
                        'nombreYoutube' => 'cover_youtube',
                        'idYoutube' => 'cover_youtube',
                        'youtube' => $youtubeCoverActual,
                        'nombreSpotify' => 'cover_spotify',
                        'idSpotify' => 'cover_spotify',
                        'spotify' => $spotifyCoverActual,
                    ]); ?>
                </fieldset>

                <?php
                /**
                 * Una lista de acordes es la misma estructura dos veces (original y
                 * cover) — se arma una sola vez aquí en vez de repetir el <li> entero.
                 * Las clases de la fila son exactamente las que clona canto-editor.js
                 * al detectar un acorde nuevo mientras se escribe.
                 *
                 * @param array<int, array{nombre: string, acordeId: int|null, diagrama: ?string}> $lista
                 */
                $listaAcordes = static function (array $lista, string $clave) use ($catalogoAcordes): void { ?>
                    <ul data-acordes-lista="<?= e($clave) ?>" class="grid gap-2 sm:grid-cols-2">
                        <?php foreach ($lista as $acorde): ?>
                            <li data-acorde-fila data-acorde-nombre="<?= e($acorde['nombre']) ?>" class="flex flex-wrap items-center gap-3 rounded-xl border border-piedra-200 bg-piedra-50/60 px-3 py-2.5 dark:border-white/10 dark:bg-white/5">
                                <input type="hidden" name="acordes[]" value="<?= e($acorde['nombre']) ?>">
                                <span class="font-acorde text-base font-bold text-oro-700 dark:text-oro-300"><?= e($acorde['nombre']) ?></span>

                                <div data-acorde-diagrama class="shrink-0 text-carbon dark:text-marfil">
                                    <?= $acorde['diagrama'] ?? '' ?>
                                </div>

                                <select name="acorde_id[<?= e($acorde['nombre']) ?>]" data-acorde-selector
                                        class="ml-auto w-full min-w-32 rounded-lg border border-piedra-200 bg-white px-2 py-1.5 text-xs text-carbon focus:border-marino-500 focus:outline-none dark:border-white/15 dark:bg-white/5 dark:text-marfil">
                                    <option value="">— no mostrar —</option>
                                    <?php foreach ($catalogoAcordes as $opcion): ?>
                                        <option value="<?= e((string) $opcion['id']) ?>" <?= $acorde['acordeId'] === $opcion['id'] ? 'selected' : '' ?>>
                                            <?= e($opcion['nombre']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php };
                ?>

                <!-- Paso 6 — Acordes -->
                <fieldset data-acordes class="<?= e($clasesPaso) ?>">
                    <legend class="sr-only">Acordes del canto</legend>
                    <?php $encabezadoPaso(6, 'Acordes del canto', 'Se detectan solos de los corchetes de la letra, una sección por versión. Elige con qué acorde del catálogo se dibuja cada diagrama, o «no mostrar» si esa grafía no tiene digitación guardada.'); ?>

                    <h3 class="mb-2 text-xs font-semibold uppercase tracking-wide text-piedra-500 dark:text-marfil/50">Versión original</h3>
                    <?php $listaAcordes($acordesFormulario, 'original'); ?>
                    <p data-acordes-vacio="original" class="mt-2 rounded-lg border border-dashed border-piedra-300 px-3 py-2.5 text-sm text-piedra-500 dark:border-white/15 dark:text-marfil/50 <?= $acordesFormulario === [] ? '' : 'hidden' ?>">
                        Todavía no hay acordes entre corchetes. En cuanto escribas uno aparecerá aquí con su diagrama.
                    </p>

                    <h3 class="mb-2 mt-6 text-xs font-semibold uppercase tracking-wide text-piedra-500 dark:text-marfil/50">Versión cover</h3>
                    <?php $listaAcordes($acordesFormularioCover, 'cover'); ?>
                    <p data-acordes-vacio="cover" class="mt-2 rounded-lg border border-dashed border-piedra-300 px-3 py-2.5 text-sm text-piedra-500 dark:border-white/15 dark:text-marfil/50 <?= $acordesFormularioCover === [] ? '' : 'hidden' ?>">
                        Todavía no hay acordes entre corchetes en la letra del cover.
                    </p>

                    <div class="mt-5 flex flex-wrap items-end gap-3 border-t border-piedra-200 pt-4 dark:border-white/10">
                        <label class="block min-w-0 flex-1">
                            <span class="mb-1 block text-xs font-semibold text-piedra-500 dark:text-marfil/50">Añadir un acorde del catálogo a mano (a la versión original)</span>
                            <input type="text" data-anadir-acorde-input list="catalogo-acordes" placeholder="Ej: G7"
                                   class="w-full max-w-48 rounded-lg border border-piedra-200 bg-white px-3 py-2 font-acorde text-sm text-carbon focus:border-marino-500 focus:outline-none dark:border-white/15 dark:bg-white/5 dark:text-marfil">
                        </label>
                        <datalist id="catalogo-acordes">
                            <?php foreach ($catalogoAcordes as $opcion): ?>
                                <option value="<?= e($opcion['nombre']) ?>"><?= e($opcion['calidad']) ?></option>
                            <?php endforeach; ?>
                        </datalist>
                        <button type="button" data-anadir-acorde
                                class="rounded-full border border-piedra-200 px-4 py-2 text-sm font-semibold text-carbon transition-colors hover:bg-carbon/5 dark:border-white/15 dark:text-marfil dark:hover:bg-white/10">
                            Añadir
                        </button>

                        <button type="submit"
                                class="ml-auto rounded-full border border-marino-600 px-4 py-2 text-sm font-semibold text-marino-600 transition-colors hover:bg-marino-50 dark:border-oro-300/40 dark:text-oro-300 dark:hover:bg-white/5">
                            Refrescar acordes
                        </button>
                    </div>
                    <p class="<?= e($clasesAyuda) ?>">
                        Un acorde recién escrito no muestra su diagrama hasta que se guarda: «Refrescar acordes» guarda los cambios y vuelve a dibujarlos.
                    </p>
                </fieldset>

                <!-- Paso 7 — Partitura -->
                <fieldset class="<?= e($clasesPaso) ?>">
                    <legend class="sr-only">Partitura</legend>
                    <?php $encabezadoPaso(7, 'Partitura', 'Un PDF con la partitura del canto (vale para cualquiera de las dos versiones). Subir un archivo nuevo reemplaza al anterior.', 'Opcional'); ?>

                    <?php if ($partituraActual !== null): ?>
                        <p class="mb-3">
                            <a href="<?= e($partituraActual) ?>" target="_blank" rel="noopener"
                               class="inline-flex items-center gap-1.5 rounded-full border border-piedra-200 px-3.5 py-2 text-sm font-semibold text-marino-600 transition-colors hover:bg-carbon/5 dark:border-white/15 dark:text-oro-300 dark:hover:bg-white/10">
                                <?= icon('enlace', 'size-4') ?>
                                Ver la partitura actual
                            </a>
                        </p>
                    <?php endif; ?>

                    <div class="max-w-lg rounded-xl border border-dashed border-piedra-300 p-3 dark:border-white/20">
                        <label for="partitura" class="sr-only">Partitura en PDF</label>
                        <input type="file" id="partitura" name="partitura" accept="application/pdf"
                               class="block w-full text-sm text-carbon file:mr-3 file:rounded-full file:border-0 file:bg-marino-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-marino-600 hover:file:bg-marino-100 dark:text-marfil dark:file:bg-white/10 dark:file:text-oro-300">
                    </div>
                </fieldset>
            </div>
        </div>

        <!-- Ficha en vivo: hero marino + letra, como la página pública -->
        <aside class="min-w-0 lg:sticky lg:top-6" data-ficha-viva aria-label="Vista previa de la ficha pública">
            <p class="mb-2.5 flex items-center gap-2 text-xs font-semibold uppercase tracking-wider text-piedra-500 dark:text-marfil/50">
                <span aria-hidden="true" class="size-2 shrink-0 rounded-full bg-oro-500"></span>
                Vista previa en vivo
            </p>

            <div class="overflow-hidden rounded-2xl border border-white/10 bg-marino-900 halo-dorado">
                <div class="px-5 pt-4 pb-6">
                    <div class="flex items-center justify-between gap-3">
                        <span data-viva-estado class="rounded-full px-3 py-1 text-xs font-semibold <?= e($coloresEstadoViva[$estadoActual] ?? $coloresEstadoViva['borrador']) ?>">
                            <?= e($etiquetasEstado[$estadoActual] ?? $estadoActual) ?>
                        </span>
                        <span class="font-acorde text-[10px] font-bold uppercase tracking-widest text-marfil/40">Ficha pública</span>
                    </div>

                    <div data-viva-chips class="mt-4 flex flex-wrap items-center gap-2" <?= $hayChips ? '' : 'hidden' ?>>
                        <?php foreach ($chipsMomentos as $chipMomento): ?>
                            <span class="inline-flex items-center rounded-full border border-oro-400/40 bg-oro-500/20 px-3 py-1 text-xs font-bold uppercase tracking-wider text-oro-300"><?= e($chipMomento) ?></span>
                        <?php endforeach; ?>
                        <?php foreach ($chipsTiempos as $chipTiempo): ?>
                            <span class="inline-flex items-center rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-medium text-marfil/90"><?= e($chipTiempo) ?></span>
                        <?php endforeach; ?>
                        <?php foreach ($tagsSeleccionados as $chipTag): ?>
                            <span class="inline-flex items-center rounded-full border border-oro-400/30 px-3 py-1 text-xs font-medium text-oro-300">#<?= e($chipTag) ?></span>
                        <?php endforeach; ?>
                    </div>

                    <h2 data-viva-titulo class="mt-3 font-display text-2xl font-black leading-tight tracking-tight <?= $tituloActual !== '' ? 'text-white' : 'text-marfil/40' ?>">
                        <?= $tituloActual !== '' ? e($tituloActual) : 'Título del canto' ?>
                    </h2>

                    <p data-viva-autores class="mt-2.5 text-sm text-marfil/85"><span class="text-marfil/55">Por </span><?= e($autoresViva) ?></p>

                    <div class="mt-3.5">
                        <span data-viva-tono class="inline-flex items-center rounded-full border border-oro-400/40 bg-oro-500/20 px-3 py-1 font-acorde text-xs font-bold text-oro-300" <?= $tonoActual === '' ? 'hidden' : '' ?>>Tono <?= e($tonoActual) ?></span>
                    </div>
                </div>
            </div>

            <div class="mt-4 overflow-hidden rounded-2xl border border-piedra-200 bg-white dark:border-white/10 dark:bg-white/[0.03]">
                <div class="flex items-center gap-2 border-b border-piedra-200/70 bg-piedra-50/60 px-4 py-3 dark:border-white/10 dark:bg-white/[0.02]">
                    <?= icon('nota-musical', 'size-4 text-marino-500 dark:text-oro-300') ?>
                    <h2 class="font-display text-sm font-bold text-carbon dark:text-marfil">Letra — versión original</h2>
                </div>
                <div data-viva-letra class="max-h-[45vh] overflow-auto px-4 py-4">
                    <?php if (trim($letra) !== ''): ?>
                        <div class="whitespace-pre-wrap font-acorde text-[15px] leading-7 text-carbon dark:text-marfil"><?= ChordProSimple::aHtml($letra) ?></div>
                    <?php else: ?>
                        <p class="text-sm text-piedra-500 dark:text-marfil/50">La letra aparecerá aquí mientras escribes.</p>
                    <?php endif; ?>
                </div>
            </div>
        </aside>
    </div>

    <!-- Muelle de acciones: pegado abajo mientras se recorre la hoja -->
    <div class="sticky bottom-0 z-10 mt-4 rounded-2xl border border-piedra-200 bg-white/95 px-4 py-3 sombra-sagrada backdrop-blur dark:border-white/15 dark:bg-marino-900/95 md:px-5">
        <div class="flex flex-wrap items-center gap-x-4 gap-y-3">
            <div class="flex items-center gap-2.5">
                <label for="estado" class="text-xs font-semibold uppercase tracking-wide text-piedra-500 dark:text-marfil/50">Estado</label>
                <select id="estado" name="estado"
                        class="w-40 rounded-full border border-piedra-200 bg-white px-3.5 py-2 text-sm font-semibold text-carbon focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil">
                    <?php foreach ($estados as $estado): ?>
                        <option value="<?= e($estado) ?>" <?= $estadoActual === $estado ? 'selected' : '' ?>>
                            <?= e($etiquetasEstado[$estado] ?? $estado) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="ml-auto flex flex-wrap items-center gap-3">
                <a href="<?= e(route('admin.cantos.index')) ?>"
                   class="text-sm font-semibold text-carbon/70 hover:text-carbon dark:text-marfil/70 dark:hover:text-marfil">Cancelar</a>
                <?php if ($esEdicion): ?>
                    <button type="button" data-eliminar-canto
                            class="rounded-full border border-lit-rojo/40 px-4 py-2 text-sm font-semibold text-lit-rojo transition-colors hover:bg-lit-rojo/10 dark:text-[#F09A94]">
                        Eliminar
                    </button>
                <?php endif; ?>
                <button type="submit"
                        class="rounded-full bg-marino-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-marino-700 focus:outline-none focus:ring-2 focus:ring-marino-500/40 focus:ring-offset-2 dark:focus:ring-offset-marino-900">
                    <?= $esEdicion ? 'Guardar cambios' : 'Crear canto' ?>
                </button>
            </div>
        </div>
    </div>
</form>

<?php if ($esEdicion): ?>
    <form action="<?= e(route('admin.cantos.eliminar', ['id' => $canto['id']])) ?>" method="post" data-formulario-eliminar hidden>
        <?= csrf_field() ?>
        <input type="hidden" name="_method" value="DELETE">
    </form>
<?php endif; ?>

<script src="/assets/js/features/canto-editor.js"></script>
<script src="/assets/js/features/selector-multiple.js"></script>
<script src="/assets/js/features/ficha-en-vivo.js"></script>
