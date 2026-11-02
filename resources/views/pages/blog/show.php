<?php
/**
 * Entrada del blog: hero con la identidad del artículo y el cuerpo en prosa.
 *
 * @var array<string, mixed> $articulo
 */
$urlArticulo = rtrim(config('app.url'), '/') . route('blog.show', ['slug' => $articulo['slug']]);
$urlWhatsapp = 'https://wa.me/?text=' . rawurlencode($articulo['titulo'] . ' — ' . $urlArticulo);
$fecha = fechaEnEspanol(substr((string) $articulo['publicado_at'], 0, 10));
?>

<!-- HERO DE LA ENTRADA -->
<section class="relative isolate overflow-hidden bg-marino-900 text-white halo-dorado border-b border-white/10" style="background-color: #04263A;">
    <div class="mx-auto max-w-3xl px-4 pt-8 pb-10 md:px-6 md:pt-12 md:pb-12">

        <!-- Migas de pan -->
        <nav class="mb-5 flex flex-wrap items-center gap-2 text-xs text-marfil/60" aria-label="Miga de pan">
            <a href="<?= e(route('home')) ?>" class="transition-colors hover:text-oro-300">Inicio</a>
            <span>/</span>
            <a href="<?= e(route('blog.index')) ?>" class="transition-colors hover:text-oro-300">Blog</a>
            <span>/</span>
            <span class="max-w-xs truncate font-semibold text-oro-300" aria-current="page"><?= e($articulo['titulo']) ?></span>
        </nav>

        <!-- Chips: categoría y fecha -->
        <div class="flex flex-wrap items-center gap-2">
            <?php if ($articulo['categoria'] !== null): ?>
                <?php if (!empty($articulo['categoria_slug'])): ?>
                    <a href="<?= e(route('blog.index') . '?categoria=' . urlencode((string) $articulo['categoria_slug'])) ?>"
                       class="inline-flex items-center gap-1.5 rounded-full border border-oro-400/40 bg-oro-500/20 px-3 py-1 text-xs font-bold uppercase tracking-wider text-oro-300 transition-colors hover:bg-oro-500/30">
                        <?= icon('graduacion', 'size-3.5') ?><?= e($articulo['categoria']) ?>
                    </a>
                <?php else: ?>
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-oro-400/40 bg-oro-500/20 px-3 py-1 text-xs font-bold uppercase tracking-wider text-oro-300">
                        <?= icon('graduacion', 'size-3.5') ?><?= e($articulo['categoria']) ?>
                    </span>
                <?php endif; ?>
            <?php endif; ?>

            <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-medium text-marfil/90">
                <?= icon('calendario', 'size-3.5 text-oro-300') ?><?= e($fecha) ?>
            </span>
        </div>

        <h1 class="mt-4 font-display text-3xl font-black leading-tight tracking-tight text-white sm:text-4xl">
            <?= e($articulo['titulo']) ?>
        </h1>

        <?php if ($articulo['resumen'] !== null && $articulo['resumen'] !== ''): ?>
            <p class="mt-3 text-sm leading-relaxed text-marfil/80 sm:text-base"><?= e($articulo['resumen']) ?></p>
        <?php endif; ?>

        <!-- Compartir -->
        <div class="mt-6 flex flex-wrap items-center gap-3" data-modulo="compartir" data-url="<?= e($urlArticulo) ?>">
            <button type="button" data-accion="copiar-enlace"
                    class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-4 py-2 text-sm font-semibold text-marfil transition-colors hover:bg-white/20 hover:text-white">
                <?= icon('enlace', 'size-4') ?>
                <span data-etiqueta-copiar>Copiar enlace</span>
            </button>
            <a href="<?= e($urlWhatsapp) ?>" target="_blank" rel="noopener"
               class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-4 py-2 text-sm font-semibold text-marfil transition-colors hover:bg-white/20 hover:text-white">
                <?= icon('compartir', 'size-4') ?>
                Compartir por WhatsApp
            </a>
        </div>

    </div>
</section>

<!-- CUERPO DEL ARTÍCULO -->
<article class="mx-auto max-w-3xl px-4 py-10 md:px-6 md:py-12">

    <?php if ($articulo['portada'] !== null): ?>
        <div class="aspect-[16/9] w-full overflow-hidden rounded-3xl border border-piedra-200/90 bg-piedra-100 shadow-2xs dark:border-white/10 dark:bg-white/5">
            <img src="<?= e(route('media.mostrar', ['ulid' => $articulo['portada']])) ?>" alt=""
                 class="h-full w-full object-cover" width="800" height="450">
        </div>
    <?php endif; ?>

    <?php if ($articulo['contenido'] !== null && trim((string) $articulo['contenido']) !== ''): ?>
        <div class="prosa-cantamisa mt-8"><?= \CantaMisa\Support\SanitizadorHtml::limpiar((string) $articulo['contenido']) ?></div>
    <?php else: ?>
        <p class="mt-8 rounded-2xl border border-dashed border-piedra-300 bg-piedra-50/50 px-6 py-8 text-center text-sm italic text-piedra-500 dark:border-white/20 dark:bg-white/[0.02] dark:text-marfil/50">
            Este artículo todavía no tiene contenido.
        </p>
    <?php endif; ?>

    <!-- Pie: volver al blog -->
    <div class="mt-10 flex flex-wrap items-center justify-between gap-3 border-t border-piedra-200 pt-6 dark:border-white/10">
        <a href="<?= e(route('blog.index')) ?>"
           class="inline-flex items-center gap-1.5 text-sm font-semibold text-marino-600 transition-colors hover:text-marino-700 dark:text-oro-300 dark:hover:text-oro-200">
            <?= icon('chevron-derecha', 'size-4 rotate-180') ?> Volver al blog
        </a>

        <?php if ($articulo['categoria'] !== null): ?>
            <span class="text-xs text-piedra-500 dark:text-marfil/50">
                Publicado en <span class="font-semibold text-carbon dark:text-marfil"><?= e($articulo['categoria']) ?></span>
            </span>
        <?php endif; ?>
    </div>

</article>

<script src="/assets/js/features/compartir.js"></script>
