<?php
/**
 * Formulario de cancionero (crear y editar comparten esta vista).
 *
 * @var array<string, mixed>|null $cancionero null cuando es "nuevo cancionero"
 * @var array<int, int> $cantoIdsSeleccionados
 * @var array<int, array{id: int, titulo: string, slug: string, autor: ?string, momento: ?string, tono: ?string, letraHtml: ?string, letraPlana: string}> $cantosDisponibles
 */
$esEdicion = $cancionero !== null;
$clasesCampo = 'w-full rounded-xl border border-piedra-200 bg-white px-3.5 py-2.5 text-carbon shadow-2xs transition-colors placeholder:text-piedra-400 focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/25 dark:border-white/15 dark:bg-white/[0.06] dark:text-marfil dark:placeholder:text-marfil/40 dark:focus:border-oro-400 dark:focus:ring-oro-400/20';

$yaElegidos = array_filter($cantosDisponibles, static fn (array $c): bool => in_array($c['id'], $cantoIdsSeleccionados, true));
$momentosDisponibles = array_values(array_unique(array_filter(array_column($cantosDisponibles, 'momento'))));
sort($momentosDisponibles);
?>

<!-- HERO DE LA PÁGINA -->
<section class="relative isolate overflow-hidden bg-marino-900 text-white halo-dorado border-b border-white/10" style="background-color: #04263A;">
    <div class="mx-auto max-w-5xl px-4 pt-8 pb-9 md:px-6 md:pt-10 md:pb-11">

        <nav class="mb-4 flex flex-wrap items-center gap-2 text-xs text-marfil/60" aria-label="Miga de pan">
            <a href="<?= e(route('home')) ?>" class="transition-colors hover:text-oro-300">Inicio</a>
            <span>/</span>
            <a href="<?= e(route('cancioneros.index')) ?>" class="transition-colors hover:text-oro-300">Mis cancioneros</a>
            <span>/</span>
            <span class="font-semibold text-oro-300" aria-current="page"><?= $esEdicion ? 'Editar' : 'Nuevo' ?></span>
        </nav>

        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="max-w-2xl">
                <div class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3.5 py-1 text-xs font-semibold text-white backdrop-blur-md shadow-xs">
                    <?= icon('lista', 'size-3.5 text-oro-300') ?>
                    <span>Cancionero personal</span>
                </div>

                <h1 class="mt-4 font-display text-3xl font-extrabold tracking-tight text-white sm:text-4xl leading-tight">
                    <?= $esEdicion ? 'Editar cancionero' : 'Nuevo cancionero' ?>
                </h1>

                <p class="mt-2 text-sm text-marfil/80 leading-relaxed sm:text-base">
                    Elegí los cantos de tu celebración y compartí el repertorio con tu equipo
                    <strong>por enlace, WhatsApp o código QR</strong>.
                </p>
            </div>

            <?php if ($esEdicion): ?>
                <a href="<?= e(route('listas.show', ['ulid' => $cancionero['ulid']])) ?>" target="_blank" rel="noopener"
                   class="inline-flex shrink-0 items-center gap-2 rounded-full border border-white/20 bg-white/10 px-4 py-2 text-sm font-semibold text-marfil backdrop-blur-md transition-colors hover:bg-white/20 hover:text-white">
                    <?= icon('enlace', 'size-4 text-oro-300') ?>
                    Ver y compartir
                </a>
            <?php endif; ?>
        </div>

    </div>
</section>

<section class="mx-auto max-w-5xl px-4 py-8 md:px-6 md:py-10">
    <form action="<?= e($esEdicion ? route('cancioneros.actualizar', ['id' => $cancionero['id']]) : route('cancioneros.guardar')) ?>"
          method="post" class="space-y-6">
        <?= csrf_field() ?>
        <?php if ($esEdicion): ?>
            <input type="hidden" name="_method" value="PUT">
        <?php endif; ?>

        <!-- 1. DATOS DEL CANCIONERO -->
        <div class="rounded-3xl border border-piedra-200/90 bg-white p-6 shadow-2xs dark:border-white/10 dark:bg-white/[0.04] md:p-7">
            <div class="flex items-center gap-3 border-b border-piedra-100 pb-5 dark:border-white/10">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-marino-600 font-display text-sm font-bold text-white">1</span>
                <div>
                    <h2 class="font-display text-lg font-bold text-carbon dark:text-marfil">Datos del cancionero</h2>
                    <p class="text-xs text-piedra-500 dark:text-marfil/60">Un nombre claro y la fecha de la celebración.</p>
                </div>
            </div>

            <div class="mt-5 grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="titulo" class="mb-1.5 block text-sm font-semibold text-carbon dark:text-marfil">
                        Título del cancionero <span class="text-lit-rojo" aria-hidden="true">*</span>
                    </label>
                    <input type="text" id="titulo" name="titulo" required maxlength="200" value="<?= e($cancionero['titulo'] ?? '') ?>"
                           placeholder="Ej: Hora Santa de los jóvenes"
                           class="<?= e($clasesCampo) ?>">
                </div>

                <div>
                    <label for="fecha_celebracion" class="mb-1.5 block text-sm font-semibold text-carbon dark:text-marfil">
                        Fecha <span class="text-lit-rojo" aria-hidden="true">*</span>
                    </label>
                    <input type="date" id="fecha_celebracion" name="fecha_celebracion" required
                           value="<?= e($cancionero['fecha_celebracion'] ?? '') ?>"
                           class="<?= e($clasesCampo) ?>">
                </div>
            </div>

            <div class="mt-5">
                <label for="descripcion" class="mb-1.5 block text-sm font-semibold text-carbon dark:text-marfil">
                    Descripción <span class="font-normal text-piedra-500 dark:text-marfil/50">(opcional)</span>
                </label>
                <textarea id="descripcion" name="descripcion" rows="3" maxlength="2000"
                          placeholder="Para qué es este cancionero, quién lo va a usar…"
                          class="<?= e($clasesCampo) ?>"><?= e($cancionero['descripcion'] ?? '') ?></textarea>
            </div>
        </div>

        <!-- 2. CANTOS DEL CANCIONERO -->
        <div class="rounded-3xl border border-piedra-200/90 bg-white p-6 shadow-2xs dark:border-white/10 dark:bg-white/[0.04] md:p-7">
            <div class="flex items-start gap-3 border-b border-piedra-100 pb-5 dark:border-white/10">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-marino-600 font-display text-sm font-bold text-white">2</span>
                <div class="min-w-0">
                    <h2 class="font-display text-lg font-bold text-carbon dark:text-marfil">Cantos del cancionero</h2>
                    <p class="text-xs text-piedra-500 dark:text-marfil/60">
                        Buscá por título, autor o parte de la letra. Se ordenan solos por su momento litúrgico.
                        <?php if ($cantosDisponibles !== []): ?>
                            <span class="font-semibold text-marino-600 dark:text-oro-300"><?= count($cantosDisponibles) ?> cantos disponibles.</span>
                        <?php endif; ?>
                    </p>
                </div>
            </div>

            <div class="mt-5" data-panel-cantos>
                <?php if ($cantosDisponibles === []): ?>
                    <div class="rounded-2xl border border-dashed border-piedra-300 bg-piedra-50/50 px-6 py-10 text-center dark:border-white/20 dark:bg-white/[0.02]">
                        <p class="text-sm text-piedra-500 dark:text-marfil/50">Todavía no hay cantos publicados para elegir.</p>
                    </div>
                <?php else: ?>

                    <!-- Cantos ya elegidos -->
                    <p class="mb-2 flex items-center gap-2 text-xs font-bold uppercase tracking-wide text-marino-600 dark:text-oro-300" <?= $yaElegidos === [] ? 'hidden' : '' ?> data-titulo-chips-seleccionados>
                        <?= icon('lista', 'size-3.5') ?>
                        Cantos elegidos
                        <span class="rounded-full bg-marino-600 px-2 py-0.5 text-[11px] font-bold text-white dark:bg-oro-500 dark:text-marino-950" data-contador-elegidos><?= count($yaElegidos) ?></span>
                    </p>
                    <div class="mb-5 flex flex-wrap gap-2 rounded-2xl border border-marino-100 bg-marino-50/60 p-3 dark:border-white/10 dark:bg-white/[0.04]" <?= $yaElegidos === [] ? 'hidden' : '' ?> data-chips-seleccionados>
                        <?php foreach ($yaElegidos as $canto): ?>
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-marino-200/70 bg-white px-3 py-1 text-sm text-marino-700 shadow-2xs dark:border-white/10 dark:bg-white/10 dark:text-marfil" data-chip-canto="<?= e((string) $canto['id']) ?>">
                                <?php if ($canto['momento'] !== null): ?>
                                    <span class="text-[10px] font-bold uppercase tracking-wide text-marino-500 dark:text-marfil/50"><?= e($canto['momento']) ?> ·</span>
                                <?php endif; ?>
                                <?= e($canto['titulo']) ?>
                                <a href="<?= e(route('cantos.show', ['slug' => $canto['slug']])) ?>" target="_blank" rel="noopener"
                                   data-ver-canto-id="<?= e((string) $canto['id']) ?>"
                                   class="text-marino-600 hover:text-marino-800 dark:text-marfil/70 dark:hover:text-marfil" aria-label="Ver <?= e($canto['titulo']) ?>">
                                    <?= icon('enlace', 'size-3.5') ?>
                                </a>
                                <button type="button" data-quitar-canto="<?= e((string) $canto['id']) ?>"
                                        class="text-marino-600 hover:text-lit-rojo dark:text-marfil/70" aria-label="Quitar <?= e($canto['titulo']) ?>">×</button>
                            </span>
                        <?php endforeach; ?>
                    </div>

                    <!-- Buscador -->
                    <div class="relative">
                        <?= icon('buscar', 'pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-piedra-500') ?>
                        <input type="search" placeholder="Buscar por título, autor o parte de la letra…" autocomplete="off"
                               class="w-full rounded-full border border-piedra-200 bg-piedra-50/70 py-2.5 pl-10 pr-4 text-sm text-carbon placeholder:text-piedra-500 transition-all focus:border-marino-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-marino-500/25 dark:border-white/15 dark:bg-white/[0.06] dark:text-marfil dark:placeholder:text-marfil/50 dark:focus:border-oro-400 dark:focus:bg-marino-900 dark:focus:ring-oro-400/20"
                               data-buscar-cantos>
                    </div>

                    <!-- Momentos litúrgicos para explorar -->
                    <?php if ($momentosDisponibles !== []): ?>
                        <div class="mt-3 flex flex-wrap items-center gap-1.5">
                            <span class="mr-1 text-[11px] font-bold uppercase tracking-wider text-piedra-500 dark:text-marfil/50">Momento:</span>
                            <?php foreach ($momentosDisponibles as $momento): ?>
                                <button type="button" data-filtro-momento="<?= e($momento) ?>"
                                        class="rounded-full border border-piedra-200 bg-white px-3 py-1 text-xs font-semibold text-carbon/70 transition-colors hover:border-oro-400 hover:text-marino-600 dark:border-white/15 dark:bg-white/[0.04] dark:text-marfil/70 dark:hover:border-oro-400/60 dark:hover:text-oro-300">
                                    <?= e($momento) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="mt-4 grid gap-5 lg:grid-cols-[1.3fr_1fr]">
                        <div>
                            <div class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-piedra-300 bg-piedra-50/50 px-6 py-8 text-center dark:border-white/20 dark:bg-white/[0.02]" data-sugerencia-buscar-cantos>
                                <?= icon('buscar', 'size-6 text-piedra-400 dark:text-marfil/40') ?>
                                <p class="mt-2 text-sm text-piedra-500 dark:text-marfil/50">
                                    Escribí un título, autor o parte de la letra para buscar,
                                    o tocá un momento litúrgico de arriba.
                                </p>
                            </div>
                            <div hidden class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-piedra-300 bg-piedra-50/50 px-6 py-8 text-center dark:border-white/20 dark:bg-white/[0.02]" data-sin-resultados-cantos>
                                <?= icon('buscar', 'size-6 text-piedra-400 dark:text-marfil/40') ?>
                                <p class="mt-2 text-sm text-piedra-500 dark:text-marfil/50">Ningún canto coincide con la búsqueda.</p>
                            </div>

                            <ul class="max-h-[28rem] divide-y divide-piedra-100 overflow-y-auto rounded-2xl bg-piedra-50/60 dark:divide-white/10 dark:bg-white/[0.03]" data-lista-cantos>
                                <?php foreach ($cantosDisponibles as $canto): ?>
                                    <?php $texto = mb_strtolower($canto['titulo'] . ' ' . ($canto['autor'] ?? '') . ' ' . ($canto['momento'] ?? '') . ' ' . $canto['letraPlana']); ?>
                                    <li class="flex items-start gap-3 px-4 py-3 transition-colors hover:bg-white has-[:checked]:bg-marino-50 dark:hover:bg-white/[0.04] dark:has-[:checked]:bg-white/[0.07]" data-fila-canto data-buscar="<?= e($texto) ?>" data-titulo="<?= e($canto['titulo']) ?>" data-slug="<?= e($canto['slug']) ?>"
                                        data-momento="<?= e(mb_strtolower($canto['momento'] ?? '')) ?>" data-momento-nombre="<?= e($canto['momento'] ?? '') ?>">
                                        <input type="checkbox" name="cantos[]" value="<?= e((string) $canto['id']) ?>" id="canto-<?= e((string) $canto['id']) ?>" data-checkbox-canto
                                               <?= in_array($canto['id'], $cantoIdsSeleccionados, true) ? 'checked' : '' ?>
                                               class="mt-0.5 size-4 shrink-0 rounded border-piedra-300 text-marino-600 focus:ring-marino-500 dark:border-white/20">

                                        <label for="canto-<?= e((string) $canto['id']) ?>" class="min-w-0 flex-1 cursor-pointer">
                                            <span class="font-semibold text-carbon dark:text-marfil"><?= e($canto['titulo']) ?></span>
                                            <?php if ($canto['autor'] !== null): ?>
                                                <span class="text-sm text-piedra-500 dark:text-marfil/50"> — <?= e($canto['autor']) ?></span>
                                            <?php endif; ?>
                                            <?php if ($canto['momento'] !== null): ?>
                                                <span class="ml-1 inline-block rounded-full bg-marino-50 px-2 py-0.5 text-xs font-semibold text-marino-600 dark:bg-white/10 dark:text-marfil/70"><?= e($canto['momento']) ?></span>
                                            <?php endif; ?>
                                        </label>

                                        <a href="<?= e(route('cantos.show', ['slug' => $canto['slug']])) ?>" target="_blank" rel="noopener"
                                           class="shrink-0 self-center rounded-full border border-piedra-200 bg-white px-3 py-1 text-xs font-semibold text-marino-600 transition-colors hover:border-oro-400 hover:text-marino-700 dark:border-white/15 dark:bg-white/[0.04] dark:text-oro-300" data-ver-canto>Ver</a>

                                        <template data-plantilla-canto>
                                            <p class="font-display text-lg font-bold text-marino-700 dark:text-marfil"><?= e($canto['titulo']) ?></p>
                                            <p class="text-sm text-piedra-500 dark:text-marfil/50">
                                                <?= $canto['autor'] !== null ? e($canto['autor']) . ' · ' : '' ?><?= $canto['tono'] !== null ? 'Tono ' . e($canto['tono']) : '' ?>
                                            </p>
                                            <?php if ($canto['letraHtml'] !== null): ?>
                                                <div class="mt-4 whitespace-pre-wrap font-acorde text-sm leading-6 text-carbon dark:text-marfil"><?= $canto['letraHtml'] ?></div>
                                            <?php else: ?>
                                                <p class="mt-4 text-sm italic text-piedra-500 dark:text-marfil/50">Todavía no hay letra publicada para este canto.</p>
                                            <?php endif; ?>
                                        </template>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>

                        <div class="lg:sticky lg:top-24 lg:self-start">
                            <p class="mb-2 text-[11px] font-bold uppercase tracking-wider text-piedra-500 dark:text-marfil/50">Vista previa</p>
                            <div class="max-h-[28rem] min-h-[10rem] overflow-y-auto rounded-2xl border border-piedra-200 bg-white p-5 shadow-2xs dark:border-white/10 dark:bg-white/[0.03]" data-panel-vista-previa>
                                <p class="text-sm text-piedra-500 dark:text-marfil/50">Tocá «Ver» en un canto de la lista para previsualizarlo acá.</p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- ACCIONES -->
        <div class="flex flex-wrap items-center gap-3 rounded-3xl border border-piedra-200/90 bg-piedra-50/50 px-6 py-5 dark:border-white/10 dark:bg-white/[0.03]">
            <button type="submit" class="inline-flex items-center gap-2 rounded-full bg-marino-600 px-6 py-2.5 text-sm font-semibold text-white shadow-xs transition-colors hover:bg-marino-700 focus-visible:ring-2 focus-visible:ring-marino-500/40 focus-visible:outline-none dark:bg-marino-500 dark:hover:bg-marino-600">
                <?= $esEdicion ? 'Guardar cambios' : 'Crear cancionero' ?>
            </button>
            <a href="<?= e(route('cancioneros.index')) ?>" class="text-sm font-semibold text-carbon/70 transition-colors hover:text-carbon dark:text-marfil/70 dark:hover:text-marfil">Cancelar</a>

            <span class="ml-auto hidden items-center gap-1.5 text-xs text-piedra-500 sm:flex dark:text-marfil/50">
                <?= icon('chispa', 'size-3.5 text-oro-500 dark:text-oro-300') ?>
                Necesitás al menos un canto. Podrás compartirlo por enlace, WhatsApp o QR.
            </span>
        </div>
    </form>
</section>

<script src="/assets/js/features/vista-previa-canto.js"></script>
