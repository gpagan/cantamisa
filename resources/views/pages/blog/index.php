<?php
/**
 * Listado público del blog ("Escuela de música litúrgica").
 *
 * @var array<int, array<string, mixed>> $articulos ya filtrados por ArticuloRepository
 * @var array<int, array{nombre: string, slug: string, total: int}> $categorias
 * @var string $categoriaActiva slug de la categoría activa, o ''
 */
$total = count($articulos);
$hayFiltro = $categoriaActiva !== '';

$categoriaNombre = null;
foreach ($categorias as $categoria) {
    if ($categoria['slug'] === $categoriaActiva) {
        $categoriaNombre = $categoria['nombre'];
        break;
    }
}

/**
 * Enlace a /blog con la categoría indicada (null = todas). Se arma la query
 * a mano porque route() solo resuelve los marcadores de la ruta, no añade
 * parámetros de consulta.
 */
$enlace = static function (?string $categoriaSlug): string {
    return route('blog.index')
        . ($categoriaSlug !== null && $categoriaSlug !== '' ? '?categoria=' . urlencode($categoriaSlug) : '');
};
?>

<!-- HERO SOLEMNE DEL BLOG -->
<section class="relative isolate overflow-hidden bg-marino-900 text-white halo-dorado border-b border-white/10" style="background-color: #04263A;">
    <div class="mx-auto max-w-6xl px-4 pt-10 pb-12 md:px-6 md:pt-14 md:pb-16">

        <!-- Breadcrumb sutil -->
        <nav class="mb-4 flex items-center gap-2 text-xs text-marfil/60" aria-label="Miga de pan">
            <a href="<?= e(route('home')) ?>" class="hover:text-oro-300 transition-colors">Inicio</a>
            <span>/</span>
            <span class="text-oro-300 font-semibold" aria-current="page">Blog</span>
        </nav>

        <div class="max-w-3xl">
            <div class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3.5 py-1 text-xs font-semibold text-white backdrop-blur-md shadow-xs">
                <?= icon('graduacion', 'size-3.5 text-oro-300') ?>
                <span>Escuela de música litúrgica</span>
            </div>

            <h1 class="mt-4 font-display text-3xl font-extrabold tracking-tight text-white sm:text-4xl md:text-5xl leading-tight">
                Formación práctica<br>
                <span class="bg-gradient-to-r from-oro-300 via-oro-400 to-amber-200 bg-clip-text text-transparent">para el servicio del altar.</span>
            </h1>

            <p class="mt-3 text-sm sm:text-base text-marfil/80 leading-relaxed max-w-2xl">
                Técnica musical, espiritualidad y sentido litúrgico: lecturas para quienes ponen
                su música y su corazón <strong>al servicio de la Misa</strong>.
            </p>
        </div>

        <!-- Filtro por categoría -->
        <?php if ($categorias !== []): ?>
            <div class="mt-8 flex flex-wrap items-center gap-2" role="group" aria-label="Filtrar por categoría">
                <span class="mr-1 text-xs font-semibold uppercase tracking-wider text-marfil/60">Categoría:</span>

                <a href="<?= e($enlace(null)) ?>"
                   class="rounded-full border px-3 py-1 text-xs font-medium transition-all <?= !$hayFiltro
                       ? 'border-oro-400 bg-oro-500/20 text-oro-300'
                       : 'border-white/20 bg-white/10 text-white hover:border-oro-400 hover:bg-oro-500/20 hover:text-oro-300' ?>">
                    Todas
                </a>

                <?php foreach ($categorias as $categoria): ?>
                    <?php $activa = $categoriaActiva === $categoria['slug']; ?>
                    <a href="<?= e($enlace($categoria['slug'])) ?>"
                       class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-medium transition-all <?= $activa
                           ? 'border-oro-400 bg-oro-500/20 text-oro-300'
                           : 'border-white/20 bg-white/10 text-white hover:border-oro-400 hover:bg-oro-500/20 hover:text-oro-300' ?>">
                        <?= e($categoria['nombre']) ?>
                        <span class="<?= $activa ? 'text-oro-300/80' : 'text-marfil/50' ?>">· <?= e((string) $categoria['total']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <p class="mt-6 text-xs text-marfil/70">
            <?= $total === 1 ? '1 entrada' : $total . ' entradas' ?><?= $categoriaNombre !== null ? ' en «' . e($categoriaNombre) . '»' : ' publicadas' ?>
        </p>

    </div>
</section>

<!-- ENTRADAS DEL BLOG -->
<section class="mx-auto max-w-6xl px-4 py-12 md:px-6 md:py-16">
    <?php if ($articulos === []): ?>
        <div class="rounded-3xl border border-dashed border-piedra-300 bg-piedra-50/50 py-16 text-center dark:border-white/20 dark:bg-white/[0.02]">
            <div class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-piedra-200/70 text-piedra-500 dark:bg-white/10 dark:text-marfil/50">
                <?= icon('libro', 'size-7') ?>
            </div>
            <h2 class="mt-4 font-display text-lg font-bold text-carbon dark:text-marfil">
                <?= $hayFiltro ? 'No hay entradas en esta categoría' : 'El blog está en preparación' ?>
            </h2>
            <p class="mx-auto mt-2 max-w-md text-xs sm:text-sm text-piedra-500 dark:text-marfil/60">
                <?php if ($hayFiltro): ?>
                    Todavía no hemos publicado artículos de «<?= e($categoriaNombre ?? $categoriaActiva) ?>». Explora el resto del blog.
                <?php else: ?>
                    Cuando publiquemos artículos de formación musical y litúrgica, aparecerán aquí.
                <?php endif; ?>
            </p>
            <?php if ($hayFiltro): ?>
                <a href="<?= e(route('blog.index')) ?>"
                   class="mt-5 inline-flex items-center gap-1.5 rounded-full bg-marino-600 px-5 py-2 text-xs font-semibold text-white hover:bg-marino-700 transition-colors">
                    Ver todas las entradas
                </a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <ul class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3" id="blog-grid">
            <?php foreach ($articulos as $articulo): ?>
                <li class="h-full">
                    <article class="h-full">
                        <a href="<?= e(route('blog.show', ['slug' => $articulo['slug']])) ?>"
                           class="group relative flex h-full flex-col overflow-hidden rounded-3xl border border-piedra-200/90 bg-white shadow-2xs transition-all duration-200 hover:-translate-y-1.5 hover:border-oro-400/80 hover:shadow-xl focus-visible:ring-2 focus-visible:ring-marino-500/40 focus-visible:outline-none motion-reduce:transition-none motion-reduce:hover:translate-y-0 dark:border-white/10 dark:bg-white/[0.04] dark:hover:border-oro-400/50 dark:hover:bg-white/[0.07]">

                            <!-- Portada -->
                            <div class="relative aspect-[16/9] w-full shrink-0 overflow-hidden bg-gradient-to-br from-marino-100 to-marino-50 dark:from-white/[0.06] dark:to-white/[0.02]">
                                <?php if ($articulo['portada'] !== null): ?>
                                    <img src="<?= e(route('media.mostrar', ['ulid' => $articulo['portada']])) ?>" alt=""
                                         class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                                         loading="lazy" width="800" height="450">
                                <?php else: ?>
                                    <span class="flex h-full w-full items-center justify-center text-marino-300 dark:text-white/20">
                                        <?= icon('libro', 'size-12') ?>
                                    </span>
                                <?php endif; ?>

                                <?php if ($articulo['categoria'] !== null): ?>
                                    <span class="absolute left-3 top-3 rounded-full bg-white/95 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider text-marino-700 shadow-xs backdrop-blur dark:bg-marino-950/85 dark:text-oro-300">
                                        <?= e($articulo['categoria']) ?>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <div class="flex flex-1 flex-col p-5 md:p-6">
                                <h2 class="font-display text-base font-bold leading-snug text-carbon transition-colors group-hover:text-marino-600 dark:text-marfil dark:group-hover:text-oro-300 line-clamp-2">
                                    <?= e($articulo['titulo']) ?>
                                </h2>

                                <?php if ($articulo['resumen'] !== null && $articulo['resumen'] !== ''): ?>
                                    <p class="mt-2 line-clamp-3 text-sm text-carbon/70 dark:text-marfil/70"><?= e($articulo['resumen']) ?></p>
                                <?php endif; ?>

                                <div class="mt-auto flex items-center justify-between border-t border-piedra-100 pt-4 text-xs dark:border-white/10">
                                    <span class="inline-flex items-center gap-1.5 text-piedra-500 dark:text-marfil/50">
                                        <?= icon('calendario', 'size-3.5') ?>
                                        <?= e(fechaEnEspanol(substr((string) $articulo['publicado_at'], 0, 10), false)) ?>
                                    </span>

                                    <span class="inline-flex items-center gap-1 font-bold text-marino-600 transition-transform group-hover:translate-x-1 dark:text-oro-300">
                                        Leer <?= icon('chevron-derecha', 'size-3.5') ?>
                                    </span>
                                </div>
                            </div>

                        </a>
                    </article>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
