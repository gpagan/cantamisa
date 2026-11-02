<?php
/**
 * Listado de categorías del blog.
 *
 * Sigue la misma lengua gráfica del listado de artículos y de /blog: hero
 * marino con acento dorado, cifras de uso, buscador y tarjetas con la
 * identidad de cada categoría. El número grande es su orden en los selectores
 * y el distintivo de la derecha, cuántos artículos la usan.
 *
 * @var array<int, array<string, mixed>> $categorias
 * @var ?string $busqueda
 * @var int $totalGeneral
 * @var array{totalCategorias: int, categoriasEnUso: int, articulosClasificados: int} $resumen
 */
$cifras = [
    ['etiqueta' => 'Categorías', 'icono' => 'carpeta', 'total' => $resumen['totalCategorias']],
    ['etiqueta' => 'En uso', 'icono' => 'insignia-verificado', 'total' => $resumen['categoriasEnUso']],
    ['etiqueta' => 'Artículos clasificados', 'icono' => 'documento', 'total' => $resumen['articulosClasificados']],
];
?>

<div class="mx-auto max-w-6xl">

    <!-- Cabecera: el hero marino/dorado del blog, en versión de trabajo -->
    <section class="halo-dorado relative isolate overflow-hidden rounded-3xl border border-marino-800 bg-marino-900 p-6 text-white md:p-8" style="background-color: #04263A;">
        <div class="flex flex-wrap items-start justify-between gap-5">
            <div class="min-w-0 max-w-2xl">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-oro-400/40 bg-oro-500/20 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-oro-300">
                    <?= icon('carpeta', 'size-3.5') ?>
                    Contenido · Blog
                </span>
                <h1 class="mt-4 font-display text-3xl font-black leading-tight tracking-tight md:text-4xl">Categorías del blog</h1>
                <p class="mt-2 text-sm leading-relaxed text-marfil/70 md:text-base">
                    Cada artículo se clasifica en una sola categoría. El orden define cómo aparecen
                    en los selectores del panel y en los filtros de <span class="font-semibold text-marfil/90">/blog</span>.
                </p>
            </div>

            <a href="<?= e(route('admin.categoriasBlog.crear')) ?>"
               class="inline-flex w-full shrink-0 items-center justify-center gap-2 rounded-full bg-oro-500 px-5 py-2.5 text-sm font-bold text-marino-950 shadow-lg shadow-marino-950/30 transition-colors hover:bg-oro-400 focus-visible:ring-2 focus-visible:ring-oro-200 focus-visible:outline-none sm:w-auto">
                <span aria-hidden="true" class="text-base leading-none">+</span>
                Nueva categoría
            </a>
        </div>

        <!-- Cifras de uso del catálogo -->
        <div class="mt-6 grid gap-3 sm:grid-cols-3">
            <?php foreach ($cifras as $cifra): ?>
                <div class="flex items-center gap-3 rounded-2xl border border-white/10 bg-white/5 px-4 py-3.5">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-white/10 text-oro-300">
                        <?= icon($cifra['icono'], 'size-[18px]') ?>
                    </span>
                    <span class="min-w-0">
                        <span class="block font-display text-2xl font-bold leading-none"><?= e((string) $cifra['total']) ?></span>
                        <span class="mt-1 block truncate text-xs font-semibold text-marfil/70"><?= e($cifra['etiqueta']) ?></span>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Buscador -->
    <div class="mt-6 overflow-hidden rounded-2xl border border-piedra-200 bg-white dark:border-white/10 dark:bg-white/[0.03]">
        <form action="<?= e(route('admin.categoriasBlog.index')) ?>" method="get" class="flex flex-wrap items-center gap-3 px-5 py-4" role="search">
            <label class="relative min-w-52 flex-1">
                <span class="sr-only">Buscar categoría</span>
                <?= icon('buscar', 'pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-piedra-400 dark:text-marfil/40') ?>
                <input type="search" name="q" value="<?= e($busqueda ?? '') ?>" placeholder="Buscar por nombre…"
                       class="w-full rounded-full border border-piedra-200 bg-white py-2 pl-10 pr-4 text-sm text-carbon placeholder:text-piedra-500 focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil dark:placeholder:text-marfil/50">
            </label>

            <button type="submit"
                    class="rounded-full border border-piedra-200 px-4 py-2 text-sm font-semibold text-carbon transition-colors hover:bg-carbon/5 dark:border-white/15 dark:text-marfil dark:hover:bg-white/10">
                Filtrar
            </button>
        </form>
    </div>

    <!-- Resultados -->
    <div class="mt-6">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2 px-1">
            <p class="text-sm text-piedra-500 dark:text-marfil/50">
                <span class="font-semibold text-carbon dark:text-marfil"><?= count($categorias) ?></span>
                de <?= $totalGeneral ?> <?= $totalGeneral === 1 ? 'categoría' : 'categorías' ?>
                <?php if ($busqueda !== null): ?>
                    · resultados para «<span class="font-semibold text-carbon dark:text-marfil"><?= e($busqueda) ?></span>»
                <?php endif; ?>
            </p>
            <?php if ($busqueda !== null): ?>
                <a href="<?= e(route('admin.categoriasBlog.index')) ?>"
                   class="inline-flex items-center gap-1.5 text-sm font-semibold text-marino-600 hover:underline dark:text-oro-300">
                    <?= icon('x', 'size-3.5') ?>
                    Quitar filtro
                </a>
            <?php endif; ?>
        </div>

        <?php if ($categorias === []): ?>
            <div class="rounded-3xl border border-dashed border-piedra-300 bg-white px-6 py-14 text-center dark:border-white/15 dark:bg-white/[0.03]">
                <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-marino-600/10 text-marino-600 dark:bg-oro-500/15 dark:text-oro-300">
                    <?= icon('carpeta', 'size-6') ?>
                </span>
                <h2 class="mt-4 font-display text-lg font-bold text-marino-700 dark:text-marfil">
                    <?= $busqueda !== null ? 'Ninguna categoría coincide con esa búsqueda' : 'Todavía no hay categorías' ?>
                </h2>
                <p class="mx-auto mt-1 max-w-md text-sm text-carbon/70 dark:text-marfil/70">
                    <?= $busqueda !== null
                        ? 'Prueba con otro nombre o quita el filtro para ver el catálogo completo.'
                        : 'Crea la primera para poder clasificar los artículos de la Escuela de música litúrgica.' ?>
                </p>
                <div class="mt-5">
                    <?php if ($busqueda !== null): ?>
                        <a href="<?= e(route('admin.categoriasBlog.index')) ?>"
                           class="inline-flex items-center gap-1.5 rounded-full border border-piedra-200 px-4 py-2 text-sm font-semibold text-marino-600 transition-colors hover:bg-carbon/5 dark:border-white/15 dark:text-oro-300 dark:hover:bg-white/5">
                            Quitar filtro
                        </a>
                    <?php else: ?>
                        <a href="<?= e(route('admin.categoriasBlog.crear')) ?>"
                           class="inline-flex items-center gap-2 rounded-full bg-marino-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-marino-700">
                            <span aria-hidden="true" class="text-base leading-none">+</span>
                            Crear la primera categoría
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <ul class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <?php foreach ($categorias as $categoria): ?>
                    <?php
                    $totalArticulos = (int) ($categoria['total_articulos'] ?? 0);
                    $enUso = $totalArticulos > 0;
                    $slug = (string) $categoria['slug'];
                    $orden = (int) $categoria['orden'];
                    $enlaceBlog = route('blog.index') . '?categoria=' . urlencode($slug);
                    $mensajeConfirmacion = $enUso
                        ? '«' . $categoria['nombre'] . '» tiene ' . $totalArticulos . ' '
                            . ($totalArticulos === 1 ? 'artículo asignado' : 'artículos asignados')
                            . '. Primero cámbialos de categoría para poder eliminarla.'
                        : '¿Eliminar «' . $categoria['nombre'] . '»?';
                    ?>
                    <li class="h-full">
                        <article class="group flex h-full flex-col rounded-3xl border border-piedra-200/90 bg-white p-5 shadow-2xs transition-all duration-200 hover:-translate-y-0.5 hover:border-oro-400/70 hover:shadow-lg motion-reduce:transition-none motion-reduce:hover:translate-y-0 dark:border-white/10 dark:bg-white/[0.04] dark:hover:border-oro-400/50 dark:hover:bg-white/[0.07]">

                            <div class="flex items-start gap-3">
                                <!-- Orden en los selectores -->
                                <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-marino-600/10 font-display text-sm font-bold text-marino-600 ring-1 ring-inset ring-marino-600/10 dark:bg-oro-500/15 dark:text-oro-300 dark:ring-oro-400/20"
                                      title="Orden <?= e((string) $orden) ?> en los selectores">
                                    <?= e(sprintf('%02d', $orden)) ?>
                                </span>

                                <div class="min-w-0 flex-1">
                                    <h2 class="font-display text-base font-bold leading-snug text-carbon dark:text-marfil">
                                        <a href="<?= e(route('admin.categoriasBlog.editar', ['id' => $categoria['id']])) ?>"
                                           class="transition-colors hover:text-marino-600 focus-visible:ring-2 focus-visible:ring-marino-500/40 focus-visible:outline-none dark:hover:text-oro-300">
                                            <?= e($categoria['nombre']) ?>
                                        </a>
                                    </h2>
                                    <p class="mt-1 flex items-center gap-1.5 text-[11px] text-piedra-500 dark:text-marfil/50">
                                        <?= icon('etiqueta', 'size-3 shrink-0') ?>
                                        <span class="truncate font-acorde"><?= e($slug) ?></span>
                                    </p>
                                </div>

                                <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold <?= $enUso
                                    ? 'bg-lit-verde/15 text-lit-verde dark:bg-lit-verde/20 dark:text-[#8FD08F]'
                                    : 'bg-piedra-100 text-piedra-500 dark:bg-white/10 dark:text-marfil/50' ?>">
                                    <?= e((string) $totalArticulos) ?> <?= $totalArticulos === 1 ? 'artículo' : 'artículos' ?>
                                </span>
                            </div>

                            <div class="mt-auto flex flex-wrap items-center gap-2 border-t border-piedra-100 pt-4 dark:border-white/10">
                                <?php if ($enUso): ?>
                                    <a href="<?= e($enlaceBlog) ?>" target="_blank" rel="noopener"
                                       class="mr-auto inline-flex items-center gap-1.5 text-xs font-semibold text-marino-600 transition-colors hover:underline dark:text-oro-300">
                                        <?= icon('enlace', 'size-3.5') ?>
                                        Ver en el blog
                                    </a>
                                <?php else: ?>
                                    <span class="mr-auto inline-flex items-center gap-1.5 text-xs text-piedra-400 dark:text-marfil/40">
                                        <?= icon('pluma', 'size-3.5') ?>
                                        Sin artículos todavía
                                    </span>
                                <?php endif; ?>

                                <a href="<?= e(route('admin.categoriasBlog.editar', ['id' => $categoria['id']])) ?>"
                                   class="inline-flex items-center gap-1.5 rounded-full bg-marino-600 px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-marino-700">
                                    <?= icon('pluma', 'size-3.5') ?>
                                    Editar
                                </a>

                                <form action="<?= e(route('admin.categoriasBlog.eliminar', ['id' => $categoria['id']])) ?>" method="post"
                                      onsubmit="return confirm('<?= e(addslashes($mensajeConfirmacion)) ?>');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="_method" value="DELETE">
                                    <button type="submit" aria-label="Eliminar <?= e((string) $categoria['nombre']) ?>"
                                            title="<?= $enUso ? 'Tiene artículos asignados: no se puede eliminar' : 'Eliminar categoría' ?>"
                                            class="inline-flex items-center gap-1.5 rounded-full border border-lit-rojo/40 px-3.5 py-2 text-xs font-semibold text-lit-rojo transition-colors hover:bg-lit-rojo/10 dark:text-[#F09A94]">
                                        <?= icon('x', 'size-3.5') ?>
                                        Eliminar
                                    </button>
                                </form>
                            </div>
                        </article>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</div>
