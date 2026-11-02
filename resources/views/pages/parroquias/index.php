<?php
/**
 * @var array<int, array<string, mixed>> $parroquias
 */
?>
<section class="mx-auto max-w-5xl px-4 py-10 md:px-6">
    <h1 class="font-display text-2xl font-bold text-marino-700 dark:text-marfil md:text-3xl">Parroquias</h1>
    <p class="mt-2 max-w-xl text-carbon/70 dark:text-marfil/70">Horarios de misa, sacramentos y actividades de cada parroquia.</p>

    <?php if ($parroquias === []): ?>
        <p class="mt-8 text-sm text-piedra-500 dark:text-marfil/50">Todavía no hay parroquias publicadas.</p>
    <?php else: ?>
        <ul class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($parroquias as $parroquia): ?>
                <li>
                    <a href="/<?= e($parroquia['slug']) ?>"
                       class="group flex h-full flex-col overflow-hidden rounded-2xl border border-piedra-200 bg-white shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-marino-300 hover:shadow-md focus-visible:ring-2 focus-visible:ring-marino-500/40 focus-visible:outline-none motion-reduce:transition-none motion-reduce:hover:translate-y-0 dark:border-white/10 dark:bg-marino-900/50 dark:hover:border-marino-300/40 dark:hover:shadow-md">
                        <div class="relative aspect-[16/9] w-full shrink-0 overflow-hidden bg-piedra-100 dark:bg-white/5">
                            <?php if ($parroquia['portada'] !== null): ?>
                                <img src="<?= e(route('media.mostrar', ['ulid' => $parroquia['portada']])) ?>" alt=""
                                     class="h-full w-full object-cover" loading="lazy">
                            <?php endif; ?>
                        </div>
                        <div class="flex flex-1 flex-col p-5">
                            <p class="font-display text-lg font-bold text-carbon group-hover:text-marino-600 dark:text-marfil dark:group-hover:text-oro-300"><?= e($parroquia['nombre']) ?></p>
                            <?php if ($parroquia['diocesis'] !== null): ?>
                                <p class="mt-1 text-sm text-carbon/70 dark:text-marfil/70"><?= e($parroquia['diocesis']) ?></p>
                            <?php endif; ?>
                            <?php if ($parroquia['pais_nombre'] !== null): ?>
                                <p class="mt-2 text-xs text-piedra-500 dark:text-marfil/50"><?= pais_con_bandera($parroquia['pais_nombre'], $parroquia['pais_iso2']) ?></p>
                            <?php endif; ?>
                        </div>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
