<?php
/**
 * @var array<int, array<string, mixed>> $listas ordenadas por fecha DESC (lo más próximo primero)
 */

// Sectores próximos vs. celebrados. Próxima = la futura más próxima; su fecha
// sale con min() para no depender del orden del listado.
$hoy = date('Y-m-d');
$proximas = [];
$celebradas = [];
foreach ($listas as $lista) {
    if ((string) $lista['fecha_celebracion'] >= $hoy) {
        $proximas[] = $lista;
    } else {
        $celebradas[] = $lista;
    }
}

$proxima = null;
foreach ($proximas as $lista) {
    if ($proxima === null || (string) $lista['fecha_celebracion'] < (string) $proxima['fecha_celebracion']) {
        $proxima = $lista;
    }
}

$diasParaProxima = null;
if ($proxima !== null) {
    $diasParaProxima = (int) ((strtotime((string) $proxima['fecha_celebracion']) - strtotime($hoy)) / 86400);
}

$totalCantos = array_sum(array_map(static fn (array $l): int => (int) $l['total_cantos'], $listas));
$promedioCantos = $listas !== [] ? round($totalCantos / count($listas), 1) : 0;

$meses = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
?>

<!-- Cabecera -->
<div class="flex flex-wrap items-start justify-between gap-4">
    <div class="flex items-start gap-4">
        <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-marino-600 text-white shadow-lg shadow-marino-600/25">
            <?= icon('lista', 'size-6') ?>
        </span>
        <div>
            <h1 class="font-display text-2xl font-bold text-marino-700 dark:text-marfil">Misas sugeridas</h1>
            <p class="mt-1 max-w-xl text-sm text-carbon/70 dark:text-marfil/70">
                Armá el repertorio de una misa en particular: título, fecha y los cantos elegidos. La próxima
                aparece en el inicio, en «Cantos sugeridos por momento», y cada una tiene su propia página para
                seguirla cantando, canto por canto.
            </p>
        </div>
    </div>

    <a href="<?= e(route('admin.listas.crear')) ?>"
       class="inline-flex shrink-0 items-center gap-2 rounded-full bg-marino-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-marino-600/25 transition-colors hover:bg-marino-700">
        <?= icon('chispa', 'size-4') ?>
        Nueva misa
    </a>
</div>

<!-- Resumen -->
<?php if ($listas !== []): ?>
    <div class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
        <div class="rounded-2xl bg-white p-4 ring-1 ring-piedra-200 dark:bg-white/5 dark:ring-white/10">
            <p class="text-[11px] font-bold uppercase tracking-wider text-piedra-500 dark:text-marfil/50">Misas armadas</p>
            <p class="mt-1 font-display text-2xl font-bold text-marino-700 dark:text-marfil"><?= count($listas) ?></p>
            <p class="mt-0.5 text-xs text-piedra-500 dark:text-marfil/50">
                <?= count($proximas) ?> próxima<?= count($proximas) === 1 ? '' : 's' ?> · <?= count($celebradas) ?> celebrada<?= count($celebradas) === 1 ? '' : 's' ?>
            </p>
        </div>

        <div class="rounded-2xl bg-white p-4 ring-1 ring-piedra-200 dark:bg-white/5 dark:ring-white/10">
            <p class="text-[11px] font-bold uppercase tracking-wider text-piedra-500 dark:text-marfil/50">Próxima celebración</p>
            <?php if ($proxima !== null): ?>
                <p class="mt-1 truncate font-display text-lg font-bold leading-tight text-lit-verde dark:text-[#8FD08F]" title="<?= e($proxima['titulo']) ?>">
                    <?= e($proxima['titulo']) ?>
                </p>
                <p class="mt-1 text-xs text-piedra-500 dark:text-marfil/50">
                    <?php if ($diasParaProxima === 0): ?>hoy mismo
                    <?php elseif ($diasParaProxima === 1): ?>mañana
                    <?php else: ?>en <?= $diasParaProxima ?> días<?php endif; ?>
                </p>
            <?php else: ?>
                <p class="mt-1 font-display text-lg font-bold text-piedra-300 dark:text-marfil/30">—</p>
                <p class="mt-1 text-xs text-piedra-500 dark:text-marfil/50">ninguna programada</p>
            <?php endif; ?>
        </div>

        <div class="rounded-2xl bg-white p-4 ring-1 ring-piedra-200 dark:bg-white/5 dark:ring-white/10">
            <p class="text-[11px] font-bold uppercase tracking-wider text-piedra-500 dark:text-marfil/50">Cantos programados</p>
            <p class="mt-1 font-display text-2xl font-bold text-oro-700 dark:text-oro-300"><?= $totalCantos ?></p>
            <p class="mt-0.5 text-xs text-piedra-500 dark:text-marfil/50">sumados en todas las misas</p>
        </div>

        <div class="rounded-2xl bg-white p-4 ring-1 ring-piedra-200 dark:bg-white/5 dark:ring-white/10">
            <p class="text-[11px] font-bold uppercase tracking-wider text-piedra-500 dark:text-marfil/50">Promedio por misa</p>
            <p class="mt-1 font-display text-2xl font-bold text-marino-700 dark:text-marfil">
                <?= str_replace('.', ',', (string) $promedioCantos) ?>
            </p>
            <p class="mt-0.5 text-xs text-piedra-500 dark:text-marfil/50">cantos de repertorio</p>
        </div>
    </div>
<?php endif; ?>

<?php if ($listas === []): ?>
    <!-- Estado vacío -->
    <div class="mt-6 rounded-2xl border border-dashed border-piedra-300 bg-white/60 p-10 text-center dark:border-white/15 dark:bg-white/5">
        <span class="mx-auto flex size-12 items-center justify-center rounded-full bg-marino-50 text-marino-600 dark:bg-white/10 dark:text-oro-300">
            <?= icon('lista', 'size-6') ?>
        </span>
        <p class="mt-3 font-display font-semibold text-carbon dark:text-marfil">Todavía no se ha armado ninguna misa</p>
        <p class="mx-auto mt-1 max-w-sm text-sm text-piedra-500 dark:text-marfil/50">
            Crea la primera: título, fecha y los cantos del repertorio. La más próxima saldrá destacada en el inicio.
        </p>
        <a href="<?= e(route('admin.listas.crear')) ?>"
           class="mt-4 inline-flex items-center gap-2 rounded-full bg-marino-600 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-marino-700">
            <?= icon('chispa', 'size-4') ?>
            Armar la primera misa
        </a>
    </div>
<?php endif; ?>

<?php foreach (['Próximas' => $proximas, 'Ya celebradas' => $celebradas] as $tituloSeccion => $seccion): ?>
    <?php if ($seccion === []): continue; endif; ?>
    <section class="mt-6 first:mt-4">
        <h2 class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-piedra-500 dark:text-marfil/50">
            <?= $tituloSeccion ?>
            <span class="rounded-full bg-piedra-100 px-2 py-0.5 text-[11px] font-bold normal-case dark:bg-white/10 dark:text-marfil/70"><?= count($seccion) ?></span>
        </h2>

        <ul class="mt-3 grid gap-3 lg:gap-4">
            <?php foreach ($seccion as $lista): $esProxima = $proxima !== null && $lista['id'] === $proxima['id']; ?>
                <li class="group flex flex-wrap items-center gap-x-4 gap-y-3 rounded-2xl bg-white p-4 ring-1 ring-piedra-200 transition-shadow hover:shadow-md hover:shadow-marino-600/5 md:p-5 dark:bg-white/5 dark:ring-white/10 dark:hover:ring-oro-400/40">
                    <?php
                    $fechaDt = new DateTimeImmutable((string) $lista['fecha_celebracion']);
                    $esFutura = (string) $lista['fecha_celebracion'] >= $hoy;
                    ?>
                    <!-- Azulejo de fecha: marino si viene, piedra si ya pasó -->
                    <span class="flex size-12 shrink-0 flex-col items-center justify-center rounded-xl <?= $esFutura ? 'bg-marino-600 text-white' : 'bg-piedra-300 text-carbon/70 dark:bg-white/10 dark:text-marfil/60' ?>">
                        <span class="font-display text-base font-bold leading-none"><?= e($fechaDt->format('j')) ?></span>
                        <span class="mt-0.5 text-[9px] font-bold uppercase tracking-wider"><?= e($meses[(int) $fechaDt->format('n') - 1]) ?></span>
                    </span>

                    <div class="min-w-0 flex-1">
                        <p class="flex flex-wrap items-center gap-2">
                            <span class="truncate font-display font-semibold text-carbon dark:text-marfil"><?= e($lista['titulo']) ?></span>
                            <?php if ($esProxima): ?>
                                <span class="shrink-0 rounded-full bg-oro-50 px-2.5 py-0.5 text-xs font-semibold text-oro-700 dark:bg-oro-500/10 dark:text-oro-300">Próxima</span>
                            <?php endif; ?>
                        </p>
                        <p class="mt-1 text-sm text-carbon/70 dark:text-marfil/70">
                            <?= e(fechaEnEspanol((string) $lista['fecha_celebracion'])) ?>
                            · <?= e((string) $lista['total_cantos']) ?> <?= (int) $lista['total_cantos'] === 1 ? 'canto' : 'cantos' ?>
                        </p>
                    </div>

                    <!-- Acciones -->
                    <div class="flex shrink-0 items-center gap-2">
                        <a href="<?= e(route('listas.show', ['ulid' => $lista['ulid']])) ?>" target="_blank" rel="noopener"
                           class="inline-flex items-center gap-1 rounded-full px-3 py-1.5 text-xs font-semibold text-marino-700 ring-1 ring-inset ring-piedra-200 transition-colors hover:bg-marino-50 dark:text-oro-300 dark:ring-white/15 dark:hover:bg-white/10">
                            <?= icon('pantalla', 'size-3.5') ?> Ver página
                        </a>
                        <a href="<?= e(route('admin.listas.editar', ['id' => $lista['id']])) ?>"
                           class="rounded-full px-3 py-1.5 text-xs font-semibold text-marino-700 ring-1 ring-inset ring-piedra-200 transition-colors hover:bg-marino-50 dark:text-oro-300 dark:ring-white/15 dark:hover:bg-white/10">
                            Editar
                        </a>
                        <form action="<?= e(route('admin.listas.eliminar', ['id' => $lista['id']])) ?>" method="post"
                              onsubmit="return confirm('¿Eliminar «<?= e(addslashes($lista['titulo'])) ?>»?');">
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
    </section>
<?php endforeach; ?>
