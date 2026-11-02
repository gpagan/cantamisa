<?php
/** @var array<string, mixed>|null $momento null cuando es "nuevo momento" */
$esEdicion = $momento !== null;
?>

<!-- Vuelta al listado -->
<a href="<?= e(route('admin.momentos.index')) ?>"
   class="inline-flex items-center gap-1 text-sm font-semibold text-carbon/70 transition-colors hover:text-marino-600 dark:text-marfil/70 dark:hover:text-oro-300">
    <?= icon('chevron-izquierda', 'size-4') ?>
    Volver a momentos
</a>

<!-- Cabecera -->
<div class="mt-3 flex items-start gap-4">
    <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-marino-600 text-white shadow-lg shadow-marino-600/25">
        <?= icon('calendario', 'size-6') ?>
    </span>
    <div>
        <h1 class="font-display text-2xl font-bold text-marino-700 dark:text-marfil">
            <?= $esEdicion ? 'Editar momento litúrgico' : 'Nuevo momento litúrgico' ?>
        </h1>
        <p class="mt-1 max-w-xl text-sm text-carbon/70 dark:text-marfil/70">
            Una parte de la Misa en la que se clasifican los cantos: Entrada, Señor ten piedad, Gloria,
            Salmo, Aleluya… La descripción la verán los músicos como guía breve de su función.
        </p>
    </div>
</div>

<!-- Formulario -->
<form action="<?= e($esEdicion ? route('admin.momentos.actualizar', ['id' => $momento['id']]) : route('admin.momentos.guardar')) ?>"
      method="post" class="mt-6 max-w-xl rounded-2xl bg-white p-5 ring-1 ring-piedra-200 md:p-6 dark:bg-white/5 dark:ring-white/10">
    <?= csrf_field() ?>
    <?php if ($esEdicion): ?>
        <input type="hidden" name="_method" value="PUT">
    <?php endif; ?>

    <div>
        <label for="nombre" class="flex items-baseline justify-between gap-2">
            <span class="text-sm font-semibold text-carbon dark:text-marfil">Nombre</span>
            <span class="text-xs text-piedra-400 dark:text-marfil/40">Hasta 100 caracteres</span>
        </label>
        <input type="text" id="nombre" name="nombre" required value="<?= e($momento['nombre'] ?? '') ?>"
               placeholder="Ej: Entrada, Señor ten piedad, Gloria, Aleluya…"
               class="mt-1 w-full rounded-xl border border-piedra-200 bg-white px-3.5 py-2.5 text-carbon focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil dark:placeholder:text-marfil/40">
    </div>

    <?php if ($esEdicion): ?>
        <div class="mt-5">
            <label for="orden" class="flex items-center gap-1.5 text-sm font-semibold text-carbon dark:text-marfil">
                <?= icon('lista', 'size-4') ?> Orden
            </label>
            <input type="number" id="orden" name="orden" min="1" required value="<?= e((string) $momento['orden']) ?>"
                   class="mt-1 w-28 rounded-xl border border-piedra-200 bg-white px-3.5 py-2.5 text-carbon focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil">
            <p class="mt-1 text-xs text-piedra-500 dark:text-marfil/50">Posición en la que aparece dentro de la Misa (1 = primero).</p>
        </div>
    <?php endif; ?>

    <div class="mt-5">
        <label for="descripcion_guia" class="text-sm font-semibold text-carbon dark:text-marfil">Descripción / guía litúrgica</label>
        <textarea id="descripcion_guia" name="descripcion_guia" rows="4"
                  placeholder="¿Qué función cumple este momento en la Misa? Ej: acompaña la procesión de entrada, abre la celebración…"
                  class="mt-1 w-full rounded-xl border border-piedra-200 bg-white px-3.5 py-2.5 text-sm text-carbon focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil dark:placeholder:text-marfil/40"><?= e($momento['descripcion_guia'] ?? '') ?></textarea>
        <p class="mt-1 text-xs text-piedra-500 dark:text-marfil/50">Se muestra a los músicos como guía breve — de dónde viene y para qué sirve este momento.</p>
    </div>

    <label class="mt-5 flex items-start gap-3 rounded-xl border border-piedra-200 p-3.5 dark:border-white/15">
        <input type="checkbox" name="es_ordinario" value="1" <?= isset($momento['es_ordinario']) && (int) $momento['es_ordinario'] === 1 ? 'checked' : '' ?>
               class="mt-0.5 size-4 shrink-0 rounded border-piedra-200 text-marino-600 focus:ring-marino-500">
        <span class="min-w-0">
            <span class="block text-sm font-semibold text-carbon dark:text-marfil">Es parte del Ordinario</span>
            <span class="mt-0.5 block text-xs text-piedra-500 dark:text-marfil/50">Texto litúrgico fijo — Gloria, Santo, Cordero…</span>
        </span>
    </label>

    <div class="mt-6 flex items-center gap-3 border-t border-piedra-100 pt-5 dark:border-white/10">
        <button type="submit"
                class="inline-flex items-center gap-2 rounded-full bg-marino-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm shadow-marino-600/25 transition-colors hover:bg-marino-700">
            <?= icon('escudo-check', 'size-4') ?>
            <?= $esEdicion ? 'Guardar cambios' : 'Crear momento' ?>
        </button>
        <a href="<?= e(route('admin.momentos.index')) ?>"
           class="rounded-full px-3 py-2 text-sm font-semibold text-carbon/70 transition-colors hover:bg-carbon/5 hover:text-carbon dark:text-marfil/70 dark:hover:bg-white/10 dark:hover:text-marfil">
            Cancelar
        </a>
    </div>
</form>
