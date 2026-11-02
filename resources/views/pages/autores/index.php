<?php
/**
 * @var array<int, \CantaMisa\Models\Autor> $autores
 * @var int $total
 * @var int $pagina
 * @var int $porPagina
 * @var string|null $busqueda
 */
$totalPaginas = (int) ceil($total / $porPagina);
$qs = $busqueda !== null && $busqueda !== '' ? '?q=' . urlencode($busqueda) . '&' : '?';
?>

<!-- HERO SOLEMNE DE AUTORES -->
<section class="relative isolate overflow-hidden bg-marino-900 text-white halo-dorado border-b border-white/10" style="background-color: #04263A;">
    <div class="mx-auto max-w-6xl px-4 pt-10 pb-12 md:px-6 md:pt-14 md:pb-16">
        
        <!-- Breadcrumb sutil -->
        <nav class="mb-4 flex items-center gap-2 text-xs text-marfil/60" aria-label="Miga de pan">
            <a href="<?= e(route('home')) ?>" class="hover:text-oro-300 transition-colors">Inicio</a>
            <span>/</span>
            <span class="text-oro-300 font-semibold" aria-current="page">Autores</span>
        </nav>

        <div class="max-w-3xl">
            <div class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3.5 py-1 text-xs font-semibold text-white backdrop-blur-md shadow-xs">
                <?= icon('insignia-verificado', 'size-3.5 text-oro-300') ?>
                <span>Compositores y Músicos Católicos</span>
            </div>

            <h1 class="mt-4 font-display text-3xl font-extrabold tracking-tight text-white sm:text-4xl md:text-5xl leading-tight">
                Del corazón del autor<br>
                <span class="bg-gradient-to-r from-oro-300 via-oro-400 to-amber-200 bg-clip-text text-transparent">al corazón de la Misa.</span>
            </h1>

            <p class="mt-3 text-sm sm:text-base text-marfil/80 leading-relaxed max-w-2xl">
                Honramos a quienes ponen su oración y talento musical al servicio del altar.
                Explora a los compositores católicos y accede a las <strong>versiones originales</strong> de sus cantos.
            </p>
        </div>

        <!-- Barra de búsqueda de autores con diseño spotlight -->
        <div class="mt-8 max-w-2xl">
            <form action="<?= e(route('autores.index')) ?>" method="get" role="search">
                <div class="relative flex items-center rounded-2xl border border-white/30 bg-white/95 p-1.5 shadow-[0_15px_35px_-10px_rgba(4,38,58,0.5)] backdrop-blur transition-all focus-within:border-oro-400 focus-within:ring-4 focus-within:ring-oro-400/25">
                    <span class="pointer-events-none pl-3.5 text-oro-600 dark:text-oro-500">
                        <?= icon('buscar', 'size-5') ?>
                    </span>
                    <input type="search" name="q" value="<?= e($busqueda ?? '') ?>"
                           placeholder="Buscar compositor por nombre o país («Gabaráin», «México»)..."
                           autocomplete="off"
                           class="w-full bg-transparent px-3.5 py-2.5 text-sm sm:text-base text-carbon placeholder:text-piedra-500 focus:outline-none">
                    
                    <?php if ($busqueda !== null && $busqueda !== ''): ?>
                        <a href="<?= e(route('autores.index')) ?>"
                           class="flex size-8 shrink-0 items-center justify-center rounded-xl text-piedra-400 hover:bg-piedra-100 hover:text-carbon transition-colors mr-1"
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

            <div class="mt-3 flex items-center justify-between px-1 text-xs text-marfil/70">
                <span>
                    <?= $total === 1 ? '1 autor registrado' : $total . ' autores registrados en el cantoral' ?>
                </span>
                <?php if ($busqueda !== null && $busqueda !== ''): ?>
                    <span class="text-oro-300 font-medium">Resultados para «<?= e($busqueda) ?>»</span>
                <?php endif; ?>
            </div>
        </div>

    </div>
</section>

<!-- LISTADO DE AUTORES -->
<section class="mx-auto max-w-6xl px-4 py-12 md:px-6 md:py-16">

    <?php if ($autores !== []): ?>
        <ul class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4" id="autores-grid">
            <?php foreach ($autores as $autor): ?>
                <?php
                // Limpieza de entidades HTML residuales
                $bio = html_entity_decode(strip_tags((string) $autor->bio), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $bio = str_replace(['&nbsp;', "\u{00A0}"], ' ', $bio);
                $bio = trim((string) preg_replace('/\s+/u', ' ', $bio));
                $resumen = mb_strlen($bio) > 130 ? mb_substr($bio, 0, 130) . '…' : $bio;
                ?>
                <li class="h-full">
                    <article class="h-full">
                        <a href="<?= e(route('autores.show', ['slug' => $autor->slug])) ?>"
                           class="group relative flex h-full flex-col overflow-hidden rounded-3xl border border-piedra-200/90 bg-white p-6 shadow-2xs transition-all duration-200 hover:-translate-y-1.5 hover:border-oro-400/80 hover:shadow-xl dark:border-white/10 dark:bg-white/[0.04] dark:hover:border-oro-400/50 dark:hover:bg-white/[0.07]">
                            
                            <!-- Isotipo sutil en marca de agua -->
                            <img src="/assets/img/brand/isotipo-cantamisa.png" alt="" aria-hidden="true"
                                 class="pointer-events-none absolute -bottom-2 -right-2 size-16 opacity-[0.04] dark:opacity-[0.06] transition-opacity group-hover:opacity-10">

                            <!-- Retrato del Autor -->
                            <div class="flex items-start gap-4">
                                <div class="relative shrink-0">
                                    <?php if ($autor->foto !== null): ?>
                                        <img src="<?= e(route('media.mostrar', ['ulid' => $autor->foto])) ?>"
                                             alt="<?= e($autor->nombre) ?>"
                                             class="size-16 rounded-full object-cover ring-2 ring-piedra-200 group-hover:ring-oro-400 group-hover:scale-105 transition-all dark:ring-white/20 shadow-xs"
                                             loading="lazy" width="64" height="64">
                                    <?php else: ?>
                                        <span class="flex size-16 items-center justify-center rounded-full bg-marino-50 font-display text-xl font-bold text-marino-600 ring-2 ring-piedra-200 group-hover:ring-oro-400 group-hover:scale-105 transition-all dark:bg-white/10 dark:text-marfil dark:ring-white/20 shadow-xs">
                                            <?= e(mb_substr($autor->nombre, 0, 1)) ?>
                                        </span>
                                    <?php endif; ?>

                                    <?php if ($autor->esVerificado): ?>
                                        <span class="absolute -bottom-1 -right-1 flex size-5.5 items-center justify-center rounded-full bg-white text-oro-600 shadow-xs ring-1 ring-oro-200 dark:bg-marino-900 dark:text-oro-300 dark:ring-white/10"
                                              title="Autor verificado">
                                            <?= icon('insignia-verificado', 'size-3.5') ?>
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <div class="min-w-0 flex-1 pt-0.5">
                                    <h2 class="font-display text-base font-bold text-carbon group-hover:text-marino-600 dark:text-marfil dark:group-hover:text-oro-300 transition-colors leading-snug line-clamp-2">
                                        <?= e($autor->nombre) ?>
                                    </h2>

                                    <?php if ($autor->paisNombre !== null): ?>
                                        <p class="mt-1 flex items-center gap-1.5 text-xs text-piedra-500 dark:text-marfil/60">
                                            <?= pais_con_bandera($autor->paisNombre, $autor->paisIso2, 'h-3 w-4') ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Resumen biográfico -->
                            <div class="mt-4 flex-1">
                                <?php if ($resumen !== ''): ?>
                                    <p class="text-xs text-carbon/75 dark:text-marfil/70 leading-relaxed line-clamp-3">
                                        <?= e($resumen) ?>
                                    </p>
                                <?php else: ?>
                                    <p class="text-xs italic text-piedra-400 dark:text-marfil/40">
                                        Compositor católico al servicio del canto litúrgico.
                                    </p>
                                <?php endif; ?>
                            </div>

                            <!-- Pie de tarjeta: Conteo de cantos y Enlace -->
                            <div class="mt-5 flex items-center justify-between border-t border-piedra-100 pt-4 text-xs dark:border-white/10">
                                <span class="inline-flex items-center gap-1.5 font-medium text-piedra-600 dark:text-marfil/70">
                                    <?= icon('nota-musical', 'size-4 text-oro-600 dark:text-oro-300') ?>
                                    <?= $autor->totalCantos === 1 ? '1 canto' : $autor->totalCantos . ' cantos' ?>
                                </span>

                                <span class="inline-flex items-center gap-1 font-bold text-marino-600 group-hover:translate-x-1 dark:text-oro-300 transition-transform">
                                    Ver obras <?= icon('chevron-derecha', 'size-3.5') ?>
                                </span>
                            </div>

                        </a>
                    </article>
                </li>
            <?php endforeach; ?>
        </ul>

        <!-- Paginación Moderna y Táctil -->
        <?php if ($totalPaginas > 1): ?>
            <nav class="mt-14 flex items-center justify-center gap-2" aria-label="Paginación de autores">
                <?php if ($pagina > 1): ?>
                    <a href="<?= $qs ?>pagina=<?= $pagina - 1 ?>"
                       class="inline-flex items-center gap-1.5 rounded-full border border-piedra-200 bg-white px-4 py-2 text-xs font-semibold text-carbon shadow-2xs hover:bg-piedra-50 hover:border-marino-400 dark:border-white/10 dark:bg-white/5 dark:text-marfil dark:hover:bg-white/10 transition-all"
                       rel="prev">
                        <?= icon('chevron-izquierda', 'size-3.5') ?>
                        <span>Anterior</span>
                    </a>
                <?php endif; ?>

                <span class="rounded-full bg-piedra-100 px-4 py-2 text-xs font-semibold text-carbon/80 dark:bg-white/10 dark:text-marfil/80"
                      aria-current="page">
                    Página <?= $pagina ?> de <?= $totalPaginas ?>
                </span>

                <?php if ($pagina < $totalPaginas): ?>
                    <a href="<?= $qs ?>pagina=<?= $pagina + 1 ?>"
                       class="inline-flex items-center gap-1.5 rounded-full border border-piedra-200 bg-white px-4 py-2 text-xs font-semibold text-carbon shadow-2xs hover:bg-piedra-50 hover:border-marino-400 dark:border-white/10 dark:bg-white/5 dark:text-marfil dark:hover:bg-white/10 transition-all"
                       rel="next">
                        <span>Siguiente</span>
                        <?= icon('chevron-derecha', 'size-3.5') ?>
                    </a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>

    <?php else: ?>
        <div class="rounded-3xl border border-dashed border-piedra-300 bg-piedra-50/50 py-16 text-center dark:border-white/20 dark:bg-white/[0.02]">
            <div class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-piedra-200/70 text-piedra-500 dark:bg-white/10 dark:text-marfil/50">
                <?= icon('perfil', 'size-7') ?>
            </div>
            <h2 class="mt-4 font-display text-lg font-bold text-carbon dark:text-marfil">No se encontraron autores</h2>
            <p class="mt-2 text-xs sm:text-sm text-piedra-500 dark:text-marfil/60 max-w-sm mx-auto">
                <?php if ($busqueda !== null && $busqueda !== ''): ?>
                    No hay coincidencias para «<?= e($busqueda) ?>». Intenta con otro nombre o país.
                <?php else: ?>
                    Cuando los autores verifiquen su perfil y publiquen sus obras, aparecerán en este directorio.
                <?php endif; ?>
            </p>
            <?php if ($busqueda !== null && $busqueda !== ''): ?>
                <a href="<?= e(route('autores.index')) ?>"
                   class="mt-5 inline-flex items-center gap-1.5 rounded-full bg-marino-600 px-5 py-2 text-xs font-semibold text-white hover:bg-marino-700 transition-colors">
                    Ver todos los autores
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

</section>