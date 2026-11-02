<?php
/**
 * @var array<int, array<string, mixed>> $lecturas ordenadas por fecha ASC, tipo ASC
 * @var ?string $busqueda
 * @var int $totalGeneral
 */

// Nombres en español para las cabeceras de grupo (sin depender de intl).
$diasSemana = ['Domingo', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado'];
$meses = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
$mesesCompletos = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

// El listado llega ordenado por fecha, así que los cortes consecutivos
// reconstruyen los días tal cual están en la base de datos.
$grupos = [];
foreach ($lecturas as $lectura) {
    $grupos[(string) $lectura['fecha']][] = $lectura;
}

// Resumen calculado a partir del listado recibido (solo se muestra sin
// búsqueda activa, cuando $lecturas contiene todas).
$contar = static fn (callable $predicado): int => count(array_filter($lecturas, $predicado));
$totalDias = count($grupos);
$totalConTexto = $contar(static fn (array $l): bool => $l['texto'] !== null && trim((string) $l['texto']) !== '');
$totalConFuente = $contar(static fn (array $l): bool => $l['url_fuente'] !== null && trim((string) $l['url_fuente']) !== '');
?>

<!-- Cabecera -->
<div class="flex flex-wrap items-start justify-between gap-4">
    <div class="flex items-start gap-4">
        <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-marino-600 text-white shadow-lg shadow-marino-600/25">
            <?= icon('libro', 'size-6') ?>
        </span>
        <div>
            <h1 class="font-display text-2xl font-bold text-marino-700 dark:text-marfil">Lecturas del día</h1>
            <p class="mt-1 max-w-xl text-sm text-carbon/70 dark:text-marfil/70">
                Solo se guarda la referencia bíblica (p. ej. «Is 9, 1-6») y el tema del día — el texto del
                Leccionario tiene derechos de las conferencias episcopales, así que se enlaza a la fuente oficial
                en vez de copiarlo.
            </p>
        </div>
    </div>

    <a href="<?= e(route('admin.lecturas.crear')) ?>"
       class="inline-flex shrink-0 items-center gap-2 rounded-full bg-marino-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-marino-600/25 transition-colors hover:bg-marino-700">
        <?= icon('chispa', 'size-4') ?>
        Nueva lectura
    </a>
</div>

<!-- Resumen -->
<?php if ($busqueda === null && $lecturas !== []): ?>
    <div class="mt-6 grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
        <!-- Total -->
        <div class="rounded-2xl bg-white p-4 ring-1 ring-piedra-200 dark:bg-white/5 dark:ring-white/10">
            <p class="text-[11px] font-bold uppercase tracking-wider text-piedra-500 dark:text-marfil/50">Total de lecturas</p>
            <p class="mt-1 font-display text-2xl font-bold text-marino-700 dark:text-marfil"><?= $totalGeneral ?></p>
            <p class="mt-0.5 text-xs text-piedra-500 dark:text-marfil/50">referencias registradas</p>
        </div>

        <!-- Días cubiertos -->
        <div class="rounded-2xl bg-white p-4 ring-1 ring-piedra-200 dark:bg-white/5 dark:ring-white/10">
            <p class="text-[11px] font-bold uppercase tracking-wider text-piedra-500 dark:text-marfil/50">Días cubiertos</p>
            <p class="mt-1 font-display text-2xl font-bold text-lit-verde dark:text-[#8FD08F]"><?= $totalDias ?></p>
            <p class="mt-0.5 text-xs text-piedra-500 dark:text-marfil/50">celebraciones con lecturas</p>
        </div>

        <!-- Con texto propio -->
        <div class="rounded-2xl bg-white p-4 ring-1 ring-piedra-200 dark:bg-white/5 dark:ring-white/10">
            <p class="text-[11px] font-bold uppercase tracking-wider text-piedra-500 dark:text-marfil/50">Con texto</p>
            <p class="mt-1 font-display text-2xl font-bold text-marino-700 dark:text-marfil"><?= $totalConTexto ?></p>
            <p class="mt-0.5 text-xs text-piedra-500 dark:text-marfil/50">con traducción propia o libre</p>
        </div>

        <!-- Con enlace -->
        <div class="rounded-2xl bg-white p-4 ring-1 ring-piedra-200 dark:bg-white/5 dark:ring-white/10">
            <p class="text-[11px] font-bold uppercase tracking-wider text-piedra-500 dark:text-marfil/50">Con fuente oficial</p>
            <p class="mt-1 font-display text-2xl font-bold <?= $totalGeneral - $totalConFuente > 0 ? 'text-oro-700 dark:text-oro-300' : 'text-marino-700 dark:text-marfil' ?>">
                <?= $totalConFuente ?>
            </p>
            <p class="mt-0.5 text-xs text-piedra-500 dark:text-marfil/50">
                <?= $totalGeneral - $totalConFuente > 0 ? 'faltan ' . ($totalGeneral - $totalConFuente) . ' por enlazar' : 'todas enlazadas' ?>
            </p>
        </div>
    </div>
<?php endif; ?>

<!-- Buscador y contador -->
<div class="mt-6 flex flex-wrap items-center justify-between gap-4">
    <form action="<?= e(route('admin.lecturas.index')) ?>" method="get" class="max-w-sm flex-1" role="search">
        <label class="relative block">
            <span class="sr-only">Buscar lectura</span>
            <?= icon('buscar', 'pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-piedra-500') ?>
            <input type="search" name="q" value="<?= e($busqueda ?? '') ?>" placeholder="Buscar por cita, tema o fecha…"
                   class="w-full rounded-full border border-piedra-200 bg-white py-2 pl-9 pr-4 text-sm text-carbon placeholder:text-piedra-500 focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil dark:placeholder:text-marfil/50">
        </label>
    </form>

    <p class="shrink-0 text-sm text-piedra-500 dark:text-marfil/50">
        <?php if ($busqueda !== null): ?>
            <?= count($lecturas) ?> de <?= $totalGeneral ?> lecturas
            <a href="<?= e(route('admin.lecturas.index')) ?>" class="ml-1 font-semibold text-marino-600 hover:underline dark:text-oro-300">(quitar filtro)</a>
        <?php else: ?>
            <?= $totalGeneral ?> <?= $totalGeneral === 1 ? 'lectura creada' : 'lecturas creadas' ?>
        <?php endif; ?>
    </p>
</div>

<?php if ($lecturas === []): ?>
    <!-- Estado vacío -->
    <div class="mt-6 rounded-2xl border border-dashed border-piedra-300 bg-white/60 p-10 text-center dark:border-white/15 dark:bg-white/5">
        <span class="mx-auto flex size-12 items-center justify-center rounded-full bg-marino-50 text-marino-600 dark:bg-white/10 dark:text-oro-300">
            <?= icon('libro', 'size-6') ?>
        </span>
        <p class="mt-3 font-display font-semibold text-carbon dark:text-marfil">
            <?= $busqueda !== null ? 'Ninguna lectura coincide con tu búsqueda' : 'Todavía no hay lecturas registradas' ?>
        </p>
        <p class="mx-auto mt-1 max-w-sm text-sm text-piedra-500 dark:text-marfil/50">
            <?= $busqueda !== null
                ? 'Prueba con otra palabra o quita el filtro para ver todas las referencias.'
                : 'Crea la primera referencia para que la liturgia de cada día aparezca con sus lecturas.' ?>
        </p>
        <?php if ($busqueda === null): ?>
            <a href="<?= e(route('admin.lecturas.crear')) ?>"
               class="mt-4 inline-flex items-center gap-2 rounded-full bg-marino-600 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-marino-700">
                <?= icon('chispa', 'size-4') ?>
                Crear la primera lectura
            </a>
        <?php endif; ?>
    </div>
<?php endif; ?>

<!-- Lecturas agrupadas por día de celebración -->
<?php foreach ($grupos as $fecha => $lecturasDelDia):
    $fechaDt = new DateTimeImmutable($fecha);
    $diaNumero = $fechaDt->format('j');
    $mesCorto = $meses[(int) $fechaDt->format('n') - 1];
    $diaLargo = $diasSemana[(int) $fechaDt->format('w')] . ' ' . $fechaDt->format('j') . ' de ' . $mesesCompletos[(int) $fechaDt->format('n') - 1] . ' de ' . $fechaDt->format('Y');
    ?>
    <section class="mt-6 overflow-hidden rounded-2xl bg-white ring-1 ring-piedra-200 dark:bg-white/5 dark:ring-white/10">
        <!-- Cabecera del día -->
        <header class="flex flex-wrap items-center gap-3 border-b border-piedra-100 px-4 py-3 md:px-5 dark:border-white/10">
            <span class="flex size-11 shrink-0 flex-col items-center justify-center rounded-xl bg-marino-600 text-white" title="<?= e($diaLargo) ?>">
                <span class="font-display text-base font-bold leading-none"><?= e($diaNumero) ?></span>
                <span class="mt-0.5 text-[9px] font-bold uppercase tracking-wider"><?= e($mesCorto) ?></span>
            </span>
            <div class="min-w-0 flex-1">
                <p class="truncate font-display text-sm font-bold capitalize text-carbon dark:text-marfil"><?= e($diaLargo) ?></p>
                <p class="text-xs text-piedra-500 dark:text-marfil/50">
                    <?= count($lecturasDelDia) === 1 ? '1 lectura de este día' : count($lecturasDelDia) . ' lecturas de este día' ?>
                </p>
            </div>
        </header>

        <ul class="divide-y divide-piedra-100 dark:divide-white/10">
            <?php foreach ($lecturasDelDia as $lectura): ?>
                <li data-contenedor-lectura class="flex flex-wrap items-start gap-x-4 gap-y-2 px-4 py-3.5 md:px-5">
                    <!-- Tipo: el Evangelio se destaca con el dorado de la marca -->
                    <?php $esEvangelio = $lectura['tipo'] === 'evangelio'; ?>
                    <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-semibold <?= $esEvangelio
                        ? 'inline-flex items-center gap-1 bg-oro-50 text-oro-700 dark:bg-oro-500/10 dark:text-oro-300'
                        : 'bg-marino-50 text-marino-600 dark:bg-white/10 dark:text-marfil/70' ?>">
                        <?php if ($esEvangelio): ?><?= icon('cruz', 'size-3') ?><?php endif; ?>
                        <?= e(etiquetaTipoLectura($lectura['tipo'])) ?>
                    </span>

                    <div class="min-w-0 flex-1">
                        <p class="font-acorde font-bold text-carbon dark:text-marfil"><?= e($lectura['cita']) ?></p>
                        <?php if ($lectura['resumen'] !== null): ?>
                            <p class="mt-0.5 text-sm text-carbon/70 dark:text-marfil/70"><?= e($lectura['resumen']) ?></p>
                        <?php endif; ?>
                        <?php if ($lectura['url_fuente'] !== null): ?>
                            <a href="<?= e($lectura['url_fuente']) ?>" target="_blank" rel="noopener"
                               class="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-marino-600 hover:underline dark:text-oro-300">
                                <?= icon('enlace', 'size-3') ?> Ver texto completo en la fuente oficial ↗
                            </a>
                        <?php endif; ?>
                    </div>

                    <div class="flex shrink-0 items-center gap-2">
                        <!-- Ver: abre el modal nativo con el texto ya saneado -->
                        <button type="button" data-abrir-modal
                                class="rounded-full px-3 py-1.5 text-xs font-semibold text-marino-700 ring-1 ring-inset ring-piedra-200 transition-colors hover:bg-marino-50 dark:text-oro-300 dark:ring-white/15 dark:hover:bg-white/10">
                            Ver
                        </button>
                        <a href="<?= e(route('admin.lecturas.editar', ['id' => $lectura['id']])) ?>"
                           class="rounded-full px-3 py-1.5 text-xs font-semibold text-marino-700 ring-1 ring-inset ring-piedra-200 transition-colors hover:bg-marino-50 dark:text-oro-300 dark:ring-white/15 dark:hover:bg-white/10">
                            Editar
                        </a>
                        <form action="<?= e(route('admin.lecturas.eliminar', ['id' => $lectura['id']])) ?>" method="post"
                              onsubmit="return confirm('¿Eliminar esta lectura?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="_method" value="DELETE">
                            <button type="submit"
                                    class="rounded-full px-3 py-1.5 text-xs font-semibold text-lit-rojo ring-1 ring-inset ring-lit-rojo/20 transition-colors hover:bg-lit-rojo/10 dark:text-[#F09A94] dark:ring-[#F09A94]/20 dark:hover:bg-[#F09A94]/10">
                                Eliminar
                            </button>
                        </form>
                    </div>

                    <!-- Plantilla del modal (clonada por modal-lectura.js) -->
                    <template data-plantilla-lectura>
                        <p class="text-xs font-semibold uppercase tracking-wide text-piedra-500 dark:text-marfil/50">
                            <?= e($diaLargo) ?> — <?= e(etiquetaTipoLectura($lectura['tipo'])) ?>
                        </p>
                        <p class="mt-1 font-acorde text-lg font-bold text-oro-700 dark:text-oro-300"><?= e($lectura['cita']) ?></p>
                        <?php if ($lectura['resumen'] !== null): ?>
                            <p class="mt-0.5 text-sm text-carbon/70 dark:text-marfil/70"><?= e($lectura['resumen']) ?></p>
                        <?php endif; ?>

                        <?php if ($lectura['texto'] !== null && trim((string) $lectura['texto']) !== ''): ?>
                            <div class="prosa-cantamisa mt-4"><?= \CantaMisa\Support\SanitizadorHtml::limpiar($lectura['texto']) ?></div>
                        <?php else: ?>
                            <p class="mt-4 text-sm italic text-piedra-400">Todavía no se ha capturado el texto de esta lectura.</p>
                        <?php endif; ?>

                        <?php if ($lectura['url_fuente'] !== null): ?>
                            <a href="<?= e($lectura['url_fuente']) ?>" target="_blank" rel="noopener"
                               class="mt-4 inline-block text-sm font-semibold text-marino-600 hover:underline dark:text-oro-300">Ver en la fuente oficial ↗</a>
                        <?php endif; ?>
                    </template>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
<?php endforeach; ?>

<dialog id="modal-lectura" data-modal-lectura class="m-auto max-h-[85vh] w-full max-w-lg overflow-y-auto rounded-2xl border border-piedra-200 bg-white p-6 text-carbon backdrop:bg-carbon/40 dark:border-white/10 dark:bg-marino-900 dark:text-marfil">
    <div class="flex justify-end">
        <button type="button" data-cerrar-modal aria-label="Cerrar"
                class="flex size-8 items-center justify-center rounded-full text-carbon/60 hover:bg-carbon/5 dark:text-marfil/60 dark:hover:bg-white/10">
            ✕
        </button>
    </div>
    <div data-modal-contenido></div>
</dialog>

<script src="/assets/js/features/modal-lectura.js"></script>
