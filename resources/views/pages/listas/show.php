<?php
/**
 * Acordeón de cantos de una misa: pensado para tocarse en vivo — cada canto
 * va cerrado hasta que le toca, y "Siguiente canto" salta y abre el que
 * sigue sin perder de vista en qué misa estás (§ "Modo Escenario" de
 * CLAUDE.md queda para un incremento posterior; esto es la base sin JS).
 *
 * @var array{id: int, ulid: string, titulo: string, descripcion: ?string, tipo: string, fecha_celebracion: string} $lista
 * @var array<int, array{id: int, titulo: string, slug: string, tono: ?string, momento: ?string, autor: ?string, letraHtml: ?string}> $items
 * @var array<int, array<string, mixed>> $lecturas
 * @var string $urlMisa
 * @var string $qrMisa data URI del QR que apunta a $urlMisa
 */
$esCancionero = $lista['tipo'] === 'personal';
$urlWhatsapp = 'https://wa.me/?text=' . rawurlencode($lista['titulo'] . ' — ' . $urlMisa);
?>

<section class="mx-auto max-w-3xl px-4 py-8 md:px-6">
    <p class="text-sm font-semibold text-oro-600 dark:text-oro-300"><?= e(fechaEnEspanol($lista['fecha_celebracion'])) ?></p>
    <h1 class="mt-1 font-display text-2xl font-bold text-marino-700 dark:text-marfil md:text-3xl"><?= e($lista['titulo']) ?></h1>
    <?php if (($lista['descripcion'] ?? null) !== null): ?>
        <p class="mt-2 text-sm text-carbon/70 dark:text-marfil/70"><?= e($lista['descripcion']) ?></p>
    <?php endif; ?>
    <p class="mt-2 text-sm text-carbon/70 dark:text-marfil/70">
        Tocá cada canto para verlo. Al terminar uno, usá «Siguiente canto ▸» para abrir el que sigue.
    </p>

    <div class="mt-4 flex flex-wrap items-start gap-5">
        <div class="flex flex-wrap gap-3" data-modulo="compartir" data-url="<?= e($urlMisa) ?>">
            <button type="button" data-accion="copiar-enlace"
                    class="inline-flex items-center gap-1.5 rounded-full border border-piedra-200 px-4 py-2 text-sm font-semibold text-carbon/80 hover:bg-carbon/5 dark:border-white/15 dark:text-marfil/80 dark:hover:bg-white/10">
                <?= icon('enlace', 'size-4') ?>
                <span data-etiqueta-copiar>Copiar enlace</span>
            </button>
            <a href="<?= e($urlWhatsapp) ?>" target="_blank" rel="noopener"
               class="inline-flex items-center gap-1.5 rounded-full border border-piedra-200 px-4 py-2 text-sm font-semibold text-carbon/80 hover:bg-carbon/5 dark:border-white/15 dark:text-marfil/80 dark:hover:bg-white/10">
                <?= icon('compartir', 'size-4') ?>
                Compartir por WhatsApp
            </a>
            <a href="<?= e(route('listas.pdf', ['ulid' => $lista['ulid']])) ?>" target="_blank" rel="noopener"
               class="inline-flex items-center gap-1.5 rounded-full border border-piedra-200 px-4 py-2 text-sm font-semibold text-carbon/80 hover:bg-carbon/5 dark:border-white/15 dark:text-marfil/80 dark:hover:bg-white/10">
                <?= icon('descargar', 'size-4') ?>
                Imprimir / PDF con todos los cantos
            </a>
        </div>

        <div class="flex shrink-0 flex-col items-center gap-1">
            <img src="<?= e($qrMisa) ?>" alt="Código QR a <?= $esCancionero ? 'este cancionero' : 'esta misa' ?>" class="size-20 rounded-lg border border-piedra-200 dark:border-white/15">
            <span class="text-[11px] text-piedra-500 dark:text-marfil/50">Escaneá para abrir</span>
        </div>
    </div>

    <?php if ($lecturas !== []): ?>
        <div class="mt-6 rounded-xl border border-piedra-200 bg-marfil/70 px-4 py-3 dark:border-white/10 dark:bg-white/[0.03]">
            <p class="text-sm font-semibold text-carbon dark:text-marfil"><?= $esCancionero ? 'Lecturas de ese día' : 'Lecturas de esta misa' ?></p>
            <ul class="mt-2 divide-y divide-piedra-200/70 dark:divide-white/10">
                <?php foreach ($lecturas as $lectura): ?>
                    <li data-contenedor-lectura class="flex items-center justify-between gap-3 py-2">
                        <span class="min-w-0">
                            <span class="block text-xs font-semibold uppercase tracking-wide text-piedra-500 dark:text-marfil/50"><?= e(etiquetaTipoLectura($lectura['tipo'])) ?></span>
                            <span class="font-acorde text-sm text-marino-600 dark:text-oro-300"><?= e($lectura['cita']) ?></span>
                        </span>

                        <button type="button" data-abrir-modal
                                class="shrink-0 rounded-full border border-piedra-200 px-3 py-1 text-xs font-semibold text-carbon hover:bg-carbon/5 dark:border-white/15 dark:text-marfil dark:hover:bg-white/10">
                            Ver
                        </button>

                        <template data-plantilla-lectura>
                            <p class="text-xs font-semibold uppercase tracking-wide text-piedra-500 dark:text-marfil/50"><?= e(etiquetaTipoLectura($lectura['tipo'])) ?></p>
                            <p class="mt-1 font-acorde text-lg font-bold text-marino-600 dark:text-oro-300"><?= e($lectura['cita']) ?></p>

                            <?php if ($lectura['texto'] !== null && trim((string) $lectura['texto']) !== ''): ?>
                                <div class="prosa-cantamisa mt-4"><?= \CantaMisa\Support\SanitizadorHtml::limpiar($lectura['texto']) ?></div>
                            <?php else: ?>
                                <p class="mt-4 text-sm italic text-piedra-400">Todavía no se ha capturado el texto de esta lectura.</p>
                            <?php endif; ?>
                        </template>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if ($items === []): ?>
        <p class="mt-8 text-sm text-piedra-500 dark:text-marfil/50"><?= $esCancionero ? 'Este cancionero todavía no tiene cantos.' : 'Esta misa todavía no tiene cantos publicados.' ?></p>
    <?php endif; ?>

    <div class="mt-6 space-y-3">
        <?php foreach ($items as $indice => $item): ?>
            <?php
            $idActual = 'canto-' . $item['id'];
            $siguiente = $items[$indice + 1] ?? null;
            $anterior = $items[$indice - 1] ?? null;
            ?>
            <details id="<?= e($idActual) ?>" class="group scroll-mt-24 overflow-hidden rounded-xl border border-piedra-200 bg-white dark:border-white/10 dark:bg-white/[0.03]">
                <summary class="flex cursor-pointer list-none items-center gap-3 px-4 py-3.5 [&::-webkit-details-marker]:hidden">
                    <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-marino-50 font-acorde text-xs font-bold text-marino-600 dark:bg-white/10 dark:text-marfil"><?= e((string) ($indice + 1)) ?></span>

                    <span class="min-w-0 flex-1">
                        <?php if ($item['momento'] !== null): ?>
                            <span class="mr-2 rounded-full bg-oro-50 px-2 py-0.5 text-xs font-semibold text-oro-700 dark:bg-oro-500/10 dark:text-oro-300"><?= e($item['momento']) ?></span>
                        <?php endif; ?>
                        <span class="font-display font-semibold text-carbon dark:text-marfil"><?= e($item['titulo']) ?></span>
                        <?php if ($item['autor'] !== null): ?>
                            <span class="block text-sm text-piedra-500 dark:text-marfil/50 sm:inline sm:ml-1"><?= e($item['autor']) ?></span>
                        <?php endif; ?>
                    </span>

                    <?php if ($item['tono'] !== null): ?>
                        <span class="shrink-0 font-acorde text-sm font-bold text-oro-700 dark:text-oro-300">Tono <?= e($item['tono']) ?></span>
                    <?php endif; ?>

                    <?= icon('chevron-abajo', 'size-4 shrink-0 transition-transform group-open:rotate-180') ?>
                </summary>

                <div class="border-t border-piedra-200 px-4 py-4 dark:border-white/10">
                    <?php if ($item['letraHtml'] !== null): ?>
                        <div class="whitespace-pre-wrap font-acorde text-[15px] leading-7 text-carbon dark:text-marfil"><?= $item['letraHtml'] ?></div>
                    <?php else: ?>
                        <p class="text-sm italic text-piedra-500 dark:text-marfil/50">Todavía no hay letra publicada para este canto.</p>
                    <?php endif; ?>

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-piedra-200/70 pt-3 dark:border-white/10">
                        <a href="<?= e(route('cantos.show', ['slug' => $item['slug']])) ?>"
                           class="text-sm font-semibold text-marino-600 hover:underline dark:text-oro-300">Ver canto completo (acordes, transponer…)</a>

                        <span class="flex items-center gap-4">
                            <?php if ($anterior !== null): ?>
                                <a href="#canto-<?= e((string) $anterior['id']) ?>" data-ir-a-canto
                                   class="text-sm font-semibold text-carbon/70 hover:text-carbon dark:text-marfil/70 dark:hover:text-marfil">◂ Anterior</a>
                            <?php endif; ?>
                            <?php if ($siguiente !== null): ?>
                                <a href="#canto-<?= e((string) $siguiente['id']) ?>" data-ir-a-canto
                                   class="text-sm font-semibold text-marino-600 hover:underline dark:text-oro-300">Siguiente canto ▸</a>
                            <?php endif; ?>
                        </span>
                    </div>
                </div>
            </details>
        <?php endforeach; ?>
    </div>
</section>

<?php if ($lecturas !== []): ?>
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
<?php endif; ?>
<script src="/assets/js/features/compartir.js"></script>
<script src="/assets/js/features/acordeon-lista.js"></script>
