<?php
/**
 * @var array<string, mixed>|null $lista null cuando es "nueva misa"
 * @var array<int, int> $cantoIdsSeleccionados
 * @var array<int, array{id: int, titulo: string, slug: string, autor: ?string, momento: ?string, tono: ?string, letraHtml: ?string, letraPlana: string, usadoAntes: ?array{titulo: string, fecha: string}}> $cantosDisponibles
 */
$esEdicion = $lista !== null;
$clasesCampo = 'w-full rounded-xl border border-piedra-200 bg-white px-3.5 py-2.5 text-carbon focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil dark:placeholder:text-marfil/40';
?>
<!-- Vuelta al listado -->
<a href="<?= e(route('admin.listas.index')) ?>"
   class="inline-flex items-center gap-1 text-sm font-semibold text-carbon/70 transition-colors hover:text-marino-600 dark:text-marfil/70 dark:hover:text-oro-300">
    <?= icon('chevron-izquierda', 'size-4') ?>
    Volver a misas sugeridas
</a>

<!-- Cabecera -->
<div class="mt-3 flex items-start gap-4">
    <span class="flex size-12 shrink-0 items-center justify-center rounded-2xl bg-marino-600 text-white shadow-lg shadow-marino-600/25">
        <?= icon('lista', 'size-6') ?>
    </span>
    <div>
        <h1 class="font-display text-2xl font-bold text-marino-700 dark:text-marfil">
            <?= $esEdicion ? 'Editar misa sugerida' : 'Nueva misa sugerida' ?>
        </h1>
        <p class="mt-1 max-w-xl text-sm text-carbon/70 dark:text-marfil/70">
            Ponle título y fecha: con la fecha verás las lecturas de ese día para afinar la selección,
            y los cantos quedarán ordenados por su momento litúrgico en la página pública.
        </p>
    </div>
</div>

<form action="<?= e($esEdicion ? route('admin.listas.actualizar', ['id' => $lista['id']]) : route('admin.listas.guardar')) ?>"
      method="post" class="mt-6 space-y-5">
    <?= csrf_field() ?>
    <?php if ($esEdicion): ?>
        <input type="hidden" name="_method" value="PUT">
    <?php endif; ?>

    <div class="grid max-w-xl gap-5 sm:grid-cols-2">
        <div>
            <label for="titulo" class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Título de la misa</label>
            <input type="text" id="titulo" name="titulo" required value="<?= e($lista['titulo'] ?? '') ?>"
                   placeholder="Ej: Misa dominical — Tiempo Ordinario"
                   class="<?= e($clasesCampo) ?>">
        </div>

        <div>
            <label for="fecha_celebracion" class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Fecha</label>
            <input type="date" id="fecha_celebracion" name="fecha_celebracion" required
                   value="<?= e($lista['fecha_celebracion'] ?? '') ?>"
                   class="<?= e($clasesCampo) ?>">
        </div>
    </div>

    <div class="max-w-xl">
        <p class="mb-1 text-sm font-semibold text-carbon dark:text-marfil">Lecturas de ese día</p>
        <div class="rounded-xl border border-piedra-200 px-4 py-3 dark:border-white/15" data-lista-lecturas>
            <p class="text-sm text-piedra-500 dark:text-marfil/50">Elegí una fecha para ver sus lecturas.</p>
        </div>
    </div>

    <div data-panel-cantos>
        <label class="mb-1 block text-sm font-semibold text-carbon dark:text-marfil">Cantos de la misa</label>
        <p class="mb-3 text-xs text-piedra-500 dark:text-marfil/50">
            Se muestran en la página de la misa en el orden de su momento litúrgico (Entrada, Salmo, Ofertorio…) —
            lo mismo que ya tiene asignado cada canto en /admin/cantos. Tocá «Ver» para previsualizarlo a la derecha
            antes de marcarlo; si ya se cantó en otra misa pasada, se avisa debajo de su nombre.
        </p>

        <?php if ($cantosDisponibles === []): ?>
            <p class="text-sm text-piedra-500 dark:text-marfil/50">Todavía no hay cantos publicados para elegir.</p>
        <?php else: ?>
            <div class="grid gap-5 lg:grid-cols-[1.3fr_1fr]">
                <div>
                    <?php
                    $yaElegidos = array_filter($cantosDisponibles, static fn (array $c): bool => in_array($c['id'], $cantoIdsSeleccionados, true));
                    $momentosDisponibles = array_values(array_unique(array_filter(array_column($cantosDisponibles, 'momento'))));
                    sort($momentosDisponibles);
                    ?>
                    <p class="mb-1 flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-piedra-500 dark:text-marfil/50" <?= $yaElegidos === [] ? 'hidden' : '' ?> data-titulo-chips-seleccionados>
                        Cantos elegidos
                        <span class="rounded-full bg-marino-100 px-1.5 py-0.5 text-[11px] font-bold text-marino-700 normal-case dark:bg-white/10 dark:text-marfil" data-contador-elegidos><?= count($yaElegidos) ?></span>
                    </p>
                    <div class="mb-3 flex flex-wrap gap-2" <?= $yaElegidos === [] ? 'hidden' : '' ?> data-chips-seleccionados>
                        <?php foreach ($yaElegidos as $canto): ?>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-marino-50 px-3 py-1 text-sm text-marino-700 dark:bg-white/10 dark:text-marfil" data-chip-canto="<?= e((string) $canto['id']) ?>">
                                <?php if ($canto['momento'] !== null): ?>
                                    <span class="text-[10px] font-bold uppercase tracking-wide text-marino-500 dark:text-marfil/50"><?= e($canto['momento']) ?> ·</span>
                                <?php endif; ?>
                                <?= e($canto['titulo']) ?>
                                <?php if ($canto['usadoAntes'] !== null): ?>
                                    <span class="text-oro-700 dark:text-oro-300" title="Ya se cantó el <?= e(fechaEnEspanol($canto['usadoAntes']['fecha'], false)) ?> en «<?= e($canto['usadoAntes']['titulo']) ?>»">⚠</span>
                                <?php endif; ?>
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

                    <div class="relative">
                        <?= icon('buscar', 'pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-piedra-500') ?>
                        <input type="search" placeholder="Buscar por título, autor o parte de la letra…" autocomplete="off"
                               class="w-full rounded-full border border-piedra-200 bg-white py-2.5 pl-9 pr-4 text-sm text-carbon placeholder:text-piedra-500 focus:border-marino-500 focus:outline-none focus:ring-2 focus:ring-marino-500/30 dark:border-white/15 dark:bg-white/5 dark:text-marfil dark:placeholder:text-marfil/50"
                               data-buscar-cantos>
                    </div>

                    <?php if ($momentosDisponibles !== []): ?>
                        <div class="mt-2 flex flex-wrap gap-1.5">
                            <?php foreach ($momentosDisponibles as $momento): ?>
                                <button type="button" data-filtro-momento="<?= e($momento) ?>"
                                        class="rounded-full border border-piedra-200 px-2.5 py-1 text-xs font-semibold text-carbon/70 hover:border-marino-300 hover:text-marino-600 dark:border-white/15 dark:text-marfil/70 dark:hover:text-oro-300">
                                    <?= e($momento) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <p class="mt-3 text-sm text-piedra-500 dark:text-marfil/50" data-sugerencia-buscar-cantos>
                        Escribí un título, autor o parte de la letra para buscar, o tocá un momento litúrgico de arriba para ver sus cantos.
                    </p>
                    <p hidden class="mt-3 text-sm text-piedra-500 dark:text-marfil/50" data-sin-resultados-cantos>
                        Ningún canto coincide con la búsqueda.
                    </p>

                    <ul class="mt-3 max-h-[28rem] divide-y divide-piedra-200 overflow-y-auto rounded-xl border border-piedra-200 dark:divide-white/10 dark:border-white/15" data-lista-cantos>
                        <?php foreach ($cantosDisponibles as $canto): ?>
                            <?php $texto = mb_strtolower($canto['titulo'] . ' ' . ($canto['autor'] ?? '') . ' ' . ($canto['momento'] ?? '') . ' ' . $canto['letraPlana']); ?>
                            <?php $avisoUsoAnterior = $canto['usadoAntes'] !== null ? 'Ya se cantó el ' . fechaEnEspanol($canto['usadoAntes']['fecha'], false) . ' en «' . $canto['usadoAntes']['titulo'] . '»' : ''; ?>
                            <li class="flex items-start gap-3 px-3.5 py-3 has-[:checked]:bg-marino-50/60 dark:has-[:checked]:bg-white/5" data-fila-canto data-buscar="<?= e($texto) ?>" data-titulo="<?= e($canto['titulo']) ?>" data-slug="<?= e($canto['slug']) ?>"
                                data-momento="<?= e(mb_strtolower($canto['momento'] ?? '')) ?>" data-momento-nombre="<?= e($canto['momento'] ?? '') ?>" data-usado-antes="<?= e($avisoUsoAnterior) ?>">
                                <input type="checkbox" name="cantos[]" value="<?= e((string) $canto['id']) ?>" id="canto-<?= e((string) $canto['id']) ?>" data-checkbox-canto
                                       <?= in_array($canto['id'], $cantoIdsSeleccionados, true) ? 'checked' : '' ?>
                                       class="mt-0.5 size-4 shrink-0 rounded border-piedra-200 text-marino-600 focus:ring-marino-500">

                                <label for="canto-<?= e((string) $canto['id']) ?>" class="min-w-0 flex-1 cursor-pointer">
                                    <span class="font-semibold text-carbon dark:text-marfil"><?= e($canto['titulo']) ?></span>
                                    <?php if ($canto['autor'] !== null): ?>
                                        <span class="text-sm text-piedra-500 dark:text-marfil/50"> — <?= e($canto['autor']) ?></span>
                                    <?php endif; ?>
                                    <?php if ($canto['momento'] !== null): ?>
                                        <span class="ml-1 rounded-full bg-marino-50 px-2 py-0.5 text-xs font-semibold text-marino-600 dark:bg-white/10 dark:text-marfil/70"><?= e($canto['momento']) ?></span>
                                    <?php endif; ?>

                                    <?php if ($canto['usadoAntes'] !== null): ?>
                                        <span class="mt-1 block text-xs font-semibold text-oro-700 dark:text-oro-300">
                                            ⚠ Ya se cantó el <?= e(fechaEnEspanol($canto['usadoAntes']['fecha'], false)) ?> en «<?= e($canto['usadoAntes']['titulo']) ?>»
                                        </span>
                                    <?php endif; ?>
                                </label>

                                <a href="<?= e(route('cantos.show', ['slug' => $canto['slug']])) ?>" target="_blank" rel="noopener"
                                   class="shrink-0 text-sm font-semibold text-marino-600 hover:underline dark:text-oro-300" data-ver-canto>Ver</a>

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

                <div class="lg:sticky lg:top-6 lg:self-start">
                    <div class="max-h-[32rem] overflow-y-auto rounded-xl border border-piedra-200 bg-white p-5 dark:border-white/10 dark:bg-white/[0.03]" data-panel-vista-previa>
                        <p class="text-sm text-piedra-500 dark:text-marfil/50">Tocá «Ver» en un canto de la lista para previsualizarlo aquí.</p>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="flex items-center gap-3 border-t border-piedra-100 pt-5 dark:border-white/10">
        <button type="submit"
                class="inline-flex items-center gap-2 rounded-full bg-marino-600 px-6 py-2.5 text-sm font-semibold text-white shadow-sm shadow-marino-600/25 transition-colors hover:bg-marino-700">
            <?= icon('escudo-check', 'size-4') ?>
            <?= $esEdicion ? 'Guardar cambios' : 'Crear misa' ?>
        </button>
        <a href="<?= e(route('admin.listas.index')) ?>"
           class="rounded-full px-3 py-2 text-sm font-semibold text-carbon/70 transition-colors hover:bg-carbon/5 hover:text-carbon dark:text-marfil/70 dark:hover:bg-white/10 dark:hover:text-marfil">
            Cancelar
        </a>
    </div>
</form>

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
<script src="/assets/js/features/lecturas-fecha.js"></script>
<script src="/assets/js/features/vista-previa-canto.js"></script>
