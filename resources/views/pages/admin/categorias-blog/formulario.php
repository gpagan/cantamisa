<?php
/** @var array<string, mixed>|null $categoria null cuando es "nueva categoría" */
$esEdicion = $categoria !== null;
?>
<h1 class="font-display text-2xl font-bold text-marino-700 dark:text-marfil">
    <?= $esEdicion ? 'Editar categoría' : 'Nueva categoría' ?>
</h1>

<form action="<?= e($esEdicion ? route('admin.categoriasBlog.actualizar', ['id' => $categoria['id']]) : route('admin.categoriasBlog.guardar')) ?>"
      method="post" class="mt-6 max-w-xl space-y-5">
    <?= csrf_field() ?>
    <?php if ($esEdicion): ?>
        <input type="hidden" name="_method" value="PUT">
    <?php endif; ?>

    <div>
        <label for="nombre" class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Nombre</label>
        <input type="text" id="nombre" name="nombre" required value="<?= e($categoria['nombre'] ?? '') ?>"
               placeholder="Ej: Formación, Magisterio, Ministerios…"
               class="w-full rounded-lg border border-piedra-200 bg-white px-3.5 py-2.5 text-carbon focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil">
    </div>

    <?php if ($esEdicion): ?>
        <div>
            <label for="orden" class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Orden</label>
            <input type="number" id="orden" name="orden" min="1" required value="<?= e((string) $categoria['orden']) ?>"
                   class="w-28 rounded-lg border border-piedra-200 bg-white px-3.5 py-2.5 text-carbon focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil">
            <p class="mt-1 text-xs text-piedra-500 dark:text-marfil/50">Define en qué posición aparece en los selectores.</p>
        </div>
    <?php endif; ?>

    <div class="flex items-center gap-3">
        <button type="submit" class="rounded-full bg-marino-600 px-6 py-2.5 text-sm font-semibold text-white hover:bg-marino-700">
            <?= $esEdicion ? 'Guardar cambios' : 'Crear categoría' ?>
        </button>
        <a href="<?= e(route('admin.categoriasBlog.index')) ?>" class="text-sm font-semibold text-carbon/70 hover:text-carbon dark:text-marfil/70 dark:hover:text-marfil">Cancelar</a>
    </div>
</form>
