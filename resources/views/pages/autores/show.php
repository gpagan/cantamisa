<?php
/**
 * @var \CantaMisa\Models\Autor $autor
 * @var array<int, \CantaMisa\Models\Canto> $cantos
 */
?>

<!-- HERO SOLEMNE DEL AUTOR -->
<section class="relative isolate overflow-hidden bg-marino-900 text-white halo-dorado border-b border-white/10" style="background-color: #04263A;">
    <div class="mx-auto max-w-6xl px-4 pt-8 pb-12 md:px-6 md:pt-12 md:pb-16">
        
        <!-- Breadcrumb navegable -->
        <nav class="mb-6 flex items-center gap-2 text-xs text-marfil/60" aria-label="Miga de pan">
            <a href="<?= e(route('home')) ?>" class="hover:text-oro-300 transition-colors">Inicio</a>
            <span>/</span>
            <a href="<?= e(route('autores.index')) ?>" class="hover:text-oro-300 transition-colors">Autores</a>
            <span>/</span>
            <span class="text-oro-300 font-semibold truncate max-w-xs" aria-current="page"><?= e($autor->nombre) ?></span>
        </nav>

        <div class="flex flex-col items-center text-center md:flex-row md:items-center md:text-left md:gap-8">
            
            <!-- Retrato grande del compositor -->
            <div class="relative shrink-0">
                <?php if ($autor->foto !== null): ?>
                    <img src="<?= e(route('media.mostrar', ['ulid' => $autor->foto])) ?>"
                         alt="<?= e($autor->nombre) ?>"
                         class="size-28 sm:size-32 rounded-full object-cover ring-4 ring-oro-400/90 shadow-2xl dark:ring-oro-400/80"
                         width="128" height="128" loading="eager">
                <?php else: ?>
                    <span class="flex size-28 sm:size-32 items-center justify-center rounded-full bg-marino-800 font-display text-4xl font-extrabold text-oro-300 ring-4 ring-oro-400/90 shadow-2xl">
                        <?= e(mb_substr($autor->nombre, 0, 1)) ?>
                    </span>
                <?php endif; ?>

                <?php if ($autor->esVerificado): ?>
                    <span class="absolute bottom-1 right-1 flex size-7 items-center justify-center rounded-full bg-oro-500 text-marino-950 shadow-lg ring-2 ring-white dark:ring-marino-900"
                          title="Autor verificado en CantaMisa">
                        <?= icon('insignia-verificado', 'size-4.5') ?>
                    </span>
                <?php endif; ?>
            </div>

            <!-- Datos e Información del Autor -->
            <div class="mt-5 md:mt-0 flex-1">
                <div class="flex flex-wrap items-center justify-center md:justify-start gap-2">
                    <?php if ($autor->esVerificado): ?>
                        <span class="inline-flex items-center gap-1 rounded-full bg-oro-500/20 border border-oro-400/40 px-3 py-1 text-xs font-bold uppercase tracking-wider text-oro-300">
                            <?= icon('insignia-verificado', 'size-3.5') ?> Autor Verificado
                        </span>
                    <?php endif; ?>
                    <?php if ($autor->rol !== null && $autor->rol !== ''): ?>
                        <span class="inline-flex items-center rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-marfil/90">
                            <?= e($autor->rol) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <h1 class="mt-2 font-display text-3xl sm:text-4xl lg:text-5xl font-black text-white tracking-tight leading-tight">
                    <?= e($autor->nombre) ?>
                </h1>

                <!-- Chips de país y obras -->
                <div class="mt-3.5 flex flex-wrap items-center justify-center md:justify-start gap-3 text-xs sm:text-sm text-marfil/80">
                    <?php if ($autor->paisNombre !== null): ?>
                        <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3 py-1">
                            <?= pais_con_bandera($autor->paisNombre, $autor->paisIso2, 'h-3.5 w-5') ?>
                        </span>
                    <?php endif; ?>

                    <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-oro-300 font-semibold">
                        <?= icon('nota-musical', 'size-4') ?>
                        <?= count($cantos) === 1 ? '1 canto registrado' : count($cantos) . ' cantos registrados' ?>
                    </span>

                    <span class="inline-flex items-center gap-1.5 text-marfil/60">
                        <?= icon('cruz', 'size-3 text-oro-300') ?> Al servicio de la liturgia
                    </span>
                </div>

                <?php if ($cantos !== []): ?>
                    <div class="mt-6 flex justify-center md:justify-start">
                        <a href="#obras-autor"
                           class="inline-flex items-center gap-2 rounded-full bg-oro-500 px-5 py-2 text-xs font-bold uppercase tracking-wider text-marino-950 shadow-md transition-all hover:bg-oro-400 active:scale-95">
                            <?= icon('nota-musical', 'size-3.5') ?>
                            <span>Explorar cantos</span>
                        </a>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </div>
</section>

<!-- CONTENIDO PRINCIPAL: BIOGRAFÍA Y OBRAS -->
<section class="mx-auto max-w-6xl px-4 py-12 md:px-6 md:py-16">
    <div class="grid gap-10 lg:grid-cols-12 lg:items-start">
        
        <!-- Columna Izquierda: Biografía y Ministerio (7 cols) -->
        <div class="lg:col-span-7 space-y-8">
            <div class="rounded-3xl border border-piedra-200/90 bg-white p-6 sm:p-8 shadow-2xs dark:border-white/10 dark:bg-white/[0.03]">
                <div class="flex items-center gap-3 border-b border-piedra-100 pb-4 dark:border-white/10">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-oro-50 text-oro-600 dark:bg-oro-500/15 dark:text-oro-300">
                        <?= icon('libro', 'size-5') ?>
                    </span>
                    <div>
                        <h2 class="font-display text-lg font-bold text-marino-900 dark:text-marfil">
                            Biografía y ministerio musical
                        </h2>
                        <p class="text-xs text-piedra-500 dark:text-marfil/50">Trayectoria, carisma y servicio a la Iglesia</p>
                    </div>
                </div>

                <?php if ($autor->bio !== null && trim($autor->bio) !== ''): ?>
                    <div class="prosa-cantamisa mt-6 text-sm sm:text-base leading-relaxed text-carbon/80 dark:text-marfil/80">
                        <?= \CantaMisa\Support\SanitizadorHtml::limpiar($autor->bio) ?>
                    </div>
                <?php else: ?>
                    <div class="mt-6 py-6 text-center">
                        <p class="text-sm italic text-piedra-400 dark:text-marfil/50">
                            La reseña biográfica de este compositor está en proceso de recopilación y redacción litúrgica.
                        </p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Cita litúrgica / Honrar al autor -->
            <div class="rounded-3xl border border-oro-200/60 bg-gradient-to-r from-oro-50/50 via-white to-oro-50/30 p-6 dark:border-oro-500/20 dark:from-marino-900/60 dark:via-white/[0.02] dark:to-marino-900/60">
                <div class="flex items-start gap-3.5">
                    <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-oro-100 text-oro-700 dark:bg-oro-500/20 dark:text-oro-300">
                        <?= icon('cruz', 'size-4') ?>
                    </span>
                    <div>
                        <p class="font-display text-xs font-bold uppercase tracking-wider text-oro-700 dark:text-oro-300">
                            Patrimonio sonoro de la Iglesia
                        </p>
                        <p class="mt-1 text-xs text-carbon/75 dark:text-marfil/75 leading-relaxed">
                            CantaMisa preserva los cantos tal como fueron concebidos por el autor, respetando sus licencias y textos litúrgicos aprobados. Agradecemos a los compositores que nos ayudan a rezar cantando.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Columna Derecha: Catálogo de Obras (5 cols) -->
        <div id="obras-autor" class="lg:col-span-5 scroll-mt-24 space-y-4">
            <div class="flex items-center justify-between border-b border-piedra-200 pb-3 dark:border-white/10">
                <div class="flex items-center gap-2">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-marino-50 text-marino-600 dark:bg-white/10 dark:text-oro-300">
                        <?= icon('nota-musical', 'size-4') ?>
                    </span>
                    <h2 class="font-display text-base font-bold text-marino-900 dark:text-marfil">
                        Cantos del autor
                    </h2>
                </div>
                <span class="rounded-full bg-piedra-100 px-2.5 py-0.5 text-xs font-bold text-piedra-600 dark:bg-white/10 dark:text-marfil/70">
                    <?= count($cantos) ?> <?= count($cantos) === 1 ? 'obra' : 'obras' ?>
                </span>
            </div>

            <?php if ($cantos === []): ?>
                <div class="rounded-2xl border border-dashed border-piedra-300 bg-piedra-50/50 p-8 text-center dark:border-white/15 dark:bg-white/[0.02]">
                    <p class="text-sm text-piedra-500 dark:text-marfil/50">
                        Todavía no hay cantos publicados para este autor en el catálogo.
                    </p>
                </div>
            <?php else: ?>
                <ul class="space-y-3">
                    <?php foreach ($cantos as $canto): ?>
                        <li>
                            <a href="<?= e(route('cantos.show', ['slug' => $canto->slug])) ?>"
                               class="group flex flex-col rounded-2xl border border-piedra-200/90 bg-white p-4.5 shadow-2xs transition-all duration-200 hover:-translate-y-0.5 hover:border-oro-400 hover:shadow-md dark:border-white/10 dark:bg-white/[0.04] dark:hover:border-oro-400/50 dark:hover:bg-white/[0.07]">
                                
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <h3 class="font-display text-sm font-bold text-carbon group-hover:text-marino-600 dark:text-marfil dark:group-hover:text-oro-300 transition-colors leading-snug">
                                            <?= e($canto->titulo) ?>
                                        </h3>

                                        <?php if ($canto->citaBiblica !== null && $canto->citaBiblica !== ''): ?>
                                            <p class="mt-1 flex items-center gap-1 text-[11px] font-acorde text-piedra-500 dark:text-marfil/50">
                                                <?= icon('libro', 'size-3 text-oro-600 dark:text-oro-300') ?>
                                                <?= e($canto->citaBiblica) ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>

                                    <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-piedra-100 text-piedra-500 group-hover:bg-oro-500 group-hover:text-marino-950 transition-colors dark:bg-white/10 dark:text-marfil/70">
                                        <?= icon('chevron-derecha', 'size-4') ?>
                                    </span>
                                </div>

                                <!-- Momentos litúrgicos y Tiempos -->
                                <?php if ($canto->momentos !== [] || $canto->tiempos !== []): ?>
                                    <div class="mt-3 flex flex-wrap items-center gap-1.5 border-t border-piedra-100 pt-3 dark:border-white/5">
                                        <?php foreach ($canto->momentos as $momento): ?>
                                            <span class="rounded-md bg-marino-50 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-marino-700 dark:bg-white/10 dark:text-oro-300">
                                                <?= e($momento) ?>
                                            </span>
                                        <?php endforeach; ?>

                                        <?php foreach ($canto->tiempos as $tiempo): ?>
                                            <span class="rounded-md bg-piedra-100 px-2 py-0.5 text-[10px] font-medium text-piedra-600 dark:bg-white/5 dark:text-marfil/60">
                                                <?= e($tiempo) ?>
                                            </span>
                                        <?php endforeach; ?>

                                        <?php if ($canto->totalMeGusta > 0): ?>
                                            <span class="ml-auto inline-flex items-center gap-1 text-[11px] text-piedra-400 dark:text-marfil/40">
                                                <?= icon('corazon', 'size-3 text-red-500/80') ?>
                                                <?= e((string) $canto->totalMeGusta) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>

                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

    </div>
</section>
