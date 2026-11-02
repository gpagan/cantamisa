<?php
/**
 * @var array<int, array{id: int, nombre: string, slug: string, usos: int}> $tags
 * @var ?string $busqueda
 * @var int $totalGeneral
 */

// Resumen calculado a partir del listado recibido (solo se muestra sin búsqueda
// activa, cuando $tags contiene todos los tags). $maxUso sirve para dibujar la
// barra de uso relativa de cada tarjeta.
$maxUso = 0;
foreach ($tags as $tag) {
    $maxUso = max($maxUso, (int) $tag['usos']);
}

$enUso = array_values(array_filter($tags, static fn (array $t): bool => (int) $t['usos'] > 0));
$masUsado = null;
if ($maxUso > 0) {
    foreach ($tags as $tag) {
        if ((int) $tag['usos'] === $maxUso) {
            $masUsado = $tag;
            break;
        }
    }
}

// Ancho de la barra de uso: porcentaje respecto al tag más usado. Con usos > 0
// se respeta un mínimo del 5 % para que «1 canto» no se pierda en la barra; con
// 0 usos la barra queda vacía. Se pasa como variable CSS.
$anchoUso = static fn (int $usos): string => $usos === 0
    ? '0%'
    : (string) max(5, (int) round($usos * 100 / max(1, $maxUso))) . '%';
?>

<!-- Cabecera -->
<div class="flex flex-wrap items-start justify-between gap-4">
    <div class="flex items-start gap-4">
        <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-marino-600 text-white shadow-lg shadow-marino-600/25">
            <?= icon('etiqueta', 'size-6') ?>
        </span>
        <div>
            <h1 class="font-display text-2xl font-bold text-marino-700 dark:text-marfil">Tags</h1>
            <p class="mt-1 max-w-xl text-sm text-carbon/70 dark:text-marfil/70">
                De qué trata el canto (misericordia, envío, María, unidad…), a diferencia del momento y el tiempo
                litúrgicos, que dicen cuándo se canta. Los que un canto crea al vuelo también aparecen aquí.
            </p>
        </div>
    </div>

    <a href="<?= e(route('admin.tags.crear')) ?>"
       class="inline-flex shrink-0 items-center gap-2 rounded-full bg-marino-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-marino-600/25 transition-colors hover:bg-marino-700">
        <?= icon('chispa', 'size-4') ?>
        Nuevo tag
    </a>
</div>

<!-- Resumen -->
<?php if ($busqueda === null && $tags !== []): ?>
    <div class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
        <!-- Total -->
        <div class="rounded-2xl bg-white p-4 ring-1 ring-piedra-200 dark:bg-white/5 dark:ring-white/10">
            <p class="text-[11px] font-bold uppercase tracking-wider text-piedra-500 dark:text-marfil/50">Total de tags</p>
            <p class="mt-1 font-display text-2xl font-bold text-marino-700 dark:text-marfil"><?= $totalGeneral ?></p>
            <p class="mt-0.5 text-xs text-piedra-500 dark:text-marfil/50"><?= $totalGeneral === 1 ? 'tag creado' : 'tags creados' ?></p>
        </div>

        <!-- En uso -->
        <div class="rounded-2xl bg-white p-4 ring-1 ring-piedra-200 dark:bg-white/5 dark:ring-white/10">
            <p class="text-[11px] font-bold uppercase tracking-wider text-piedra-500 dark:text-marfil/50">En uso</p>
            <p class="mt-1 font-display text-2xl font-bold text-lit-verde dark:text-[#8FD08F]"><?= count($enUso) ?></p>
            <p class="mt-0.5 text-xs text-piedra-500 dark:text-marfil/50">
                <?php $porcentajeUso = (int) round(count($enUso) * 100 / max(1, count($tags))); ?>
                el <?= $porcentajeUso ?> % del catálogo
            </p>
        </div>

        <!-- Sin uso -->
        <div class="rounded-2xl bg-white p-4 ring-1 ring-piedra-200 dark:bg-white/5 dark:ring-white/10">
            <p class="text-[11px] font-bold uppercase tracking-wider text-piedra-500 dark:text-marfil/50">Sin uso</p>
            <p class="mt-1 font-display text-2xl font-bold <?= $masUsado !== null && count($tags) - count($enUso) > 0 ? 'text-oro-700 dark:text-oro-300' : 'text-marino-700 dark:text-marfil' ?>">
                <?= count($tags) - count($enUso) ?>
            </p>
            <p class="mt-0.5 text-xs text-piedra-500 dark:text-marfil/50">aún no lo usa ningún canto</p>
        </div>

        <!-- Más usado -->
        <div class="rounded-2xl bg-white p-4 ring-1 ring-piedra-200 dark:bg-white/5 dark:ring-white/10">
            <p class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-piedra-500 dark:text-marfil/50">
                <?= icon('chispa', 'size-3.5 shrink-0') ?> Más usado
            </p>
            <?php if ($masUsado !== null): ?>
                <p class="mt-1 truncate font-display text-lg font-bold leading-tight text-marino-700 dark:text-marfil" title="<?= e($masUsado['nombre']) ?>">
                    <?= e($masUsado['nombre']) ?>
                </p>
                <p class="mt-1 text-xs text-piedra-500 dark:text-marfil/50">
                    <?= $maxUso === 1 ? '1 canto lo usa' : $maxUso . ' cantos lo usan' ?>
                </p>
            <?php else: ?>
                <p class="mt-1 font-display text-lg font-bold text-piedra-300 dark:text-marfil/30">—</p>
                <p class="mt-1 text-xs text-piedra-500 dark:text-marfil/50">ningún canto con tags aún</p>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<!-- Buscador y contador -->
<div class="mt-6 flex flex-wrap items-center justify-between gap-4">
    <form action="<?= e(route('admin.tags.index')) ?>" method="get" class="max-w-sm flex-1" role="search">
        <label class="relative block">
            <span class="sr-only">Buscar tag</span>
            <?= icon('buscar', 'pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-piedra-500') ?>
            <input type="search" name="q" value="<?= e($busqueda ?? '') ?>" placeholder="Buscar por nombre…"
                   class="w-full rounded-full border border-piedra-200 bg-white py-2 pl-9 pr-4 text-sm text-carbon placeholder:text-piedra-500 focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil dark:placeholder:text-marfil/50">
        </label>
    </form>

    <p class="shrink-0 text-sm text-piedra-500 dark:text-marfil/50">
        <?php if ($busqueda !== null): ?>
            <?= count($tags) ?> de <?= $totalGeneral ?> tags
            <a href="<?= e(route('admin.tags.index')) ?>" class="ml-1 font-semibold text-marino-600 hover:underline dark:text-oro-300">(quitar filtro)</a>
        <?php else: ?>
            <?= $totalGeneral ?> <?= $totalGeneral === 1 ? 'tag creado' : 'tags creados' ?>
        <?php endif; ?>
    </p>
</div>

<?php if ($tags === []): ?>
    <!-- Estado vacío -->
    <div class="mt-6 rounded-2xl border border-dashed border-piedra-300 bg-white/60 p-10 text-center dark:border-white/15 dark:bg-white/5">
        <span class="mx-auto flex size-12 items-center justify-center rounded-full bg-marino-50 text-marino-600 dark:bg-white/10 dark:text-oro-300">
            <?= icon('etiqueta', 'size-6') ?>
        </span>
        <p class="mt-3 font-display font-semibold text-carbon dark:text-marfil">
            <?= $busqueda !== null ? 'Ningún tag coincide con tu búsqueda' : 'Todavía no hay tags registrados' ?>
        </p>
        <p class="mx-auto mt-1 max-w-sm text-sm text-piedra-500 dark:text-marfil/50">
            <?= $busqueda !== null
                ? 'Prueba con otra palabra o quita el filtro para ver todo el catálogo.'
                : 'Crea el primero para poder agrupar los cantos por tema: misericordia, Eucaristía, vocación…' ?>
        </p>
        <?php if ($busqueda === null): ?>
            <a href="<?= e(route('admin.tags.crear')) ?>"
               class="mt-4 inline-flex items-center gap-2 rounded-full bg-marino-600 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-marino-700">
                <?= icon('chispa', 'size-4') ?>
                Crear el primer tag
            </a>
        <?php endif; ?>
    </div>
<?php endif; ?>

<!-- Rejilla de tarjetas -->
<ul class="mt-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-3 lg:gap-4">
    <?php foreach ($tags as $tag): $usos = (int) $tag['usos']; ?>
        <li class="group flex flex-col rounded-2xl bg-white p-4 ring-1 ring-piedra-200 transition-shadow hover:shadow-md hover:shadow-marino-600/5 md:p-5 dark:bg-white/5 dark:ring-white/10 dark:hover:ring-oro-400/40">
            <!-- Identidad del tag -->
            <div class="flex items-start gap-3">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-oro-50 text-oro-700 transition-colors group-hover:bg-oro-100 dark:bg-oro-500/10 dark:text-oro-300">
                    <?= icon('etiqueta', 'size-4') ?>
                </span>
                <div class="min-w-0 flex-1">
                    <p class="truncate font-display font-semibold text-carbon dark:text-marfil"><?= e($tag['nombre']) ?></p>
                    <p class="mt-0.5 flex items-center gap-1 truncate font-acorde text-[11px] text-piedra-400 dark:text-marfil/40">
                        <?= icon('enlace', 'size-3 shrink-0') ?><?= e($tag['slug']) ?>
                    </p>
                </div>
                <span class="shrink-0 rounded-full px-2.5 py-1 text-[11px] font-semibold <?= $usos > 0
                    ? 'bg-marino-50 text-marino-700 dark:bg-white/10 dark:text-oro-300'
                    : 'bg-piedra-100 text-piedra-500 dark:bg-white/5 dark:text-marfil/40' ?>">
                    <?= $usos === 1 ? '1 canto' : $usos . ' cantos' ?>
                </span>
            </div>

            <!-- Uso relativo respecto al tag más popular -->
            <div class="mt-4 h-1.5 overflow-hidden rounded-full bg-piedra-100 dark:bg-white/10">
                <div class="h-full rounded-full bg-oro-400 dark:bg-oro-500" style="--uso: <?= e($anchoUso($usos)) ?>; width: var(--uso);"></div>
            </div>
            <p class="mt-1.5 text-xs text-piedra-500 dark:text-marfil/50">
                <?php if ($usos > 0): ?>
                    <?= $usos === 1 ? '1 canto lo usa' : $usos . ' cantos lo usan' ?>
                <?php else: ?>
                    Ningún canto lo usa todavía.
                <?php endif; ?>
            </p>

            <!-- Acciones -->
            <div class="mt-4 flex items-center justify-between gap-2 border-t border-piedra-100 pt-3 dark:border-white/10">
                <a href="<?= e(route('admin.tags.editar', ['id' => $tag['id']])) ?>"
                   class="rounded-full px-3 py-1.5 text-xs font-semibold text-marino-700 ring-1 ring-inset ring-piedra-200 transition-colors hover:bg-marino-50 dark:text-oro-300 dark:ring-white/15 dark:hover:bg-white/10">
                    Editar
                </a>
                <form action="<?= e(route('admin.tags.eliminar', ['id' => $tag['id']])) ?>" method="post"
                      onsubmit="return confirm('¿Eliminar «<?= e(addslashes($tag['nombre'])) ?>»? Si algún canto lo usa, no se podrá.');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="_method" value="DELETE">
                    <button type="submit"
                            class="rounded-full px-3 py-1.5 text-xs font-semibold text-lit-rojo ring-1 ring-inset ring-lit-rojo/20 transition-colors hover:bg-lit-rojo/10 dark:text-[#F09A94] dark:ring-[#F09A94]/20 dark:hover:bg-[#F09A94]/10">
                        Eliminar
                    </button>
                </form>
            </div>
        </li>
    <?php endforeach; ?>
</ul>
