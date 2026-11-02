<?php
/**
 * @var array<int, array<string, mixed>> $cancioneros
 */
?>
<section class="mx-auto max-w-3xl px-4 py-10 md:px-6">
    <div class="flex items-center justify-between gap-3">
        <div>
            <h1 class="font-display text-2xl font-bold text-marino-700 dark:text-marfil">Mis cancioneros</h1>
            <p class="mt-1 text-sm text-carbon/70 dark:text-marfil/70">Armá tu propia lista de cantos y compartila por WhatsApp, enlace o código QR.</p>
        </div>
        <a href="<?= e(route('cancioneros.crear')) ?>" class="shrink-0 rounded-full bg-marino-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-marino-700">
            Nuevo cancionero
        </a>
    </div>

    <?php if ($cancioneros === []): ?>
        <p class="mt-10 text-sm text-piedra-500 dark:text-marfil/50">Todavía no creaste ningún cancionero.</p>
    <?php else: ?>
        <ul class="mt-8 divide-y divide-piedra-200 border-y border-piedra-200 dark:divide-white/10 dark:border-white/10">
            <?php foreach ($cancioneros as $cancionero): ?>
                <li class="flex flex-wrap items-center gap-4 py-4">
                    <div class="min-w-0 flex-1">
                        <p class="font-display font-semibold text-carbon dark:text-marfil"><?= e($cancionero['titulo']) ?></p>
                        <p class="mt-1 text-sm text-carbon/70 dark:text-marfil/70">
                            <?= e(fechaEnEspanol($cancionero['fecha_celebracion'], false)) ?> ·
                            <?= (int) $cancionero['total_cantos'] === 1 ? '1 canto' : $cancionero['total_cantos'] . ' cantos' ?>
                        </p>
                    </div>

                    <a href="<?= e(route('listas.show', ['ulid' => $cancionero['ulid']])) ?>" target="_blank" rel="noopener"
                       class="shrink-0 text-sm font-semibold text-marino-600 hover:underline dark:text-oro-300">Ver</a>
                    <a href="<?= e(route('cancioneros.editar', ['id' => $cancionero['id']])) ?>" class="shrink-0 text-sm font-semibold text-marino-600 hover:underline dark:text-oro-300">Editar</a>

                    <form action="<?= e(route('cancioneros.eliminar', ['id' => $cancionero['id']])) ?>" method="post"
                          onsubmit="return confirm('¿Eliminar «<?= e(addslashes($cancionero['titulo'])) ?>»?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="_method" value="DELETE">
                        <button type="submit" class="shrink-0 text-sm font-semibold text-lit-rojo hover:underline">Eliminar</button>
                    </form>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
