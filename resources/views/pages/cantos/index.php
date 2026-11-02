<?php
/**
 * Catálogo público de cantos.
 *
 * @var array<int, array<string, mixed>> $cantos filas ya enriquecidas por CantoRepository::listarCatalogo
 * @var array<int, array{nombre: string, slug: string, total: int}> $momentos
 * @var string $busqueda
 * @var string $momentoActivo
 */
$total = count($cantos);
$momentoNormalizado = mb_strtolower(trim($momentoActivo));
$hayFiltros = $busqueda !== '' || $momentoActivo !== '';

/**
 * Enlace a /cantos conservando la búsqueda y, si se indica, cambiando el
 * momento litúrgico. `null` deja el catálogo sin filtro de momento.
 */
$enlace = static function (?string $momentoSlug) use ($busqueda): string {
    $parametros = [];

    if ($busqueda !== '') {
        $parametros['q'] = $busqueda;
    }

    if ($momentoSlug !== null && $momentoSlug !== '') {
        $parametros['momento'] = $momentoSlug;
    }

    return route('cantos.index') . ($parametros !== [] ? '?' . http_build_query($parametros) : '');
};
?>

<!-- HERO SOLEMNE DEL CATÁLOGO -->
<section class="relative isolate overflow-hidden bg-marino-900 text-white halo-dorado border-b border-white/10" style="background-color: #04263A;">
    <div class="mx-auto max-w-6xl px-4 pt-10 pb-12 md:px-6 md:pt-14 md:pb-16">

        <!-- Breadcrumb sutil -->
        <nav class="mb-4 flex items-center gap-2 text-xs text-marfil/60" aria-label="Miga de pan">
            <a href="<?= e(route('home')) ?>" class="hover:text-oro-300 transition-colors">Inicio</a>
            <span>/</span>
            <span class="text-oro-300 font-semibold" aria-current="page">Cantos</span>
        </nav>

        <div class="max-w-3xl">
            <div class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3.5 py-1 text-xs font-semibold text-white backdrop-blur-md shadow-xs">
                <?= icon('nota-musical', 'size-3.5 text-oro-300') ?>
                <span>Cantoral católico</span>
            </div>

            <h1 class="mt-4 font-display text-3xl font-extrabold tracking-tight text-white sm:text-4xl md:text-5xl leading-tight">
                Encuentra el canto<br>
                <span class="bg-gradient-to-r from-oro-300 via-oro-400 to-amber-200 bg-clip-text text-transparent">para cada momento de la Misa.</span>
            </h1>

            <p class="mt-3 text-sm sm:text-base text-marfil/80 leading-relaxed max-w-2xl">
                Letras, acordes y armonías <strong>originales de sus autores</strong>, ordenadas por momento
                litúrgico y tiempo del año. Busca por título, autor o un verso de la letra.
            </p>
        </div>

        <!-- Buscador spotlight -->
        <div class="mt-8 max-w-2xl">
            <form action="<?= e(route('cantos.index')) ?>" method="get" role="search">
                <?php if ($momentoActivo !== ''): ?>
                    <input type="hidden" name="momento" value="<?= e($momentoActivo) ?>">
                <?php endif; ?>
                <div class="relative flex items-center rounded-2xl border border-white/30 bg-white/95 p-1.5 shadow-[0_15px_35px_-10px_rgba(4,38,58,0.5)] backdrop-blur transition-all focus-within:border-oro-400 focus-within:ring-4 focus-within:ring-oro-400/25">
                    <span class="pointer-events-none pl-3.5 text-oro-600 dark:text-oro-500">
                        <?= icon('buscar', 'size-5') ?>
                    </span>
                    <input type="search" name="q" value="<?= e($busqueda) ?>"
                           placeholder="Busca por título, autor o letra («Pescador de hombres»)…"
                           autocomplete="off"
                           class="w-full bg-transparent px-3.5 py-2.5 text-sm sm:text-base text-carbon placeholder:text-piedra-500 focus:outline-none">

                    <?php if ($busqueda !== ''): ?>
                        <a href="<?= e($enlace($momentoActivo !== '' ? $momentoActivo : null)) ?>"
                           class="mr-1 flex size-8 shrink-0 items-center justify-center rounded-xl text-piedra-400 hover:bg-piedra-100 hover:text-carbon transition-colors"
                           title="Limpiar búsqueda">
                            <?= icon('x', 'size-4') ?>
                        </a>
                    <?php endif; ?>

                    <button type="submit"
                            class="inline-flex shrink-0 items-center gap-1.5 rounded-xl bg-marino-600 px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition-colors hover:bg-marino-700 active:scale-95">
                        <span>Buscar</span>
                    </button>
                </div>
            </form>

            <div class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 px-1 text-xs text-marfil/70">
                <span><?= $total === 1 ? '1 canto en el catálogo' : $total . ' cantos en el catálogo' ?></span>
                <?php if ($busqueda !== ''): ?>
                    <span class="text-oro-300">· Resultados para «<?= e($busqueda) ?>»</span>
                <?php elseif ($momentoActivo !== ''): ?>
                    <span class="text-oro-300">· Filtrado por momento litúrgico</span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Filtro por momento litúrgico -->
        <?php if ($momentos !== []): ?>
            <div class="mt-6 flex flex-wrap items-center gap-2" role="group" aria-label="Filtrar por momento litúrgico">
                <span class="mr-1 text-xs font-semibold uppercase tracking-wider text-marfil/60">Momento:</span>

                <a href="<?= e($enlace(null)) ?>"
                   class="rounded-full border px-3 py-1 text-xs font-medium transition-all <?= $momentoActivo === ''
                       ? 'border-oro-400 bg-oro-500/20 text-oro-300'
                       : 'border-white/20 bg-white/10 text-white hover:border-oro-400 hover:bg-oro-500/20 hover:text-oro-300' ?>">
                    Todos
                </a>

                <?php foreach ($momentos as $momento): ?>
                    <?php $activo = $momentoNormalizado === mb_strtolower($momento['slug'])
                        || $momentoNormalizado === mb_strtolower($momento['nombre']); ?>
                    <a href="<?= e($enlace($momento['slug'])) ?>"
                       class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-medium transition-all <?= $activo
                           ? 'border-oro-400 bg-oro-500/20 text-oro-300'
                           : 'border-white/20 bg-white/10 text-white hover:border-oro-400 hover:bg-oro-500/20 hover:text-oro-300' ?>">
                        <?= e($momento['nombre']) ?>
                        <span class="<?= $activo ? 'text-oro-300/80' : 'text-marfil/50' ?>">· <?= e((string) $momento['total']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </div>
</section>

<!-- RESULTADOS DEL CATÁLOGO -->
<section class="mx-auto max-w-6xl px-4 py-12 md:px-6 md:py-16">
    <?php if ($cantos === []): ?>
        <div class="rounded-3xl border border-dashed border-piedra-300 bg-piedra-50/50 py-16 text-center dark:border-white/20 dark:bg-white/[0.02]">
            <div class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-piedra-200/70 text-piedra-500 dark:bg-white/10 dark:text-marfil/50">
                <?= icon('buscar', 'size-7') ?>
            </div>
            <h2 class="mt-4 font-display text-lg font-bold text-carbon dark:text-marfil">
                <?= $hayFiltros ? 'No encontramos cantos' : 'El catálogo está en preparación' ?>
            </h2>
            <p class="mx-auto mt-2 max-w-md text-xs sm:text-sm text-piedra-500 dark:text-marfil/60">
                <?php if ($busqueda !== ''): ?>
                    No hay coincidencias para «<?= e($busqueda) ?>»<?= $momentoActivo !== '' ? ' en ese momento litúrgico' : '' ?>.
                    Prueba con otro título, autor o verso de la letra.
                <?php elseif ($momentoActivo !== ''): ?>
                    Todavía no hay cantos publicados para este momento litúrgico. Explora el resto del catálogo.
                <?php else: ?>
                    Cuando los autores publiquen y verifiquen sus obras, aparecerán aquí ordenadas por momento litúrgico.
                <?php endif; ?>
            </p>
            <?php if ($hayFiltros): ?>
                <a href="<?= e(route('cantos.index')) ?>"
                   class="mt-5 inline-flex items-center gap-1.5 rounded-full bg-marino-600 px-5 py-2 text-xs font-semibold text-white hover:bg-marino-700 transition-colors">
                    Ver todo el catálogo
                </a>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <ul class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4" id="catalogo-cantos">
            <?php foreach ($cantos as $canto): ?>
                <li class="h-full">
                    <a href="<?= e(route('cantos.show', ['slug' => $canto['slug']])) ?>"
                       class="group relative flex h-full flex-col rounded-2xl border border-piedra-200/80 bg-white p-5 shadow-2xs transition-all duration-200 hover:-translate-y-1.5 hover:border-oro-400/80 hover:shadow-xl dark:border-white/10 dark:bg-white/[0.04] dark:hover:border-oro-400/50 dark:hover:bg-white/[0.07]">

                        <!-- Isotipo de fondo muy tenue -->
                        <img src="/assets/img/brand/isotipo-cantamisa.png" alt="" aria-hidden="true"
                             class="pointer-events-none absolute bottom-3 right-3 size-7 opacity-[0.05] dark:opacity-[0.08] transition-opacity group-hover:opacity-15">

                        <div class="flex items-start justify-between gap-2">
                            <span class="rounded-full bg-marino-50 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wider text-marino-700 dark:bg-white/10 dark:text-oro-300">
                                <?= e($canto['momentos'][0] ?? 'Canto') ?>
                            </span>

                            <div class="flex shrink-0 items-center gap-1">
                                <?php if ($canto['versiones']['oficial']): ?>
                                    <span class="inline-flex items-center gap-1 rounded-full border border-oro-500/20 bg-oro-50 px-2.5 py-0.5 text-[11px] font-semibold text-oro-700 dark:bg-oro-500/15 dark:text-oro-300">
                                        <?= icon('insignia-verificado', 'size-3') ?> Oficial
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Título -->
                        <h2 class="mt-3.5 font-display text-base font-bold text-carbon transition-colors group-hover:text-marino-600 dark:text-marfil dark:group-hover:text-oro-300 leading-snug">
                            <?= e($canto['titulo']) ?>
                        </h2>

                        <?php if ($canto['citaBiblica'] !== null && $canto['citaBiblica'] !== ''): ?>
                            <p class="mt-1.5 flex items-center gap-1 text-[11px] font-acorde text-piedra-500 dark:text-marfil/50">
                                <?= icon('libro', 'size-3 text-oro-600 dark:text-oro-300') ?>
                                <?= e($canto['citaBiblica']) ?>
                            </p>
                        <?php endif; ?>

                        <!-- Autor -->
                        <div class="mt-2.5 flex items-center gap-2">
                            <?php if ($canto['autorFoto'] !== null): ?>
                                <img src="<?= e(route('media.mostrar', ['ulid' => $canto['autorFoto']])) ?>" alt="<?= e($canto['autor']) ?>"
                                     class="size-6 shrink-0 rounded-full object-cover" loading="lazy" width="24" height="24">
                            <?php else: ?>
                                <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-marino-100 font-display text-[10px] font-bold text-marino-600 dark:bg-white/10 dark:text-marfil">
                                    <?= e(mb_substr($canto['autor'], 0, 1)) ?>
                                </span>
                            <?php endif; ?>
                            <p class="truncate text-xs text-piedra-500 dark:text-marfil/60"><?= e($canto['autor']) ?></p>
                        </div>

                        <!-- Pie: tono y favoritos -->
                        <div class="relative mt-auto flex items-center justify-between gap-2 border-t border-piedra-100 pt-3.5 dark:border-white/10">
                            <span class="font-acorde text-xs font-bold text-oro-700 dark:text-oro-300 bg-oro-50/70 dark:bg-oro-500/10 px-2 py-0.5 rounded">
                                <?= $canto['tono'] !== '' ? 'Tono ' . e($canto['tono']) : 'Con acordes' ?>
                            </span>
                            <span class="flex items-center gap-1 text-xs text-piedra-400 dark:text-marfil/40">
                                <?= icon('corazon', 'size-3.5 text-red-500/80') ?>
                                <?= e((string) $canto['totalMeGusta']) ?>
                            </span>
                        </div>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
