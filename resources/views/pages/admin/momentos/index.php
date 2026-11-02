<?php
/**
 * @var array<int, array<string, mixed>> $momentos
 * @var ?string $busqueda
 * @var int $totalGeneral
 */

// Resumen calculado a partir del listado recibido (solo se muestra sin búsqueda
// activa, cuando $momentos contiene todos los momentos).
$contar = static fn (callable $predicado): int => count(array_filter($momentos, $predicado));
$totalOrdinario = $contar(static fn (array $m): bool => (int) $m['es_ordinario'] === 1);
$totalConGuia = $contar(static fn (array $m): bool => $m['descripcion_guia'] !== null && $m['descripcion_guia'] !== '');
$totalSinGuia = $contar(static fn (array $m): bool => $m['descripcion_guia'] === null || $m['descripcion_guia'] === '');
?>

<!-- Cabecera -->
<div class="flex flex-wrap items-start justify-between gap-4">
    <div class="flex items-start gap-4">
        <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-marino-600 text-white shadow-lg shadow-marino-600/25">
            <?= icon('calendario', 'size-6') ?>
        </span>
        <div>
            <h1 class="font-display text-2xl font-bold text-marino-700 dark:text-marfil">Momentos litúrgicos</h1>
            <p class="mt-1 max-w-xl text-sm text-carbon/70 dark:text-marfil/70">
                Las categorías por las que se clasifican los cantos (Entrada, Señor ten piedad, Gloria, Salmo, Aleluya,
                Santo, Cordero…). Cada una lleva una breve explicación de su función en la Misa.
            </p>
        </div>
    </div>

    <a href="<?= e(route('admin.momentos.crear')) ?>"
       class="inline-flex shrink-0 items-center gap-2 rounded-full bg-marino-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-marino-600/25 transition-colors hover:bg-marino-700">
        <?= icon('chispa', 'size-4') ?>
        Nuevo momento
    </a>
</div>

<!-- Resumen -->
<?php if ($busqueda === null && $momentos !== []): ?>
    <div class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
        <!-- Total -->
        <div class="rounded-2xl bg-white p-4 ring-1 ring-piedra-200 dark:bg-white/5 dark:ring-white/10">
            <p class="text-[11px] font-bold uppercase tracking-wider text-piedra-500 dark:text-marfil/50">Total de momentos</p>
            <p class="mt-1 font-display text-2xl font-bold text-marino-700 dark:text-marfil"><?= $totalGeneral ?></p>
            <p class="mt-0.5 text-xs text-piedra-500 dark:text-marfil/50">en el orden de la Misa</p>
        </div>

        <!-- Ordinario -->
        <div class="rounded-2xl bg-white p-4 ring-1 ring-piedra-200 dark:bg-white/5 dark:ring-white/10">
            <p class="text-[11px] font-bold uppercase tracking-wider text-piedra-500 dark:text-marfil/50">Ordinario</p>
            <p class="mt-1 font-display text-2xl font-bold text-oro-700 dark:text-oro-300"><?= $totalOrdinario ?></p>
            <p class="mt-0.5 text-xs text-piedra-500 dark:text-marfil/50">con texto litúrgico fijo</p>
        </div>

        <!-- Con guía -->
        <div class="rounded-2xl bg-white p-4 ring-1 ring-piedra-200 dark:bg-white/5 dark:ring-white/10">
            <p class="text-[11px] font-bold uppercase tracking-wider text-piedra-500 dark:text-marfil/50">Con guía</p>
            <p class="mt-1 font-display text-2xl font-bold text-lit-verde dark:text-[#8FD08F]"><?= $totalConGuia ?></p>
            <p class="mt-0.5 text-xs text-piedra-500 dark:text-marfil/50">con explicación para los músicos</p>
        </div>

        <!-- Sin guía -->
        <div class="rounded-2xl bg-white p-4 ring-1 ring-piedra-200 dark:bg-white/5 dark:ring-white/10">
            <p class="text-[11px] font-bold uppercase tracking-wider text-piedra-500 dark:text-marfil/50">Sin guía</p>
            <p class="mt-1 font-display text-2xl font-bold <?= $totalSinGuia > 0 ? 'text-oro-700 dark:text-oro-300' : 'text-marino-700 dark:text-marfil' ?>">
                <?= $totalSinGuia ?>
            </p>
            <p class="mt-0.5 text-xs text-piedra-500 dark:text-marfil/50">pendientes de redactar</p>
        </div>
    </div>
<?php endif; ?>

<!-- Buscador y contador -->
<div class="mt-6 flex flex-wrap items-center justify-between gap-4">
    <form action="<?= e(route('admin.momentos.index')) ?>" method="get" class="max-w-sm flex-1" role="search">
        <label class="relative block">
            <span class="sr-only">Buscar momento litúrgico</span>
            <?= icon('buscar', 'pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-piedra-500') ?>
            <input type="search" name="q" value="<?= e($busqueda ?? '') ?>" placeholder="Buscar por nombre o descripción…"
                   class="w-full rounded-full border border-piedra-200 bg-white py-2 pl-9 pr-4 text-sm text-carbon placeholder:text-piedra-500 focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil dark:placeholder:text-marfil/50">
        </label>
    </form>

    <p class="shrink-0 text-sm text-piedra-500 dark:text-marfil/50">
        <?php if ($busqueda !== null): ?>
            <?= count($momentos) ?> de <?= $totalGeneral ?> momentos
            <a href="<?= e(route('admin.momentos.index')) ?>" class="ml-1 font-semibold text-marino-600 hover:underline dark:text-oro-300">(quitar filtro)</a>
        <?php else: ?>
            <?= $totalGeneral ?> <?= $totalGeneral === 1 ? 'momento creado' : 'momentos creados' ?>
        <?php endif; ?>
    </p>
</div>

<?php if ($momentos === []): ?>
    <!-- Estado vacío -->
    <div class="mt-6 rounded-2xl border border-dashed border-piedra-300 bg-white/60 p-10 text-center dark:border-white/15 dark:bg-white/5">
        <span class="mx-auto flex size-12 items-center justify-center rounded-full bg-marino-50 text-marino-600 dark:bg-white/10 dark:text-oro-300">
            <?= icon('calendario', 'size-6') ?>
        </span>
        <p class="mt-3 font-display font-semibold text-carbon dark:text-marfil">
            <?= $busqueda !== null ? 'Ningún momento coincide con tu búsqueda' : 'Todavía no hay momentos registrados' ?>
        </p>
        <p class="mx-auto mt-1 max-w-sm text-sm text-piedra-500 dark:text-marfil/50">
            <?= $busqueda !== null
                ? 'Prueba con otra palabra o quita el filtro para ver todos los momentos.'
                : 'Crea el primero para poder clasificar los cantos: Entrada, Señor ten piedad, Gloria…' ?>
        </p>
        <?php if ($busqueda === null): ?>
            <a href="<?= e(route('admin.momentos.crear')) ?>"
               class="mt-4 inline-flex items-center gap-2 rounded-full bg-marino-600 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-marino-700">
                <?= icon('chispa', 'size-4') ?>
                Crear el primer momento
            </a>
        <?php endif; ?>
    </div>
<?php endif; ?>

<!-- Línea de tiempo del orden de la Misa -->
<ol class="mt-6">
    <?php foreach ($momentos as $indice => $momento):
        $esUltimo = $indice === array_key_last($momentos);
        $esOrdinario = (int) $momento['es_ordinario'] === 1;
        $guia = $momento['descripcion_guia'] !== null && $momento['descripcion_guia'] !== '' ? e($momento['descripcion_guia']) : null;
        ?>
        <li class="relative flex gap-3 md:gap-4 <?= $esUltimo ? '' : 'pb-5' ?>">
            <!-- Riel: número de orden + línea de secuencia -->
            <div class="relative flex w-9 shrink-0 flex-col items-center md:w-10">
                <span class="z-10 flex size-8 shrink-0 items-center justify-center rounded-full font-acorde text-xs font-bold text-white shadow-sm shadow-marino-600/30 <?= $esOrdinario ? 'bg-oro-700' : 'bg-marino-600' ?>">
                    <?= e(sprintf('%02d', (int) $momento['orden'])) ?>
                </span>
                <?php if (!$esUltimo): ?>
                    <div class="mt-1 w-px flex-1 bg-piedra-300 dark:bg-white/15"></div>
                <?php endif; ?>
            </div>

            <!-- Tarjeta del momento -->
            <div class="min-w-0 flex-1 rounded-2xl bg-white p-4 ring-1 ring-piedra-200 transition-shadow hover:shadow-md hover:shadow-marino-600/5 md:p-5 dark:bg-white/5 dark:ring-white/10 dark:hover:ring-oro-400/40">
                <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-2">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="truncate font-display font-semibold text-carbon dark:text-marfil"><?= e($momento['nombre']) ?></p>
                            <?php if ($esOrdinario): ?>
                                <span class="rounded-full bg-oro-50 px-2.5 py-0.5 text-xs font-semibold text-oro-700 dark:bg-oro-500/10 dark:text-oro-300">Ordinario</span>
                            <?php endif; ?>
                        </div>
                        <p class="mt-0.5 flex items-center gap-1 truncate font-acorde text-[11px] text-piedra-400 dark:text-marfil/40">
                            <?= icon('enlace', 'size-3 shrink-0') ?><?= e($momento['slug']) ?>
                        </p>
                    </div>

                    <!-- Acciones -->
                    <div class="flex shrink-0 items-center gap-2">
                        <a href="<?= e(route('admin.momentos.editar', ['id' => $momento['id']])) ?>"
                           class="rounded-full px-3 py-1.5 text-xs font-semibold text-marino-700 ring-1 ring-inset ring-piedra-200 transition-colors hover:bg-marino-50 dark:text-oro-300 dark:ring-white/15 dark:hover:bg-white/10">
                            Editar
                        </a>
                        <form action="<?= e(route('admin.momentos.eliminar', ['id' => $momento['id']])) ?>" method="post"
                              onsubmit="return confirm('¿Eliminar «<?= e(addslashes($momento['nombre'])) ?>»? Si algún canto lo usa, no se podrá.');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit"
                                    class="rounded-full px-3 py-1.5 text-xs font-semibold text-lit-rojo ring-1 ring-inset ring-lit-rojo/20 transition-colors hover:bg-lit-rojo/10 dark:text-[#F09A94] dark:ring-[#F09A94]/20 dark:hover:bg-[#F09A94]/10">
                                Eliminar
                            </button>
                        </form>
                    </div>
                </div>

                <p class="mt-2 max-w-2xl text-sm text-carbon/70 dark:text-marfil/70">
                    <?php if ($guia !== null): ?>
                        <?= $guia ?>
                    <?php else: ?>
                        <span class="italic text-piedra-400 dark:text-marfil/30">Sin guía litúrgica todavía — los músicos la verán cuando redactes qué función cumple este momento.</span>
                    <?php endif; ?>
                </p>
            </div>
        </li>
    <?php endforeach; ?>
</ol>
