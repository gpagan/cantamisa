<?php
/**
 * @var array<int, array<string, mixed>> $avatares
 */
?>
<div>
    <h1 class="font-display text-2xl font-bold text-marino-700 dark:text-marfil">Avatares</h1>
    <p class="mt-1 max-w-xl text-sm text-carbon/70 dark:text-marfil/70">
        Imágenes predeterminadas que los usuarios pueden elegir en /perfil.
    </p>
</div>

<form action="<?= e(route('admin.avatares.guardar')) ?>" method="post" enctype="multipart/form-data" class="mt-6 flex flex-wrap items-center gap-3">
    <?= csrf_field() ?>
    <input type="file" name="archivo" accept="image/jpeg,image/png,image/webp" required
           class="block text-sm text-carbon file:mr-4 file:rounded-full file:border-0 file:bg-marino-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-marino-600 hover:file:bg-marino-100 dark:text-marfil dark:file:bg-white/10 dark:file:text-marfil/70">
    <button type="submit" class="shrink-0 rounded-full bg-marino-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-marino-700">
        Cargar avatar
    </button>
</form>
<p class="mt-2 text-xs text-piedra-500 dark:text-marfil/50">JPG, PNG o WEBP, máximo 5 MB.</p>

<?php if ($avatares === []): ?>
    <p class="mt-6 text-sm text-piedra-500 dark:text-marfil/50">Todavía no hay avatares cargados.</p>
<?php else: ?>
    <ul class="mt-6 flex flex-wrap gap-4">
        <?php foreach ($avatares as $avatar): ?>
            <li class="group relative size-20 shrink-0">
                <img src="<?= e(route('media.mostrar', ['ulid' => $avatar['archivo']])) ?>" alt="Avatar"
                     class="size-20 rounded-full border border-piedra-200 object-cover dark:border-white/10">
                <form action="<?= e(route('admin.avatares.eliminar', ['id' => $avatar['id']])) ?>" method="post"
                      onsubmit="return confirm('¿Eliminar este avatar?');"
                      class="absolute inset-0 flex items-center justify-center rounded-full bg-black/50 opacity-0 transition-opacity group-hover:opacity-100">
                    <?= csrf_field() ?>
                    <input type="hidden" name="_method" value="DELETE">
                    <button type="submit" class="flex size-8 items-center justify-center rounded-full bg-white/90 text-lit-rojo" aria-label="Eliminar avatar">
                        <?= icon('x', 'size-4') ?>
                    </button>
                </form>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
