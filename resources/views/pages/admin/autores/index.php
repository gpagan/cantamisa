<?php
/**
 * @var array<int, array<string, mixed>> $autores
 * @var ?string $busqueda
 * @var int $totalGeneral
 */
$conFiltro = $busqueda !== null && $busqueda !== '';
?>
<!-- Encabezado -->
<div class="mb-8 flex flex-wrap items-start justify-between gap-4">
    <div>
        <p class="text-xs font-semibold uppercase tracking-wider text-piedra-500 dark:text-marfil/50">Contenido</p>
        <h1 class="mt-1 font-display text-2xl font-bold text-marino-700 dark:text-marfil sm:text-3xl">Autores</h1>
        <p class="mt-1 text-sm text-carbon/70 dark:text-marfil/70">Gestioná los autores visibles en el sitio y sus biografías.</p>
    </div>
    <a href="<?= e(route('admin.autores.crear')) ?>" class="inline-flex items-center gap-2 rounded-full bg-marino-600 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-marino-700">
        <?= icon('mas', 'size-4') ?>
        Nuevo autor
    </a>
</div>

<!-- Filtros -->
<div class="mb-6 flex flex-wrap items-center justify-between gap-4 rounded-3xl border border-piedra-200/90 bg-white p-4 shadow-2xs dark:border-white/10 dark:bg-white/[0.03]">
    <form action="<?= e(route('admin.autores.index')) ?>" method="get" class="flex flex-wrap items-center gap-3" role="search">
        <label class="relative block w-full max-w-sm">
            <span class="sr-only">Buscar autor</span>
            <?= icon('buscar', 'pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-piedra-400 dark:text-marfil/40') ?>
            <input type="search" name="q" value="<?= e($busqueda ?? '') ?>" placeholder="Buscar por nombre o país…"
                   class="w-full rounded-xl border border-piedra-200 bg-white py-2 pl-10 pr-4 text-sm text-carbon placeholder:text-piedra-400 focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/20 dark:border-white/15 dark:bg-white/5 dark:text-marfil dark:placeholder:text-marfil/40">
        </label>
    </form>

    <?php if ($conFiltro): ?>
        <a href="<?= e(route('admin.autores.index')) ?>" class="inline-flex items-center gap-1.5 text-sm font-semibold text-marino-600 hover:underline dark:text-oro-300">
            Quitar filtros
            <?= icon('chevron-derecha', 'size-3.5 -rotate-45') ?>
        </a>
    <?php else: ?>
        <div class="flex items-center gap-2 rounded-full border border-piedra-200 bg-white px-4 py-2 text-sm shadow-2xs dark:border-white/10 dark:bg-white/[0.03]">
            <?= icon('etiqueta', 'size-4 text-marino-500 dark:text-oro-300') ?>
            <span class="font-semibold text-carbon dark:text-marfil"><?= e((string) $totalGeneral) ?></span>
            <span class="text-carbon/60 dark:text-marfil/60"><?= $totalGeneral === 1 ? 'autor' : 'autores' ?></span>
        </div>
    <?php endif; ?>
</div>

<!-- Listado -->
<?php if ($autores === []): ?>
    <div class="flex flex-col items-center gap-2 rounded-3xl border border-piedra-200/90 bg-white p-10 text-center shadow-2xs dark:border-white/10 dark:bg-white/[0.03]">
        <?= icon('buscar', 'size-6 text-piedra-300 dark:text-marfil/30') ?>
        <p class="font-display font-semibold text-carbon dark:text-marfil">Sin resultados</p>
        <p class="text-sm text-carbon/60 dark:text-marfil/60">
            <?= $conFiltro ? 'Ningún autor coincide con la búsqueda.' : 'Todavía no hay autores registrados.' ?>
        </p>
        <?php if (!$conFiltro): ?>
            <a href="<?= e(route('admin.autores.crear')) ?>" class="mt-2 inline-flex items-center gap-2 rounded-full bg-marino-600 px-4 py-2 text-sm font-semibold text-white hover:bg-marino-700">
                <?= icon('mas', 'size-4') ?>
                Crear primer autor
            </a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
        <?php foreach ($autores as $autor): ?>
            <article class="group relative flex flex-col rounded-3xl border border-piedra-200/90 bg-white shadow-2xs transition-shadow hover:shadow-md dark:border-white/10 dark:bg-white/[0.03]">
                <div class="flex items-start gap-4 p-5">
                    <?php if ($autor['foto'] !== null): ?>
                        <img src="<?= e(route('media.mostrar', ['ulid' => $autor['foto']])) ?>" alt=""
                             class="size-14 shrink-0 rounded-full border border-piedra-200 object-cover dark:border-white/15">
                    <?php else: ?>
                        <span class="flex size-14 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-marino-100 to-piedra-100 font-display text-lg font-black text-marino-700 dark:from-white/10 dark:to-white/5 dark:text-oro-300">
                            <?= e(mb_strtoupper(mb_substr($autor['nombre'], 0, 1))) ?>
                        </span>
                    <?php endif; ?>
                    <div class="min-w-0 flex-1">
                        <p class="font-display text-lg font-semibold text-carbon dark:text-marfil"><?= e($autor['nombre']) ?></p>
                        <p class="mt-0.5 text-sm text-carbon/60 dark:text-marfil/60">
                            <?= pais_con_bandera($autor['pais_nombre'] ?? null, $autor['pais_iso2'] ?? null) ?: 'Sin país' ?>
                        </p>
                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <?php if ((int) $autor['es_verificado'] === 1): ?>
                                <span class="inline-flex items-center gap-1 rounded-full bg-oro-500/15 px-2.5 py-1 text-xs font-semibold text-oro-700 dark:text-oro-300">
                                    <?= icon('escudo-check', 'size-3.5') ?>
                                    Verificado
                                </span>
                            <?php endif; ?>
                            <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold <?= (int) $autor['es_publico'] === 1 ? 'bg-marino-50 text-marino-700 dark:bg-white/10 dark:text-marfil' : 'bg-piedra-100 text-carbon/60 dark:bg-white/5 dark:text-marfil/60' ?>">
                                <?= (int) $autor['es_publico'] === 1 ? 'Público' : 'Oculto' ?>
                            </span>
                        </div>
                    </div>
                </div>
                <div class="mt-auto flex items-center justify-between border-t border-piedra-100 px-5 py-3 dark:border-white/10">
                    <a href="<?= e(route('admin.autores.editar', ['id' => $autor['id']])) ?>" class="inline-flex items-center gap-1.5 text-sm font-semibold text-marino-600 hover:underline dark:text-oro-300">
                        <?= icon('pluma', 'size-4') ?>
                        Editar
                    </a>
                    <form action="<?= e(route('admin.autores.eliminar', ['id' => $autor['id']])) ?>" method="post"
                          onsubmit="return confirm('¿Eliminar a «<?= e(addslashes($autor['nombre'])) ?>»? Esto lo oculta del sitio, no borra sus cantos.');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="_method" value="DELETE">
                        <button type="submit" class="inline-flex items-center gap-1.5 text-sm font-semibold text-lit-rojo hover:underline">
                            <?= icon('papelera', 'size-4') ?>
                            Eliminar
                        </button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
