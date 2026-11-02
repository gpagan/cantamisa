<?php
/** @var array<string, mixed>|null $lectura null cuando es "nueva lectura" */
$esEdicion = $lectura !== null;
$codigosTipo = ['primera', 'salmo', 'segunda', 'aclamacion', 'evangelio'];
$tipos = array_combine($codigosTipo, array_map('etiquetaTipoLectura', $codigosTipo));
?>

<!-- Vuelta al listado -->
<a href="<?= e(route('admin.lecturas.index')) ?>"
   class="inline-flex items-center gap-1 text-sm font-semibold text-carbon/70 transition-colors hover:text-marino-600 dark:text-marfil/70 dark:hover:text-oro-300">
    <?= icon('chevron-izquierda', 'size-4') ?>
    Volver a lecturas
</a>

<!-- Cabecera -->
<div class="mt-3 flex items-start gap-4">
    <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-marino-600 text-white shadow-lg shadow-marino-600/25">
        <?= icon('libro', 'size-6') ?>
    </span>
    <div>
        <h1 class="font-display text-2xl font-bold text-marino-700 dark:text-marfil">
            <?= $esEdicion ? 'Editar lectura' : 'Nueva lectura' ?>
        </h1>
        <p class="mt-1 max-w-xl text-sm text-carbon/70 dark:text-marfil/70">
            Referencia bíblica de un día concreto y su tipo (Primera, Salmo, Segunda, Aclamación o Evangelio).
            Hay una sola lectura de cada tipo por fecha y celebración.
        </p>
    </div>
</div>

<!-- Formulario -->
<form action="<?= e($esEdicion ? route('admin.lecturas.actualizar', ['id' => $lectura['id']]) : route('admin.lecturas.guardar')) ?>"
      method="post" class="mt-6 max-w-xl rounded-2xl bg-white p-5 ring-1 ring-piedra-200 md:p-6 dark:bg-white/5 dark:ring-white/10">
    <?= csrf_field() ?>
    <?php if ($esEdicion): ?>
        <input type="hidden" name="_method" value="PUT">
    <?php endif; ?>

    <div class="flex flex-wrap gap-5">
        <div>
            <label for="fecha" class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Fecha de la celebración</label>
            <input type="date" id="fecha" name="fecha" required value="<?= e($lectura['fecha'] ?? '') ?>"
                   class="rounded-xl border border-piedra-200 bg-white px-3.5 py-2.5 text-carbon focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil">
        </div>

        <div>
            <label for="tipo" class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Tipo de lectura</label>
            <select id="tipo" name="tipo" required
                    class="rounded-xl border border-piedra-200 bg-white px-3.5 py-2.5 text-carbon focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil">
                <?php foreach ($tipos as $valor => $etiqueta): ?>
                    <option value="<?= e($valor) ?>" <?= ($lectura['tipo'] ?? '') === $valor ? 'selected' : '' ?>><?= e($etiqueta) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <div class="mt-5">
        <label for="cita" class="flex items-baseline justify-between gap-2">
            <span class="text-sm font-semibold text-carbon dark:text-marfil">Cita bíblica</span>
            <span class="text-xs text-piedra-400 dark:text-marfil/40">Solo la referencia</span>
        </label>
        <input type="text" id="cita" name="cita" required maxlength="255" value="<?= e($lectura['cita'] ?? '') ?>"
               placeholder="Ej: Ezequiel 18, 25-28"
               class="mt-1 w-full rounded-xl border border-piedra-200 bg-white px-3.5 py-2.5 font-acorde text-carbon focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil dark:placeholder:text-marfil/40">
        <p class="mt-1 text-xs text-piedra-500 dark:text-marfil/50">Nunca el texto del Leccionario — tiene derechos de autor de las conferencias episcopales.</p>
    </div>

    <div class="mt-5">
        <label for="resumen" class="text-sm font-semibold text-carbon dark:text-marfil">Tema / celebración del día</label>
        <input type="text" id="resumen" name="resumen" maxlength="255" value="<?= e($lectura['resumen'] ?? '') ?>"
               placeholder="Ej: XXVI Domingo ordinario"
               class="mt-1 w-full rounded-xl border border-piedra-200 bg-white px-3.5 py-2.5 text-carbon focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil dark:placeholder:text-marfil/40">
    </div>

    <div class="mt-5">
        <label class="text-sm font-semibold text-carbon dark:text-marfil">Texto de la lectura</label>
        <div data-modulo="editor-biografia" data-placeholder="Escribe o pega el texto de la lectura…" class="mt-1">
            <div class="flex flex-wrap gap-1 rounded-t-xl border border-b-0 border-piedra-200 bg-piedra-200/20 p-1.5 dark:border-white/15 dark:bg-white/5">
                <button type="button" data-comando="negrita" class="editor-boton"><strong>N</strong></button>
                <button type="button" data-comando="cursiva" class="editor-boton"><em>C</em></button>
                <button type="button" data-comando="tachado" class="editor-boton"><span class="line-through">T</span></button>
                <span class="mx-1 w-px bg-piedra-200 dark:bg-white/15"></span>
                <button type="button" data-comando="h2" class="editor-boton">H2</button>
                <button type="button" data-comando="h3" class="editor-boton">H3</button>
                <span class="mx-1 w-px bg-piedra-200 dark:bg-white/15"></span>
                <button type="button" data-comando="lista" class="editor-boton">• Lista</button>
                <button type="button" data-comando="lista-numerada" class="editor-boton">1. Lista</button>
                <button type="button" data-comando="cita" class="editor-boton">" Cita</button>
                <button type="button" data-comando="enlace" class="editor-boton">Enlace</button>
                <span class="mx-1 w-px bg-piedra-200 dark:bg-white/15"></span>
                <button type="button" data-comando="deshacer" class="editor-boton">Deshacer</button>
                <button type="button" data-comando="rehacer" class="editor-boton">Rehacer</button>
            </div>
            <div data-editor-contenido class="editor-biografia-contenido prosa-cantamisa rounded-b-xl border border-piedra-200 bg-white px-4 py-3 dark:border-white/15 dark:bg-white/5"></div>
            <textarea data-editor-campo name="texto" class="hidden"><?= $lectura['texto'] ?? '' ?></textarea>
        </div>
        <p class="mt-1 text-xs text-piedra-500 dark:text-marfil/50">
            Usa tu propia traducción o una de dominio público — evita copiar literalmente el texto protegido
            del Leccionario de las conferencias episcopales. Este campo es opcional; si lo dejas vacío, el
            enlace a la fuente oficial sigue disponible.
        </p>
    </div>

    <div class="mt-5">
        <label for="url_fuente" class="text-sm font-semibold text-carbon dark:text-marfil">Enlace a la fuente oficial</label>
        <input type="url" id="url_fuente" name="url_fuente" maxlength="255" value="<?= e($lectura['url_fuente'] ?? '') ?>"
               placeholder="https://bible.usccb.org/es/bible/lecturas/…"
               class="mt-1 w-full rounded-xl border border-piedra-200 bg-white px-3.5 py-2.5 text-carbon focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil dark:placeholder:text-marfil/40">
        <p class="mt-1 text-xs text-piedra-500 dark:text-marfil/50">Para que el usuario pueda leer el texto completo del Leccionario directamente en la fuente oficial.</p>
    </div>

    <div class="mt-6 flex items-center gap-3 border-t border-piedra-100 pt-5 dark:border-white/10">
        <button type="submit"
                class="inline-flex items-center gap-2 rounded-full bg-marino-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm shadow-marino-600/25 transition-colors hover:bg-marino-700">
            <?= icon('escudo-check', 'size-4') ?>
            <?= $esEdicion ? 'Guardar cambios' : 'Crear lectura' ?>
        </button>
        <a href="<?= e(route('admin.lecturas.index')) ?>"
           class="rounded-full px-3 py-2 text-sm font-semibold text-carbon/70 transition-colors hover:bg-carbon/5 hover:text-carbon dark:text-marfil/70 dark:hover:bg-white/10 dark:hover:text-marfil">
            Cancelar
        </a>
    </div>
</form>

<script src="/assets/js/vendor/tiptap-2/tiptap.bundle.js"></script>
<script src="/assets/js/features/editor-biografia.js"></script>
