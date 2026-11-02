<?php
/**
 * @var array<int, array<string, mixed>> $acordes
 * @var array<int, string> $diagramas
 * @var ?string $busqueda
 * @var int $totalGeneral
 */
$etiquetasCuerdas = ['6ª — Mi grave', '5ª — La', '4ª — Re', '3ª — Sol', '2ª — Si', '1ª — Mi agudo'];
$conFiltro = $busqueda !== null && $busqueda !== '';
?>
<!-- Encabezado -->
<div class="mb-8 flex flex-wrap items-start justify-between gap-4">
    <div>
        <p class="text-xs font-semibold uppercase tracking-wider text-piedra-500 dark:text-marfil/50">Contenido</p>
        <h1 class="mt-1 font-display text-2xl font-bold text-marino-700 dark:text-marfil sm:text-3xl">Acordes de guitarra</h1>
        <p class="mt-1 text-sm text-carbon/70 dark:text-marfil/70">
            Digitación y teoría musical de cada acorde. El diagrama se genera automáticamente.
        </p>
    </div>
    <a href="<?= e(route('admin.acordes.crear')) ?>" class="inline-flex items-center gap-2 rounded-full bg-marino-600 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-marino-700">
        <?= icon('mas', 'size-4') ?>
        Nuevo acorde
    </a>
</div>

<!-- Filtros -->
<div class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-3xl border border-piedra-200/90 bg-white p-4 shadow-2xs dark:border-white/10 dark:bg-white/[0.03]">
    <form action="<?= e(route('admin.acordes.index')) ?>" method="get" class="flex flex-wrap items-center gap-3" role="search">
        <label class="relative block w-full max-w-sm">
            <span class="sr-only">Buscar acorde</span>
            <?= icon('buscar', 'pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-piedra-400 dark:text-marfil/40') ?>
            <input type="search" name="q" value="<?= e($busqueda ?? '') ?>" placeholder="Buscar por nombre, calidad o nota…"
                   class="w-full rounded-xl border border-piedra-200 bg-white py-2 pl-10 pr-4 text-sm text-carbon placeholder:text-piedra-400 focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/20 dark:border-white/15 dark:bg-white/5 dark:text-marfil dark:placeholder:text-marfil/40">
        </label>
    </form>

    <?php if ($conFiltro): ?>
        <a href="<?= e(route('admin.acordes.index')) ?>" class="inline-flex items-center gap-1.5 text-sm font-semibold text-marino-600 hover:underline dark:text-oro-300">
            Quitar filtros
            <?= icon('chevron-derecha', 'size-3.5 -rotate-45') ?>
        </a>
    <?php else: ?>
        <div class="flex items-center gap-2 rounded-full border border-piedra-200 bg-white px-4 py-2 text-sm shadow-2xs dark:border-white/10 dark:bg-white/[0.03]">
            <?= icon('etiqueta', 'size-4 text-marino-500 dark:text-oro-300') ?>
            <span class="font-semibold text-carbon dark:text-marfil"><?= e((string) $totalGeneral) ?></span>
            <span class="text-carbon/60 dark:text-marfil/60"><?= $totalGeneral === 1 ? 'acorde' : 'acordes' ?></span>
        </div>
    <?php endif; ?>
</div>

<?php if ($acordes === []): ?>
    <div class="flex flex-col items-center gap-2 rounded-3xl border border-piedra-200/90 bg-white p-10 text-center shadow-2xs dark:border-white/10 dark:bg-white/[0.03]">
        <?= icon('buscar', 'size-6 text-piedra-300 dark:text-marfil/30') ?>
        <p class="font-display font-semibold text-carbon dark:text-marfil">Sin resultados</p>
        <p class="text-sm text-carbon/60 dark:text-marfil/60">
            <?= $conFiltro ? 'Ningún acorde coincide con la búsqueda.' : 'Todavía no hay acordes registrados.' ?>
        </p>
        <?php if (!$conFiltro): ?>
            <a href="<?= e(route('admin.acordes.crear')) ?>" class="mt-2 inline-flex items-center gap-2 rounded-full bg-marino-600 px-4 py-2 text-sm font-semibold text-white hover:bg-marino-700">
                <?= icon('mas', 'size-4') ?>
                Crear primer acorde
            </a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        <?php foreach ($acordes as $acorde): ?>
            <?php $trastes = json_decode((string) $acorde['frets'], true) ?? []; ?>
            <article class="group flex flex-col rounded-3xl border border-piedra-200/90 bg-white shadow-2xs transition-shadow hover:shadow-md dark:border-white/10 dark:bg-white/[0.03]">
                <div class="flex flex-col gap-3 p-4 sm:flex-row sm:items-start sm:justify-between sm:gap-4 sm:p-5">
                    <div class="flex min-w-0 items-center gap-3">
                        <div class="shrink-0 [&_svg]:h-16 [&_svg]:w-auto sm:[&_svg]:h-20"><?= $diagramas[$acorde['id']] ?></div>
                        <div class="min-w-0">
                            <p class="truncate font-acorde text-lg font-bold text-oro-700 dark:text-oro-300 sm:text-xl"><?= e($acorde['nombre_canonico']) ?></p>
                            <span class="mt-1 inline-flex items-center rounded-full bg-marino-50 px-2.5 py-1 text-xs font-semibold text-marino-700 dark:bg-white/10 dark:text-marfil"><?= e($acorde['calidad']) ?></span>
                            <p class="mt-2 truncate text-xs text-carbon/60 dark:text-marfil/60" title="<?= e($acorde['notas']) ?>"><?= e($acorde['notas']) ?></p>
                        </div>
                    </div>
                    <div class="flex w-full justify-end sm:w-auto">
                        <button type="button" data-abrir-modal
                                class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-semibold text-carbon/70 transition-colors hover:bg-carbon/5 dark:text-marfil/70 dark:hover:bg-white/10">
                            <?= icon('buscar', 'size-3.5') ?>
                            Ver
                        </button>
                    </div>
                </div>
                <div class="mt-auto flex items-center justify-between border-t border-piedra-100 px-5 py-3 dark:border-white/10">
                    <a href="<?= e(route('admin.acordes.editar', ['id' => $acorde['id']])) ?>" class="inline-flex items-center gap-1.5 text-sm font-semibold text-marino-600 hover:underline dark:text-oro-300">
                        <?= icon('pluma', 'size-4') ?>
                        Editar
                    </a>
                    <form action="<?= e(route('admin.acordes.eliminar', ['id' => $acorde['id']])) ?>" method="post"
                          onsubmit="return confirm('¿Eliminar el acorde «<?= e(addslashes($acorde['nombre_canonico'])) ?>»?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="_method" value="DELETE">
                        <button type="submit" class="inline-flex items-center gap-1.5 text-sm font-semibold text-lit-rojo hover:underline">
                            <?= icon('papelera', 'size-4') ?>
                            Eliminar
                        </button>
                    </form>
                </div>

                <template data-plantilla-acorde>
                    <div class="flex flex-col items-center gap-2 text-center">
                        <div class="scale-[1.8]"><?= $diagramas[$acorde['id']] ?></div>
                        <p class="mt-4 font-acorde text-3xl font-bold text-oro-700 dark:text-oro-300"><?= e($acorde['nombre_canonico']) ?></p>
                        <span class="inline-flex items-center rounded-full bg-marino-50 px-3 py-1 text-xs font-semibold text-marino-700 dark:bg-white/10 dark:text-marfil"><?= e($acorde['calidad']) ?></span>
                    </div>
                    <dl class="mt-6 space-y-4 text-left">
                        <div class="rounded-2xl border border-piedra-100 p-3.5 dark:border-white/10">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-piedra-500 dark:text-marfil/50">Notas</dt>
                            <dd class="mt-1 text-carbon dark:text-marfil"><?= e($acorde['notas']) ?></dd>
                        </div>
                        <div class="rounded-2xl border border-piedra-100 p-3.5 dark:border-white/10">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-piedra-500 dark:text-marfil/50">Fórmula</dt>
                            <dd class="mt-1 font-acorde text-carbon dark:text-marfil"><?= e($acorde['formula']) ?></dd>
                        </div>
                        <?php if (!empty($acorde['teoria_musical'])): ?>
                            <div class="rounded-2xl border border-piedra-100 p-3.5 dark:border-white/10">
                                <dt class="text-xs font-semibold uppercase tracking-wide text-piedra-500 dark:text-marfil/50">Teoría musical</dt>
                                <dd class="mt-1 text-sm leading-relaxed text-carbon/80 dark:text-marfil/80"><?= nl2br(e($acorde['teoria_musical'])) ?></dd>
                            </div>
                        <?php endif; ?>
                        <div>
                            <dt class="mb-2 text-xs font-semibold uppercase tracking-wide text-piedra-500 dark:text-marfil/50">Digitación — traste por cuerda</dt>
                            <dd class="grid grid-cols-3 gap-2 sm:grid-cols-6">
                                <?php foreach ($etiquetasCuerdas as $i => $etiqueta): ?>
                                    <?php $t = $trastes[$i] ?? null; ?>
                                    <div class="rounded-xl border border-piedra-100 p-2 text-center dark:border-white/10">
                                        <p class="text-[10px] font-semibold text-piedra-500 dark:text-marfil/50"><?= e($etiqueta) ?></p>
                                        <p class="mt-0.5 font-acorde font-bold text-carbon dark:text-marfil"><?= $t === null ? '×' : ($t === 0 ? '0' : e((string) $t)) ?></p>
                                    </div>
                                <?php endforeach; ?>
                            </dd>
                        </div>
                        <div class="rounded-2xl border border-piedra-100 p-3.5 dark:border-white/10">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-piedra-500 dark:text-marfil/50">Cejilla / traste base</dt>
                            <dd class="mt-1 text-sm text-carbon dark:text-marfil">
                                <?= (int) $acorde['traste_base'] > 1
                                    ? 'Diagrama desde el traste ' . e((string) $acorde['traste_base'])
                                    : 'Posición abierta (traste 1)' ?>
                            </dd>
                        </div>
                    </dl>
                </template>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Modal ver acorde -->
<dialog id="modal-acorde" data-modal-acorde class="m-auto w-full max-w-md rounded-3xl border border-piedra-200 bg-white p-0 text-carbon backdrop:bg-marino-950/60 dark:border-white/10 dark:bg-marino-900 dark:text-marfil">
    <div class="flex items-center justify-between border-b border-piedra-100 px-6 py-4 dark:border-white/10">
        <div class="flex items-center gap-2">
            <?= icon('etiqueta', 'size-4 text-marino-500 dark:text-oro-300') ?>
            <h2 class="font-display font-semibold text-carbon dark:text-marfil">Detalle del acorde</h2>
        </div>
        <button type="button" data-cerrar-modal aria-label="Cerrar"
                class="flex size-8 items-center justify-center rounded-full text-carbon/60 hover:bg-carbon/5 dark:text-marfil/60 dark:hover:bg-white/10">✕</button>
    </div>
    <div class="max-h-[80vh] overflow-y-auto px-6 py-6" data-modal-contenido></div>
</dialog>

<script src="/assets/js/features/modal-acorde.js"></script>
