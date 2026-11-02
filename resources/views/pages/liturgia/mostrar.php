<?php
/**
 * Leccionario del día: identidad de la fecha en un hero oscuro y, debajo,
 * las lecturas de la Misa en tarjetas desplegables (cita siempre visible,
 * texto al abrir). Mismas piezas que el resto del sitio: hero marino con
 * migas, tarjetas de borde suave y acento dorado en la cita.
 *
 * @var string $fecha fecha en formato Y-m-d
 * @var bool $esHoy
 * @var string $fechaAnterior
 * @var string $fechaSiguiente
 * @var array<int, array<string, mixed>> $lecturas
 */
$tema = null;
foreach ($lecturas as $lectura) {
    if ($lectura['resumen'] !== null) {
        $tema = $lectura['resumen'];
        break;
    }
}

$fechaLegible = ucfirst(fechaEnEspanol($fecha));
$urlAbsoluta = rtrim(config('app.url'), '/') . route('liturgia.dia', ['fecha' => $fecha]);
$textoCompartir = 'Liturgia — ' . fechaEnEspanol($fecha) . ': ' . $urlAbsoluta;
$urlWhatsapp = 'https://wa.me/?text=' . rawurlencode($textoCompartir);

/** Un icono del juego propio por tipo de lectura (resources/icons) — §9.5. */
$iconoTipo = [
    'primera' => 'libro',
    'salmo' => 'nota-musical',
    'segunda' => 'libro',
    'aclamacion' => 'chispa',
    'evangelio' => 'cruz',
];
?>

<!-- HERO DE LA LITURGIA: la fecha y su celebración como protagonistas -->
<section class="relative isolate overflow-hidden bg-marino-900 text-white halo-dorado border-b border-white/10" style="background-color: #04263A;">
    <div class="mx-auto max-w-4xl px-4 pt-8 pb-10 md:px-6 md:pt-12 md:pb-12">

        <!-- Migas de pan -->
        <nav class="mb-5 flex flex-wrap items-center gap-2 text-xs text-marfil/60" aria-label="Miga de pan">
            <a href="<?= e(route('home')) ?>" class="transition-colors hover:text-oro-300">Inicio</a>
            <span>/</span>
            <span class="font-semibold text-oro-300" aria-current="page">Liturgia</span>
        </nav>

        <!-- Chips: leccionario, hoy y celebración del día -->
        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center gap-1.5 rounded-full border border-oro-400/40 bg-oro-500/20 px-3 py-1 text-xs font-bold uppercase tracking-wider text-oro-300">
                <?= icon('calendario', 'size-3.5') ?>Leccionario
            </span>

            <?php if ($esHoy): ?>
                <span class="inline-flex items-center rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-medium text-marfil/90">Hoy</span>
            <?php endif; ?>

            <?php if ($tema !== null): ?>
                <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-xs font-medium text-marfil/90">
                    <?= icon('cruz', 'size-3.5 text-oro-300') ?><?= e($tema) ?>
                </span>
            <?php endif; ?>
        </div>

        <h1 class="mt-4 font-display text-3xl font-black leading-tight tracking-tight text-white sm:text-4xl lg:text-5xl">
            <?= $esHoy ? 'Liturgia de hoy' : 'Liturgia del día' ?>
        </h1>

        <p class="mt-3 font-display text-base font-semibold text-oro-200 sm:text-lg"><?= e($fechaLegible) ?></p>

        <!-- Compartir: sobre el hero, con el estilo oscuro del resto del sitio -->
        <div class="mt-6 flex flex-wrap gap-3" data-modulo="compartir" data-url="<?= e($urlAbsoluta) ?>">
            <button type="button" data-accion="copiar-enlace"
                    class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-4 py-2 text-sm font-semibold text-marfil transition-colors hover:bg-white/20 hover:text-white">
                <?= icon('enlace', 'size-4') ?>
                <span data-etiqueta-copiar>Copiar enlace</span>
            </button>
            <a href="<?= e($urlWhatsapp) ?>" target="_blank" rel="noopener"
               class="inline-flex items-center gap-1.5 rounded-full border border-white/20 bg-white/10 px-4 py-2 text-sm font-semibold text-marfil transition-colors hover:bg-white/20 hover:text-white">
                <?= icon('compartir', 'size-4') ?>
                Compartir por WhatsApp
            </a>
        </div>

    </div>
</section>

<section class="mx-auto max-w-4xl px-4 py-8 md:px-6 md:py-10">

    <!-- Navegador de fecha: anterior / elegir / hoy / siguiente -->
    <div class="flex items-center gap-2 rounded-2xl border border-piedra-200 bg-white p-2 shadow-2xs dark:border-white/10 dark:bg-white/[0.03] md:gap-3 md:p-3">
        <a href="<?= e(route('liturgia.dia', ['fecha' => $fechaAnterior])) ?>" aria-label="Día anterior"
           class="flex size-10 shrink-0 items-center justify-center rounded-full border border-piedra-200 text-carbon/70 transition-colors hover:bg-carbon/5 hover:text-carbon dark:border-white/15 dark:text-marfil/70 dark:hover:bg-white/10 dark:hover:text-marfil">
            <?= icon('chevron-izquierda', 'size-5') ?>
        </a>

        <div class="min-w-0 flex-1 text-center">
            <p class="truncate font-display text-sm font-semibold text-carbon dark:text-marfil"><?= e($fechaLegible) ?></p>
            <div class="mt-1 flex items-center justify-center gap-2">
                <?php /* El input real va invisible encima del botón: así el
                        calendario nativo se abre con el propio control y solo
                        el change navega (ver liturgia-fecha.js). */ ?>
                <label class="relative inline-flex cursor-pointer items-center gap-1.5 rounded-full border border-piedra-200 px-3 py-1 text-xs font-semibold text-carbon/70 transition-colors hover:bg-carbon/5 hover:text-carbon dark:border-white/15 dark:text-marfil/70 dark:hover:bg-white/10 dark:hover:text-marfil">
                    <?= icon('calendario', 'size-3.5') ?>
                    <span>Elegir fecha</span>
                    <input type="date" value="<?= e($fecha) ?>" aria-label="Elegir fecha"
                           data-selector-fecha-liturgia data-url-base="<?= e(route('liturgia.dia', ['fecha' => 'FECHA'])) ?>"
                           class="absolute inset-0 size-full cursor-pointer opacity-0">
                </label>

                <?php if (!$esHoy): ?>
                    <a href="<?= e(route('liturgia.hoy')) ?>"
                       class="rounded-full bg-marino-50 px-3 py-1 text-xs font-semibold text-marino-600 transition-colors hover:bg-marino-100 dark:bg-white/10 dark:text-oro-300 dark:hover:bg-white/15">
                        Volver a hoy
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <a href="<?= e(route('liturgia.dia', ['fecha' => $fechaSiguiente])) ?>" aria-label="Día siguiente"
           class="flex size-10 shrink-0 items-center justify-center rounded-full border border-piedra-200 text-carbon/70 transition-colors hover:bg-carbon/5 hover:text-carbon dark:border-white/15 dark:text-marfil/70 dark:hover:bg-white/10 dark:hover:text-marfil">
            <?= icon('chevron-derecha', 'size-5') ?>
        </a>
    </div>

    <?php if ($lecturas === []): ?>
        <!-- Estado vacío: sin lecturas capturadas para este día -->
        <div class="mt-8 rounded-3xl border border-dashed border-piedra-300 bg-piedra-50/60 px-6 py-12 text-center dark:border-white/15 dark:bg-white/[0.02]">
            <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-oro-100 text-oro-700 dark:bg-oro-500/15 dark:text-oro-300">
                <?= icon('libro', 'size-7') ?>
            </span>
            <h2 class="mt-4 font-display text-lg font-bold text-carbon dark:text-marfil">Sin lecturas registradas</h2>
            <p class="mx-auto mt-1 max-w-sm text-sm text-piedra-500 dark:text-marfil/60">
                Todavía no hemos registrado las lecturas de este día. Probá con otra fecha del calendario.
            </p>
            <a href="<?= e(route('liturgia.hoy')) ?>"
               class="mt-5 inline-flex items-center gap-1.5 rounded-full bg-marino-600 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-marino-700 dark:bg-marino-500 dark:hover:bg-marino-600">
                <?= icon('calendario', 'size-4') ?>Ir a la liturgia de hoy
            </a>
        </div>
    <?php else: ?>
        <div class="mt-6 space-y-3">
            <?php foreach ($lecturas as $lectura): ?>
                <?php
                $tipo = (string) $lectura['tipo'];
                $icono = $iconoTipo[$tipo] ?? 'libro';
                $tieneTexto = $lectura['texto'] !== null && trim((string) $lectura['texto']) !== '';
                ?>
                <details class="group overflow-hidden rounded-2xl border border-piedra-200 bg-white shadow-2xs transition-colors open:border-marino-500/50 dark:border-white/10 dark:bg-white/[0.03] dark:open:border-white/20">
                    <summary class="flex cursor-pointer list-none items-center gap-3 px-4 py-4 [&::-webkit-details-marker]:hidden md:px-5">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-marino-50 text-marino-600 dark:bg-white/10 dark:text-oro-300">
                            <?= icon($icono, 'size-5') ?>
                        </span>

                        <span class="min-w-0 flex-1">
                            <span class="block text-[11px] font-bold uppercase tracking-wider text-piedra-500 dark:text-marfil/50"><?= e(etiquetaTipoLectura($tipo)) ?></span>
                            <span class="block truncate font-acorde text-lg font-bold text-marino-700 dark:text-oro-300"><?= e($lectura['cita']) ?></span>
                        </span>

                        <?php if (!$tieneTexto): ?>
                            <span class="hidden shrink-0 rounded-full bg-piedra-100 px-2.5 py-1 text-[11px] font-semibold text-piedra-500 sm:inline dark:bg-white/10 dark:text-marfil/50">Texto pendiente</span>
                        <?php endif; ?>

                        <?= icon('chevron-abajo', 'size-5 shrink-0 text-piedra-400 transition-transform group-open:rotate-180') ?>
                    </summary>

                    <div class="border-t border-piedra-100 px-4 py-5 dark:border-white/10 md:px-5">
                        <?php if ($tieneTexto): ?>
                            <div class="prosa-cantamisa"><?= \CantaMisa\Support\SanitizadorHtml::limpiar((string) $lectura['texto']) ?></div>
                        <?php else: ?>
                            <p class="text-sm italic text-piedra-500 dark:text-marfil/50">Todavía no se ha capturado el texto de esta lectura.</p>
                        <?php endif; ?>
                    </div>
                </details>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</section>

<script src="/assets/js/features/compartir.js"></script>
<script src="/assets/js/features/liturgia-fecha.js"></script>
