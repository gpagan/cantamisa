<?php
/**
 * @var array<int, array<string, mixed>> $documentos
 */
?>
<section class="mx-auto max-w-5xl px-4 py-10 md:px-6">
    <span class="inline-flex items-center gap-2 text-sm font-semibold text-oro-600 dark:text-oro-300">
        <?= icon('llaves', 'size-4') ?> Magisterio y recursos
    </span>
    <h1 class="mt-2 font-display text-2xl font-bold text-marino-700 dark:text-marfil md:text-3xl">Documentos de la Iglesia</h1>
    <p class="mt-2 max-w-xl text-carbon/70 dark:text-marfil/70">La base magisterial de por qué cantamos así en la Misa.</p>

    <?php if ($documentos === []): ?>
        <p class="mt-8 text-sm text-piedra-500 dark:text-marfil/50">Todavía no hay documentos cargados.</p>
    <?php else: ?>
        <ul class="mt-8 divide-y divide-piedra-200 dark:divide-white/10">
            <?php foreach ($documentos as $documento): ?>
                <li class="flex flex-wrap items-center gap-4 py-5">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-marino-50 text-marino-600 dark:bg-white/10 dark:text-marfil/70">
                        <?= icon('libro', 'size-5') ?>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="font-display font-semibold text-carbon dark:text-marfil"><?= e($documento['titulo']) ?></p>
                        <?php if ($documento['descripcion'] !== null): ?>
                            <p class="mt-1 text-sm text-carbon/70 dark:text-marfil/70"><?= e($documento['descripcion']) ?></p>
                        <?php endif; ?>
                        <p class="mt-1 text-xs text-piedra-500 dark:text-marfil/50">
                            <?= e(etiquetaTipoDocumento((string) $documento['extension'])) ?> ·
                            <?= e(fechaEnEspanol(substr((string) $documento['created_at'], 0, 10), false)) ?>
                        </p>
                    </div>
                    <a href="<?= e(route('media.mostrar', ['ulid' => $documento['archivo']])) ?>" target="_blank" rel="noopener"
                       class="inline-flex shrink-0 items-center gap-1.5 rounded-full border border-piedra-200 px-4 py-2 text-sm font-semibold text-marino-600 hover:border-marino-300 hover:bg-marino-50 dark:border-white/15 dark:text-oro-300 dark:hover:bg-white/5">
                        <?= icon('descargar', 'size-4') ?> Ver / descargar
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
