<?php
/** @var array<string, mixed>|null $tag null cuando es "nuevo tag" */
$esEdicion = $tag !== null;
?>

<!-- Vuelta al listado -->
<a href="<?= e(route('admin.tags.index')) ?>"
   class="inline-flex items-center gap-1 text-sm font-semibold text-carbon/70 transition-colors hover:text-marino-600 dark:text-marfil/70 dark:hover:text-oro-300">
    <?= icon('chevron-izquierda', 'size-4') ?>
    Volver a tags
</a>

<!-- Cabecera -->
<div class="mt-3 flex items-start gap-4">
    <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-marino-600 text-white shadow-lg shadow-marino-600/25">
        <?= icon('etiqueta', 'size-6') ?>
    </span>
    <div>
        <h1 class="font-display text-2xl font-bold text-marino-700 dark:text-marfil">
            <?= $esEdicion ? 'Editar tag' : 'Nuevo tag' ?>
        </h1>
        <p class="mt-1 max-w-xl text-sm text-carbon/70 dark:text-marfil/70">
            El nombre con el que se agrupan los cantos por tema: misericordia, envío, María, unidad…
            Sé concreto: es lo que la comunidad verá como filtro al buscar.
        </p>
    </div>
</div>

<!-- Formulario -->
<form action="<?= e($esEdicion ? route('admin.tags.actualizar', ['id' => $tag['id']]) : route('admin.tags.guardar')) ?>"
      method="post" class="mt-6 max-w-xl rounded-2xl bg-white p-5 ring-1 ring-piedra-200 md:p-6 dark:bg-white/5 dark:ring-white/10">
    <?= csrf_field() ?>
    <?php if ($esEdicion): ?>
        <input type="hidden" name="_method" value="PUT">
    <?php endif; ?>

    <div>
        <label for="nombre" class="flex items-baseline justify-between gap-2">
            <span class="text-sm font-semibold text-carbon dark:text-marfil">Nombre</span>
            <span class="text-xs text-piedra-400 dark:text-marfil/40">Hasta 60 caracteres</span>
        </label>
        <input type="text" id="nombre" name="nombre" required maxlength="60" value="<?= e($tag['nombre'] ?? '') ?>"
               placeholder="Ej: misericordia, envío, María…"
               class="mt-1 w-full rounded-xl border border-piedra-200 bg-white px-3.5 py-2.5 text-carbon focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil dark:placeholder:text-marfil/40">
        <?php if ($esEdicion): ?>
            <p class="mt-2 flex items-center gap-1.5 text-xs text-piedra-500 dark:text-marfil/50">
                <span class="font-semibold text-carbon/80 dark:text-marfil/70">Dirección:</span>
                <code class="flex min-w-0 items-center gap-1 truncate rounded-full bg-marino-50 px-2.5 py-1 font-acorde text-[11px] text-marino-700 dark:bg-white/10 dark:text-oro-300">
                    <?= icon('enlace', 'size-3 shrink-0') ?> /tags/<?= e((string) $tag['slug']) ?>
                </code>
                <span class="shrink-0 text-piedra-400 dark:text-marfil/40">(se genera del nombre)</span>
            </p>
        <?php endif; ?>
    </div>

    <div class="mt-6 flex items-center gap-3 border-t border-piedra-100 pt-5 dark:border-white/10">
        <button type="submit"
                class="inline-flex items-center gap-2 rounded-full bg-marino-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm shadow-marino-600/25 transition-colors hover:bg-marino-700">
            <?= icon('escudo-check', 'size-4') ?>
            <?= $esEdicion ? 'Guardar cambios' : 'Crear tag' ?>
        </button>
        <a href="<?= e(route('admin.tags.index')) ?>"
           class="rounded-full px-3 py-2 text-sm font-semibold text-carbon/70 transition-colors hover:bg-carbon/5 hover:text-carbon dark:text-marfil/70 dark:hover:bg-white/10 dark:hover:text-marfil">
            Cancelar
        </a>
    </div>
</form>
